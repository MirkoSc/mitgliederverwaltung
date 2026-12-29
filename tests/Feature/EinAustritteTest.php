<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Domain\Abteilung;
use App\Domain\Konto;
use App\Domain\Mitglied;
use App\Domain\Rolle;
use App\Domain\VersionsAnlass;
use App\Http\HttpMethod;
use App\Http\Request;
use App\Http\Session;
use App\Http\StreamResponse;
use App\Listen\EinAustritteListe;
use App\Listen\ListenAnsicht;
use App\Listen\Spalte;
use App\Repository\AbteilungRepository;
use App\Repository\MitgliedRepository;
use App\Tests\Support\AppTestCase;
use App\Tests\Support\PdfLeser;

/**
 * The list "Ein- und Austritte" (docs/spec/09-listen-und-exporte.md section
 * 2, issue #159): who joined and who left in a year, in view and export.
 * Made-up data only, seen from a fixed day.
 */
final class EinAustritteTest extends AppTestCase
{
    private const string HEUTE = '2027-06-15';

    private int $gymnastik = 0;

    /** @var array<string, int> member id by last name */
    private array $ids = [];

    protected function pdoFabrik(): ?\Closure
    {
        return $this->mitDatenbank();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $pdo = $this->dienste->pdo();
        $this->gymnastik = (int) new AbteilungRepository($pdo)->speichern(new Abteilung('Gymnastik Test'))->id;
        $repo = new MitgliedRepository($pdo);
        $d = static fn(?string $tag): ?\DateTimeImmutable => $tag === null ? null : new \DateTimeImmutable($tag);
        foreach ([
            // nr, last name, joined, left, reason, active, in Gymnastik
            [1001, 'Neujahr', '2027-01-01', null, '', true, true],
            [1002, 'Silvester', '2026-12-31', '2027-01-01', 'verstorben', true, false],
            [1003, 'Kurz', '2027-02-01', '2027-05-31', 'Austritt', true, true],
            [1004, 'Gekündigt', '2010-01-01', '2027-12-31', 'Austritt', false, true],
            [1005, 'Letztes', '2000-01-01', '2026-12-31', 'Austritt', true, true],
            [1006, 'Naechstes', '2000-01-01', '2028-01-01', '', true, false],
            [1007, 'Unbekannt', null, null, '', true, true],
            [1008, 'Heute', '1999-01-01', self::HEUTE, '', true, false],
            [1009, 'Lange', '1990-01-01', '2001-05-05', '', true, false],
        ] as [$nr, $nachname, $eintritt, $austritt, $grund, $aktiv, $gymnastik]) {
            $this->ids[$nachname] = (int) $repo->speichern(new Mitglied(
                $nr,
                $nachname,
                vorname: 'Kim',
                geburtsdatum: new \DateTimeImmutable('1980-05-17'),
                ort: 'Beispielstadt',
                eintrittsdatum: $d($eintritt),
                austrittsdatum: $d($austritt),
                austrittsgrund: $grund,
                aktiv: $aktiv,
                abteilungIds: $gymnastik ? [$this->gymnastik] : [],
                iban: 'DE02120300000000202051',
                kontoinhaber: 'Kontomensch',
            ), VersionsAnlass::angelegt(), 1)->mitglied->id;
        }
    }

    /** @param array<string, mixed> $eingabe */
    private function ansicht(array $eingabe = [], Rolle $rolle = Rolle::Vorstand): ListenAnsicht
    {
        return ListenAnsicht::aus(
            new EinAustritteListe($this->dienste, new \DateTimeImmutable(self::HEUTE)),
            $eingabe,
            new Konto(1, 'Test', $rolle),
        );
    }

    /**
     * @param array<string, mixed> $eingabe
     * @return list<string>
     */
    private function namen(array $eingabe = []): array
    {
        return array_map(static fn($z): string => (string) $z->werte['name'], $this->ansicht($eingabe)->zeilen);
    }

    /** @return list<string> */
    private static function titel(ListenAnsicht $ansicht): array
    {
        return array_map(static fn(Spalte $s): string => $s->titel, $ansicht->ergebnis->spalten);
    }

    /** @param array<string, mixed> $felder */
    private function exportieren(array $felder): StreamResponse
    {
        $session = new Session();
        $session->start();
        $felder['_csrf'] = $session->csrfToken();
        $antwort = $this->kernel->handle(new Request(HttpMethod::Post, '/app/listen/ein-austritte/export', post: $felder, ip: '203.0.113.7'));
        self::assertInstanceOf(StreamResponse::class, $antwort, 'expected a download');

        return $antwort;
    }

    private static function inhalt(StreamResponse $antwort): string
    {
        return implode('', iterator_to_array($antwort->chunks, false));
    }

    public function testByDefaultWhoJoinedThisYearAlsoWhenGoneSince(): void
    {
        $ansicht = $this->ansicht();

        self::assertSame(2027, $ansicht->filter['jahr'], 'the current year');
        self::assertSame(['Neujahr', 'Kurz'], $this->namen(), '1.1. is in, 31.12. of the year before is not; Kurz has left since');
        self::assertSame(['Name', 'Vorname', 'Eintrittsdatum', 'Geburtsdatum', 'Abteilungen'], self::titel($ansicht), 'no reason of leaving among those who joined');
        self::assertSame(['2027: 2 Eintritte.'], $ansicht->ergebnis->infos);
        self::assertSame('Eintritte · Jahr 2027', $ansicht->ergebnis->filterbeschreibung);
        self::assertSame(['Silvester'], $this->namen(['jahr' => '2026']), '31.12. is in');
    }

    public function testWhoLeftInTheYearIncludingExitsStillToCome(): void
    {
        $ansicht = $this->ansicht(['art' => 'austritte']);

        self::assertSame(['Silvester', 'Kurz', 'Heute', 'Gekündigt'], $this->namen(['art' => 'austritte']), 'by date, 1.1. and 31.12. included');
        self::assertSame([null, null, null, 'vorgemerkt'], array_map(static fn($z): ?string => $z->marke, $ansicht->zeilen), 'today is reached');
        self::assertSame(['2027: 4 Austritte (1 davon vorgemerkt).'], $ansicht->ergebnis->infos);
        self::assertSame(['Name', 'Vorname', 'Austrittsdatum', 'Austrittsgrund', 'Geburtsdatum', 'Abteilungen'], self::titel($ansicht));
        self::assertSame('verstorben', $ansicht->zeilen[0]->werte['austrittsgrund']);
        self::assertSame(['Letztes'], $this->namen(['art' => 'austritte', 'jahr' => '2026']));
        self::assertSame(['2028: 1 Austritt (vorgemerkt).'], $this->ansicht(['art' => 'austritte', 'jahr' => '2028'])->ergebnis->infos);
    }

    public function testBothTogetherSayWhichIsWhichAndShowAPersonTwice(): void
    {
        $ansicht = $this->ansicht(['art' => 'beide', 'spalten' => ['austrittsgrund', 'status']]);

        self::assertSame(['Name', 'Vorname', 'Art', 'Datum', 'Austrittsgrund', 'Status'], self::titel($ansicht));
        self::assertSame([
            ['Neujahr', 'Eintritt', '2027-01-01', '', 'aktiv'],
            ['Silvester', 'Austritt', '2027-01-01', 'verstorben', 'ehemalig'],
            ['Kurz', 'Eintritt', '2027-02-01', '', 'ehemalig'],
            ['Kurz', 'Austritt', '2027-05-31', 'Austritt', 'ehemalig'],
            ['Heute', 'Austritt', '2027-06-15', '', 'ehemalig'],
            ['Gekündigt', 'Austritt', '2027-12-31', 'Austritt', 'passiv'],
        ], array_map(
            static fn($z): array => [$z->werte['name'], $z->werte['art'], $z->werte['datum']->format('Y-m-d'), $z->werte['austrittsgrund'], $z->werte['status']],
            $ansicht->zeilen,
        ));
        self::assertSame(['2027: 2 Eintritte und 4 Austritte (1 davon vorgemerkt).'], $ansicht->ergebnis->infos);
    }

    public function testDepartmentAndColumnsNarrowTheList(): void
    {
        $eingabe = ['art' => 'austritte', 'abteilung' => (string) $this->gymnastik, 'spalten' => ['ort', 'austrittsdatum', 'mitgliedsnummer']];
        $ansicht = $this->ansicht($eingabe);

        self::assertSame(['Kurz', 'Gekündigt'], $this->namen($eingabe));
        self::assertSame(['Name', 'Vorname', 'Austrittsdatum', 'Mitgliedsnummer', 'Ort'], self::titel($ansicht), 'the date only once');
        self::assertSame('Austritte · Jahr 2027 · Gymnastik Test', $ansicht->ergebnis->filterbeschreibung);
    }

    public function testInvalidValuesAreIgnoredAndTheYearsTurn(): void
    {
        $ansicht = $this->ansicht(['art' => 'x', 'jahr' => '99', 'abteilung' => '999999', 'spalten' => ['iban', 'kontoinhaber']]);

        self::assertSame(['art' => 'eintritte', 'jahr' => 2027, 'abteilung' => 'alle', 'spalten' => 'austrittsgrund,geburtsdatum,abteilungen'], $ansicht->filter);
        self::assertSame(['jahr' => 2026], $ansicht->ergebnis->navigation?->zurueck);
        self::assertSame(['jahr' => 2028], $ansicht->ergebnis->navigation?->vor);
        self::assertSame(['jahr' => 1900], $this->ansicht(['jahr' => '1900'])->ergebnis->navigation?->zurueck);

        $leer = $this->ansicht(['jahr' => '1950'])->ergebnis;
        self::assertSame([], $leer->zeilen);
        self::assertSame([], $leer->infos, 'the general empty message of the list view is enough');
    }

    public function testEveryRoleSeesTheListAndNobodyGetsBankOrFeeColumns(): void
    {
        foreach (array_keys(EinAustritteListe::SPALTEN) as $schluessel) {
            self::assertNotContains($schluessel, ['iban', 'bic', 'kontoinhaber', 'mandatsreferenz', 'mandatsdatum', 'beitragsart', 'zahlart', 'beitrag_betrag', 'beitrag_status']);
        }
        foreach (Rolle::cases() as $rolle) {
            $this->als($rolle);
            $antwort = $this->get('/app/listen/ein-austritte', ['art' => 'beide', 'jahr' => '2027', 'spalten' => ['iban', 'kontoinhaber']]);

            self::assertSame(200, $antwort->status, $rolle->value);
            self::assertStringContainsString('<a href="/app/listen/ein-austritte" aria-current="page">Ein- und Austritte</a>', $antwort->body, $rolle->value);
            self::assertStringContainsString('Neujahr', $antwort->body);
            foreach (['IBAN', 'DE02', 'Kontomensch', 'Beitragsart'] as $verboten) {
                self::assertStringNotContainsString($verboten, $antwort->body, $rolle->value);
            }
        }
    }

    public function testViewCsvXlsxAndPdfHaveTheSameColumns(): void
    {
        $this->als(Rolle::Lesend);
        // 2026 lies in the past whenever this runs: no "vorgemerkt".
        $felder = ['art' => 'austritte', 'jahr' => '2026', 'spalten' => 'austrittsgrund,ort'];

        $seite = $this->get('/app/listen/ein-austritte', $felder)->body;
        preg_match_all('#<th scope="col"[^>]*><a [^>]*>([^<]*)</a></th>#', $seite, $kopf);
        $erwartet = ['Name', 'Vorname', 'Austrittsdatum', 'Austrittsgrund', 'Ort'];
        self::assertSame($erwartet, $kopf[1]);

        $csv = explode("\r\n", rtrim(substr(self::inhalt($this->exportieren($felder + ['format' => 'csv'])), 3), "\r\n"));
        self::assertSame([implode(';', $erwartet), 'Letztes;Kim;31.12.2026;Austritt;Beispielstadt'], $csv);

        $datei = tempnam(sys_get_temp_dir(), 'mv-austritte-');
        self::assertIsString($datei);
        try {
            file_put_contents($datei, self::inhalt($this->exportieren($felder + ['format' => 'xlsx'])));
            $zip = new \ZipArchive();
            self::assertTrue($zip->open($datei, \ZipArchive::CHECKCONS));
            $blatt = simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
            self::assertInstanceOf(\SimpleXMLElement::class, $blatt);
            $blatt->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            self::assertSame($erwartet, array_map(static fn(\SimpleXMLElement $c): string => (string) $c->is->t, $blatt->xpath('//m:row[@r="1"]/m:c') ?: []));
        } finally {
            @unlink($datei);
        }

        $pdf = new PdfLeser(self::inhalt($this->exportieren($felder + ['format' => 'pdf'])));
        self::assertSame(
            ['Ein- und Austritte', 'Austritte · Jahr 2026 · Stand: ' . date('d.m.Y'), ...$erwartet, 'Letztes', 'Kim', '31.12.2026', 'Austritt', 'Beispielstadt'],
            array_slice($pdf->textliste(0), 0, 12),
        );
    }

    public function testTheExportIsAuditedAndNamedWithoutMemberData(): void
    {
        $this->als(Rolle::Vorstand);

        foreach (['eintritte' => 'eintritte-2027', 'austritte' => 'austritte-2027', 'beide' => 'ein-austritte-2027'] as $art => $name) {
            $antwort = $this->exportieren(['art' => $art, 'jahr' => '2027', 'format' => 'pdf']);
            self::inhalt($antwort);
            self::assertSame('attachment; filename="' . $name . '.pdf"', $antwort->headers['Content-Disposition']);
        }
        [$eintrag] = $this->dienste->audit()->neueste(1);
        self::assertSame('export.erzeugt', $eintrag->action);
        self::assertSame('ein-austritte', $eintrag->entityId);
        self::assertSame(['format' => 'pdf', 'zeilen' => 6], json_decode($eintrag->details, true));
    }

    public function testARowOpensAFormerMemberOnTheListPage(): void
    {
        $this->als(Rolle::Admin);
        $id = $this->ids['Lange'];
        $abfrage = ['art' => 'austritte', 'jahr' => '2001'];

        self::assertStringContainsString(
            'href="/app/listen/ein-austritte?art=austritte&amp;jahr=2001&amp;mitglied=' . $id . '"',
            $this->get('/app/listen/ein-austritte', $abfrage)->body,
        );
        self::assertStringContainsString(
            '<h2 id="mitglied-titel" tabindex="-1" autofocus>Kim Lange</h2>',
            $this->get('/app/listen/ein-austritte', $abfrage + ['mitglied' => (string) $id])->body,
        );
    }
}
