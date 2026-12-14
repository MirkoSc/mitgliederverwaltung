<?php

declare(strict_types=1);

namespace App\Tests\Feature;

use App\Domain\Abteilung;
use App\Domain\Geschlecht;
use App\Domain\Konto;
use App\Domain\Mitglied;
use App\Domain\Rolle;
use App\Domain\VersionsAnlass;
use App\Http\HttpMethod;
use App\Http\Request;
use App\Http\Session;
use App\Http\StreamResponse;
use App\Listen\EigeneAuswahlListe;
use App\Listen\FussballVorlage;
use App\Listen\ListenAnsicht;
use App\Repository\AbteilungRepository;
use App\Repository\MitgliedRepository;
use App\Support\Datum;
use App\Tests\Support\AppTestCase;
use App\Tests\Support\PdfLeser;

/**
 * The football templates of the list "Eigene Auswahl" (issue #147,
 * docs/spec/09-listen-und-exporte.md section 2): department by BLSV number
 * 09, years of birth by season, women with the men, status as chosen.
 * Made-up data only; the season is 2026/27 on HEUTE.
 */
final class FussballVorlageTest extends AppTestCase
{
    private const string HEUTE = '2027-03-15';

    /** The football department of the initial set (migration 040, BLSV 09). */
    private Abteilung $fussball;

    private int $gymnastik = 0;

    protected function pdoFabrik(): ?\Closure
    {
        return $this->mitDatenbank();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $pdo = $this->dienste->pdo();
        $abteilungen = new AbteilungRepository($pdo);
        $gefunden = array_values(array_filter($abteilungen->alle(), static fn(Abteilung $a): bool => $a->blsvNummer === '09'));
        self::assertCount(1, $gefunden, 'the initial set has Fußball with 09');
        $this->fussball = $gefunden[0];
        $this->gymnastik = (int) $abteilungen->speichern(new Abteilung('Gymnastik Test'))->id;
        $fussball = (int) $this->fussball->id;

        $repo = new MitgliedRepository($pdo);
        foreach ([
            // E-Jugend 2026/27: 2016 and 2017, both ends included
            [2001, 'Eins', 'Erik', Geschlecht::M, '2016-01-01', true, [$fussball], null],
            [2002, 'Eins', 'Ella', Geschlecht::W, '2017-12-31', true, [$fussball], null],
            [2003, 'Eins', 'Paul', Geschlecht::M, '2016-05-05', false, [$fussball], null],
            [2004, 'Eins', 'Ex', Geschlecht::M, '2017-05-05', true, [$fussball], '2026-01-01'],
            // D-Jugend, one day too old for E
            [2005, 'Zwei', 'Dora', Geschlecht::W, '2015-12-31', true, [$fussball], null],
            // the right year, but not in football
            [2006, 'Gym', 'Gina', Geschlecht::W, '2016-06-06', true, [$this->gymnastik], null],
            // Herren: E-20 = 2007 and older, women too; 2008 is A-Jugend
            [2007, 'Herr', 'Hans', Geschlecht::M, '1980-01-01', true, [$fussball], null],
            [2008, 'Frau', 'Fiona', Geschlecht::W, '2007-12-31', true, [$fussball], null],
            [2009, 'Jung', 'Jonas', Geschlecht::M, '2008-01-01', true, [$fussball], null],
            // G-Jugend: 2020 and younger
            [2010, 'Klein', 'Kai', Geschlecht::M, '2020-01-01', true, [$fussball], null],
            [2011, 'Klein', 'Kira', Geschlecht::W, '2025-02-02', true, [$fussball], null],
            [2012, 'Fe', 'Finn', Geschlecht::M, '2019-12-31', true, [$fussball], null],
        ] as [$nr, $nachname, $vorname, $geschlecht, $geboren, $aktiv, $abteilungIds, $austritt]) {
            $repo->speichern(new Mitglied(
                $nr,
                $nachname,
                vorname: $vorname,
                geschlecht: $geschlecht,
                geburtsdatum: new \DateTimeImmutable($geboren),
                ort: 'Beispielstadt',
                eintrittsdatum: new \DateTimeImmutable('2020-01-01'),
                austrittsdatum: $austritt === null ? null : new \DateTimeImmutable($austritt),
                aktiv: $aktiv,
                abteilungIds: $abteilungIds,
            ), VersionsAnlass::angelegt(), 1);
        }
    }

    /** @param array<string, mixed> $eingabe */
    private function ansicht(array $eingabe): ListenAnsicht
    {
        return ListenAnsicht::aus(
            new EigeneAuswahlListe($this->dienste, new \DateTimeImmutable(self::HEUTE)),
            $eingabe,
            new Konto(1, 'Test', Rolle::Vorstand),
        );
    }

    /**
     * @param array<string, mixed> $eingabe
     * @return list<string> "Nachname Vorname"
     */
    private function namen(array $eingabe): array
    {
        return array_map(static fn($z): string => $z->werte['name'] . ' ' . $z->werte['vorname'], $this->ansicht($eingabe)->zeilen);
    }

    private function fussballAendern(string $name, string $blsvNummer): void
    {
        new AbteilungRepository($this->dienste->pdo())->speichern($this->fussball->mit(['name' => $name, 'blsvNummer' => $blsvNummer]));
    }

    public function testETeamTakesItsTwoYearsInFootballOnlyActiveByDefaultNeverFormer(): void
    {
        self::assertSame(['Eins Ella', 'Eins Erik'], $this->namen(['vorlage' => 'e-jugend']), 'Dora is D, Gina not in football, Paul passive, Ex has left');
        self::assertSame(['Eins Ella', 'Eins Erik', 'Eins Paul'], $this->namen(['vorlage' => 'e-jugend', 'status' => 'alle']));
        self::assertSame(['Eins Paul'], $this->namen(['vorlage' => 'e-jugend', 'status' => 'passiv']));

        $ergebnis = $this->ansicht(['vorlage' => 'e-jugend'])->ergebnis;
        self::assertSame([], $ergebnis->hinweise);
        self::assertSame(['E-Jugend, Saison 2026/27: Jahrgänge 2016 und 2017.', '2 Mitglieder passen zu dieser Auswahl. Mitglieder ohne Geburtsdatum sind nicht dabei.'], $ergebnis->infos);
        self::assertSame('E-Jugend, Saison 2026/27 · Fußball · nur aktive · Jahrgang 2016 bis 2017', $ergebnis->filterbeschreibung);
    }

    public function testHerrenIncludeWomenAndHaveNoUpperBoundGNoLowerBound(): void
    {
        self::assertSame(['Frau Fiona', 'Herr Hans'], $this->namen(['vorlage' => 'herren']), 'Fiona 2007 is in, Jonas 2008 is A-Jugend');
        self::assertSame(['Jung Jonas'], $this->namen(['vorlage' => 'a-jugend']));
        self::assertSame(['Klein Kai', 'Klein Kira'], $this->namen(['vorlage' => 'g-jugend']), 'Finn 2019 is F');
        self::assertSame(['Fe Finn'], $this->namen(['vorlage' => 'f-jugend']));
        self::assertSame(['Zwei Dora'], $this->namen(['vorlage' => 'd-jugend']));

        self::assertSame('Herren, Saison 2026/27: Jahrgang 2007 und älter.', $this->ansicht(['vorlage' => 'herren'])->ergebnis->infos[0]);
        self::assertSame('G-Jugend, Saison 2026/27: Jahrgang 2020 und jünger.', $this->ansicht(['vorlage' => 'g-jugend'])->ergebnis->infos[0]);
        self::assertSame('Herren, Saison 2026/27 · Fußball · nur aktive · Jahrgang bis 2007', $this->ansicht(['vorlage' => 'herren'])->ergebnis->filterbeschreibung);
    }

    public function testFieldsStayChangeable(): void
    {
        self::assertSame(['Eins Ella', 'Eins Erik', 'Zwei Dora'], $this->namen(['vorlage' => 'e-jugend', 'jahrgang_von' => '2015']), 'a typed year replaces that bound');
        self::assertSame('E-Jugend, Saison 2026/27: Jahrgänge 2015 bis 2017.', $this->ansicht(['vorlage' => 'e-jugend', 'jahrgang_von' => '2015'])->ergebnis->infos[0]);
        self::assertSame(['Gym Gina'], $this->namen(['vorlage' => 'e-jugend', 'abteilung' => (string) $this->gymnastik]), 'a chosen department replaces Fußball');
        self::assertSame(['Eins Ella'], $this->namen(['vorlage' => 'e-jugend', 'geschlecht' => 'w']));
        self::assertSame(['vorlage' => 'e-jugend', 'status' => 'alle'], $this->ansicht(['vorlage' => 'e-jugend', 'status' => 'alle'])->parameter(), 'kept in the links of the page');
        self::assertSame(['vorlage' => 'keine'], array_intersect_key($this->ansicht(['vorlage' => 'x-jugend'])->filter, ['vorlage' => true]), 'an unknown template is none');
    }

    public function testTheDepartmentIsFoundBy09ThenByName(): void
    {
        $this->fussballAendern('Kicken', '09');
        self::assertSame(['Eins Ella', 'Eins Erik'], $this->namen(['vorlage' => 'e-jugend']), 'by number, whatever the name');

        $this->fussballAendern('FUßBALL', '');
        self::assertSame(['Eins Ella', 'Eins Erik'], $this->namen(['vorlage' => 'e-jugend']), 'by name, whatever the case');
    }

    public function testWithoutAFootballDepartmentAHintAndOnlyTheYears(): void
    {
        $this->fussballAendern('Kicken', '');

        $ergebnis = $this->ansicht(['vorlage' => 'e-jugend'])->ergebnis;
        self::assertSame(['Es gibt keine Abteilung Fußball (BLSV-Nummer 09 oder Name „Fußball“). Die Vorlage wählt deshalb nur nach Jahrgang aus.'], $ergebnis->hinweise);
        self::assertSame(['Eins Ella', 'Eins Erik', 'Gym Gina'], $this->namen(['vorlage' => 'e-jugend']));

        $this->als(Rolle::Verwaltung);
        $seite = $this->get('/app/listen/eigene-auswahl', ['vorlage' => 'e-jugend']);
        self::assertSame(200, $seite->status);
        self::assertStringContainsString('<p class="hinweis hinweis-warnung">Es gibt keine Abteilung Fußball', $seite->body);
    }

    public function testThePageOffersTheTemplatesFirstAndSaysWhichYearsApply(): void
    {
        $this->als(Rolle::Lesend);

        $seite = $this->get('/app/listen/eigene-auswahl', ['vorlage' => 'e-jugend'])->body;

        self::assertMatchesRegularExpression('#<div class="filter">\s*<div class="feld">\s*<label for="filter-vorlage">Vorlage</label>#', $seite, 'the first filter');
        self::assertStringContainsString('<option value="keine">keine</option>', $seite);
        self::assertStringContainsString('<option value="e-jugend" selected>E-Jugend</option>', $seite);
        self::assertStringContainsString('<option value="herren">Herren</option>', $seite);
        $jahre = FussballVorlage::E->jahrgaenge(Datum::heute());
        self::assertStringContainsString(
            '<p class="hinweis hinweis-info" role="status">E-Jugend, Saison ' . FussballVorlage::saison(Datum::heute()) . ': Jahrgänge ' . $jahre[0] . ' und ' . $jahre[1] . '.</p>',
            $seite,
        );
    }

    public function testThePdfNamesTemplateAndSeasonInHeadAndFileName(): void
    {
        $this->als(Rolle::Vorstand);
        $session = new Session();
        $session->start();
        $antwort = $this->kernel->handle(new Request(HttpMethod::Post, '/app/listen/eigene-auswahl/export', post: [
            '_csrf' => $session->csrfToken(),
            'vorlage' => 'e-jugend',
            'format' => 'pdf',
        ], ip: '203.0.113.7'));
        self::assertInstanceOf(StreamResponse::class, $antwort);

        $heute = Datum::heute();
        $saison = FussballVorlage::saison($heute);
        [$von, $bis] = FussballVorlage::E->jahrgaenge($heute);
        $pdf = new PdfLeser(implode('', iterator_to_array($antwort->chunks, false)));
        self::assertSame(
            ['Eigene Auswahl', 'E-Jugend, Saison ' . $saison . ' · Fußball · nur aktive · Jahrgang ' . $von . ' bis ' . $bis . ' · Stand: ' . $heute->format('d.m.Y')],
            array_slice($pdf->textliste(0), 0, 2),
        );
        self::assertSame('attachment; filename="e-jugend-' . str_replace('/', '-', $saison) . '.pdf"', $antwort->headers['Content-Disposition']);
    }
}
