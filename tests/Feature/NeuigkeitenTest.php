<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Anwendung;
use App\Config\Config;
use App\Config\Paths;
use App\Dienste;
use App\Domain\Rolle;
use App\Http\HttpMethod;
use App\Http\Request;
use App\Http\Session;
use App\Repository\BenutzerRepository;
use App\Service\Account\BenutzerVerwaltung;
use App\Service\Account\Einladung;
use App\Service\Migration\Migrator;
use App\Support\FileLogger;
use App\Support\Version;
use App\Tests\Support\AppTestCase;
use App\Tests\Support\Benutzerdaten;
use App\Tests\Support\DatabaseTestCase;
use App\Tests\Support\TestDatenbank;
use App\View\Stylesheets;
use App\View\View;

/**
 * "Was ist neu" (issue #145, docs/spec/06-oberflaeche.md section 7): the
 * page in the user menu and the dialog after an update, against the real
 * `user` table and the real app/data/neuigkeiten.php, with 0.9.0 running.
 *
 * The two accounts of setUp() exist before migration 304 - the update from
 * 0.8 - so they start with "seen 0.8.0" like on the installation.
 */
final class NeuigkeitenTest extends AppTestCase
{
    private const string LAUFEND = '0.9.0';

    private const string DIALOG = 'data-neuigkeiten';

    private \PDO $pdo;

    private int $erika;

    private int $karl;

    protected function setUp(): void
    {
        $this->pdo = TestDatenbank::verbindenOderAbbrechen();
        TestDatenbank::alleTabellenLoeschen($this->pdo);
        $wurzel = dirname(__DIR__, 2);

        // The schema of 0.8: every migration before 304.
        $alt = sys_get_temp_dir() . '/mv-migrationen-' . bin2hex(random_bytes(4));
        mkdir($alt);
        foreach (glob($wurzel . '/migrations/*.sql') ?: [] as $datei) {
            if ((int) basename($datei) < 304) {
                copy($datei, $alt . '/' . basename($datei));
            }
        }
        new Migrator($this->pdo, $alt)->migrate();
        array_map('unlink', glob($alt . '/*.sql') ?: []);
        rmdir($alt);

        $this->erika = $this->altesKonto('erika@example.org', 'Erika Beispiel');
        $this->karl = $this->altesKonto('karl@example.org', 'Karl Kassier');

        // The update.
        new Migrator($this->pdo, $wurzel . '/migrations')->migrate();

        $_SESSION = [];
        $paths = new Paths($wurzel);
        $version = new Version(self::LAUFEND);
        $pdo = $this->pdo;
        $this->dienste = new Dienste(
            paths: $paths,
            config: Config::fromArray(DatabaseTestCase::configData()),
            version: $version,
            view: new View($paths->viewsDir(), $version->value, Stylesheets::aus($paths->publicDir())),
            session: new Session(),
            logger: new FileLogger(sys_get_temp_dir() . '/mv-test-' . getmypid() . '/app.log'),
            pdoFabrik: static fn(): \PDO => $pdo,
            // The accounts come from the `user` table, as in production.
            kontoquelle: null,
        );
        $this->kernel = Anwendung::kernel($this->dienste);
    }

    private function altesKonto(string $email, string $name): int
    {
        $this->pdo->prepare(
            "INSERT INTO `user` (email, name, password_hash, status, rolle, created_at, mfa_method) VALUES (?, ?, 'x', 'aktiv', 'vorstand', NOW(), 'email')",
        )->execute([$email, $name]);

        return (int) $this->pdo->lastInsertId();
    }

    private function anmelden(int $id): void
    {
        $session = new Session();
        $session->start();
        $_SESSION = [];
        $session->login($id);
    }

    private function gesehen(int $id): ?string
    {
        return new BenutzerRepository($this->pdo)->findById($id)?->neuigkeitenGesehen;
    }

    public function testExistingAccountsStartWithTheReleaseBefore(): void
    {
        self::assertSame('0.8.0', $this->gesehen($this->erika));
        self::assertSame('0.8.0', $this->gesehen($this->karl));
    }

    public function testAfterTheUpdateTheFirstFullPageShowsTheNewsOfTheNewVersionOnly(): void
    {
        $this->anmelden($this->erika);

        $seite = $this->get('/app/hilfe');

        self::assertSame(200, $seite->status);
        self::assertStringContainsString(self::DIALOG, $seite->body);
        self::assertStringContainsString('aria-labelledby="neuigkeiten-titel"', $seite->body);
        self::assertStringContainsString('Version 0.9.0 · ', $seite->body);
        self::assertStringNotContainsString('Version 0.8.0', $seite->body);
        self::assertStringContainsString('/js/neuigkeiten.js', $seite->body);
        self::assertStringContainsString('name="zurueck" value="/app/hilfe"', $seite->body);
        // No inline script, no on* attribute (CSP).
        self::assertDoesNotMatchRegularExpression('/<dialog[^>]*\son\w+=/', $seite->body);
    }

    public function testAnHtmxAnswerNeverCarriesTheDialog(): void
    {
        $this->anmelden($this->erika);

        $teil = $this->get('/app/hilfe', headers: ['hx-request' => 'true']);

        self::assertStringNotContainsString(self::DIALOG, $teil->body);
        // ... and it is still there on the next full page.
        self::assertStringContainsString(self::DIALOG, $this->get('/app/hilfe')->body);
    }

    public function testAPageRenderedForAPostNeverCarriesTheDialog(): void
    {
        $this->anmelden($this->erika);

        // A form with an error is shown again under the POST's address -
        // "Verstanden" could not return there with a GET.
        $fehler = $this->post('/app/konto/passwort', ['aktuell' => 'falsch', 'passwort' => '', 'passwort_wiederholung' => '']);

        self::assertSame(422, $fehler->status);
        self::assertStringContainsString('<h1>', $fehler->body);
        self::assertStringNotContainsString(self::DIALOG, $fehler->body);
        // ... and it is still there on the next full page.
        self::assertStringContainsString(self::DIALOG, $this->get('/app/konto/passwort')->body);
    }

    public function testAnAccountThatMustSetUpItsSecondFactorSeesNoDialog(): void
    {
        $this->pdo->prepare('UPDATE `user` SET mfa_method = NULL WHERE id = ?')->execute([$this->erika]);
        $this->anmelden($this->erika);

        $einrichtung = $this->get('/app/konto/zweiter-faktor');

        // The guard would send "Verstanden" to the setup page, so the
        // dialog would come back on every page.
        self::assertSame(200, $einrichtung->status);
        self::assertStringNotContainsString(self::DIALOG, $einrichtung->body);
        self::assertSame('0.8.0', $this->gesehen($this->erika));
    }

    public function testUnderstoodEndsTheDialogForThisAccountOnly(): void
    {
        $this->anmelden($this->erika);
        $antwort = $this->post('/app/neuigkeiten/gesehen', ['zurueck' => '/app/hilfe']);

        self::assertWeiterleitungNach('/app/hilfe', $antwort);
        self::assertSame(self::LAUFEND, $this->gesehen($this->erika));
        self::assertStringNotContainsString(self::DIALOG, $this->get('/app/hilfe')->body);

        // Another account still gets it.
        $this->anmelden($this->karl);
        self::assertStringContainsString(self::DIALOG, $this->get('/app/hilfe')->body);
        self::assertSame('0.8.0', $this->gesehen($this->karl));
    }

    public function testTheScriptsPostWithTheTokenInTheHeaderCountsToo(): void
    {
        $this->anmelden($this->erika);
        $session = new Session();
        $session->start();

        $antwort = $this->aufrufen(new Request(
            HttpMethod::Post,
            '/app/neuigkeiten/gesehen',
            headers: ['x-csrf-token' => $session->csrfToken()],
        ));

        self::assertSame(302, $antwort->status);
        self::assertSame(self::LAUFEND, $this->gesehen($this->erika));
    }

    public function testAPostWithoutTokenIsRefused(): void
    {
        $this->anmelden($this->erika);

        $antwort = $this->post('/app/neuigkeiten/gesehen', ['zurueck' => '/app/hilfe'], mitToken: false);

        self::assertSame(403, $antwort->status);
        self::assertSame('0.8.0', $this->gesehen($this->erika));
    }

    public function testAForeignReturnPathIsIgnored(): void
    {
        foreach (['https://example.org/', '//example.org/app', '/\\example.org', 'javascript:alert(1)', '/anmelden'] as $zurueck) {
            $this->anmelden($this->erika);

            $antwort = $this->post('/app/neuigkeiten/gesehen', ['zurueck' => $zurueck]);

            self::assertWeiterleitungNach('/app/mitglieder', $antwort);
        }
    }

    public function testANewAccountSeesNoDialog(): void
    {
        $neu = Einladung::aus($this->dienste)->einladen('neu@example.org', 'Neue Person', Rolle::Vorstand)['userId'];
        $this->pdo->prepare("UPDATE `user` SET status = 'aktiv', mfa_method = 'email' WHERE id = ?")->execute([$neu]);

        self::assertSame(self::LAUFEND, $this->gesehen($neu));
        $this->anmelden($neu);
        self::assertStringNotContainsString(self::DIALOG, $this->get('/app/hilfe')->body);
    }

    public function testTheFirstAdminOfAnInstallationStartsWithTheRunningVersion(): void
    {
        $id = BenutzerVerwaltung::aus($this->dienste)->ersterAdmin('ada@example.org', 'Ada Admin', Benutzerdaten::PASSWORT, Benutzerdaten::PASSWORT);

        self::assertSame(self::LAUFEND, $this->gesehen($id));
    }

    public function testAnAccountWithoutARecordedVersionSeesNoDialog(): void
    {
        $id = Benutzerdaten::anlegen($this->pdo, 'ohne@example.org');

        // Created without a version (an older release after a rollback):
        // nothing recorded, no dialog.
        self::assertNull($this->gesehen($id));
        $this->anmelden($id);
        self::assertStringNotContainsString(self::DIALOG, $this->get('/app/hilfe')->body);
    }

    public function testThePageIsOpenToEveryRoleAndNotWithoutLogin(): void
    {
        self::assertWeiterleitungNach('/anmelden?weiter=%2Fapp%2Fneuigkeiten', $this->get('/app/neuigkeiten'));

        foreach (Rolle::cases() as $rolle) {
            $this->pdo->prepare('UPDATE `user` SET rolle = ? WHERE id = ?')->execute([$rolle->value, $this->karl]);
            $this->anmelden($this->karl);

            $seite = $this->get('/app/neuigkeiten');

            self::assertSame(200, $seite->status, $rolle->value);
            self::assertStringContainsString('<h1>Was ist neu</h1>', $seite->body);
            self::assertStringContainsString('Version 0.9.0 · ', $seite->body);
            self::assertStringContainsString('Version 0.1.0 · 29.10.2026', $seite->body);
            self::assertStringContainsString('href="/app/neuigkeiten" aria-current="page">Was ist neu</a>', $seite->body);
        }
    }
}
