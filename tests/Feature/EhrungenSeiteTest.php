<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Domain\Mitglied;
use App\Domain\Rolle;
use App\Domain\VersionsAnlass;
use App\Repository\MitgliedRepository;
use App\Repository\SettingRepository;
use App\Tests\Support\AppTestCase;

/** The honours list and its "geehrt" button, end to end. Made-up members only. */
final class EhrungenSeiteTest extends AppTestCase
{
    private \PDO $pdo;

    protected function pdoFabrik(): ?\Closure
    {
        $fabrik = $this->mitDatenbank();
        $this->pdo = $fabrik();

        return $fabrik;
    }

    protected function setUp(): void
    {
        parent::setUp();
        new SettingRepository($this->pdo)->set('ehrungsstufen', [25]);
        $jahr = (int) date('Y') - 25;
        new MitgliedRepository($this->pdo)->speichern(
            new Mitglied(1, 'Beispiel', vorname: 'Erika', eintrittsdatum: new \DateTimeImmutable($jahr . '-03-01')),
            VersionsAnlass::angelegt(),
            1,
        );
    }

    public function testBothRolesCanNoteAndTakeBack(): void
    {
        foreach ([Rolle::Vorstand, Rolle::Admin] as $rolle) {
            $this->als($rolle);
            $seite = $this->get('/app/listen/ehrungen')->body;
            self::assertStringContainsString('Beispiel, Erika', $seite);
            self::assertStringContainsString('>Geehrt</button>', $seite);

            $felder = ['mitglied' => '1', 'stufe' => '25', 'jahr' => (string) date('Y'), 'aktion' => 'geehrt'];
            $antwort = $this->post('/app/listen/ehrungen/vermerk', $felder);
            self::assertWeiterleitungNach('/app/listen/ehrungen?jahr=' . date('Y'), $antwort);
            self::assertStringContainsString('>Zurücknehmen</button>', $this->get('/app/listen/ehrungen')->body);

            self::assertStringNotContainsString('Beispiel, Erika', $this->get('/app/listen/ehrungen', ['nur_offene' => '1'])->body);

            $this->post('/app/listen/ehrungen/vermerk', ['aktion' => 'zurueck'] + $felder);
            self::assertStringContainsString('>Geehrt</button>', $this->get('/app/listen/ehrungen')->body);
        }
    }

    /** Page, size and order stay after "geehrt"; never to another page. */
    public function testTheAnswerLeadsBackToTheListAsItWas(): void
    {
        $this->als(Rolle::Admin);
        $felder = ['mitglied' => '0', 'stufe' => '0', 'jahr' => '2027'];

        $hier = '/app/listen/ehrungen?jahr=2027&sortierung=name&seite=2&anzahl=100';
        self::assertWeiterleitungNach($hier, $this->post('/app/listen/ehrungen/vermerk', $felder + ['zurueck' => $hier]));
        foreach (['https://example.org/', '//example.org', '/app/mitglieder', '/app/listen/ehrungen?x=//example.org'] as $fremd) {
            self::assertWeiterleitungNach('/app/listen/ehrungen?jahr=2027', $this->post('/app/listen/ehrungen/vermerk', $felder + ['zurueck' => $fremd]));
        }
    }

    public function testPostNeedsTheCsrfToken(): void
    {
        $this->als(Rolle::Vorstand);

        $antwort = $this->post('/app/listen/ehrungen/vermerk', ['mitglied' => '1', 'stufe' => '25', 'aktion' => 'geehrt'], false);

        self::assertNotSame(302, $antwort->status);
        self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM ehrung')->fetchColumn());
    }
}
