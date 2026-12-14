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
use App\Listen\ListenAnsicht;
use App\Listen\Spalte;
use App\Repository\AbteilungRepository;
use App\Repository\MitgliedRepository;
use App\Tests\Support\AppTestCase;
use App\Tests\Support\PdfLeser;

/**
 * The list "Eigene Auswahl" (docs/spec/09-listen-und-exporte.md section 2,
 * issue #146): filters in SQL, the columns ticked by the user in view and
 * export, invalid values ignored, every role, no bank or fee columns.
 * Made-up data only; ages count on a fixed day where they matter.
 */
final class EigeneAuswahlTest extends AppTestCase
{
    private const string HEUTE = '2027-03-15';

    private int $gymnastik = 0;

    /** @var array<string, int> member id by last name and first name */
    private array $ids = [];

    protected function pdoFabrik(): ?\Closure
    {
        return $this->mitDatenbank();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $pdo = $this->dienste->pdo();
        $abteilungen = new AbteilungRepository($pdo);
        $this->gymnastik = (int) $abteilungen->speichern(new Abteilung('Gymnastik Test'))->id;
        $fussball = (int) $abteilungen->speichern(new Abteilung('Fußball Test'))->id;

        $repo = new MitgliedRepository($pdo);
        $d = static fn(?string $tag): ?\DateTimeImmutable => $tag === null ? null : new \DateTimeImmutable($tag);
        foreach ([
            // 67 exactly on HEUTE: the lower bound counts
            [1001, 'Alt', 'Anna', Geschlecht::W, '1960-03-15', true, [$this->gymnastik], null],
            // 66, turns 67 tomorrow
            [1002, 'Jung', 'Jan', Geschlecht::M, '1960-03-16', true, [$this->gymnastik], null],
            [1003, 'Passiv', 'Paula', Geschlecht::W, '1950-01-01', false, [$this->gymnastik], null],
            [1004, 'Ohne', 'Otto', null, null, true, [$this->gymnastik], null],
            [1005, 'Ehemalig', 'Emil', Geschlecht::M, '1950-01-01', true, [$this->gymnastik], '2020-01-01'],
            [1006, 'Kicker', 'Karl', Geschlecht::M, '2012-06-01', true, [$fussball], null],
            [1007, 'Kicker', 'Kim', Geschlecht::D, '2013-12-31', true, [$fussball], null],
            [1008, 'Kicker', 'Klaus', Geschlecht::M, '2014-01-01', true, [$fussball], null],
            // leaving is noted for later: still a member
            [1009, 'Zukunft', 'Zoe', Geschlecht::W, '1980-05-05', true, [$this->gymnastik, $fussball], '2099-01-01'],
        ] as [$nr, $nachname, $vorname, $geschlecht, $geboren, $aktiv, $abteilungIds, $austritt]) {
            $mitglied = $repo->speichern(new Mitglied(
                $nr,
                $nachname,
                vorname: $vorname,
                geschlecht: $geschlecht,
                geburtsdatum: $d($geboren),
                ort: 'Beispielstadt',
                eintrittsdatum: new \DateTimeImmutable('2000-01-01'),
                austrittsdatum: $d($austritt),
                aktiv: $aktiv,
                abteilungIds: $abteilungIds,
                iban: 'DE02120300000000202051',
            ), VersionsAnlass::angelegt(), 1)->mitglied;
            $this->ids[$nachname . ' ' . $vorname] = (int) $mitglied->id;
        }
    }

    /**
     * The list on HEUTE through the same path as page and export.
     *
     * @param array<string, mixed> $eingabe
     */
    private function ansicht(array $eingabe = [], Rolle $rolle = Rolle::Vorstand): ListenAnsicht
    {
        return ListenAnsicht::aus(
            new EigeneAuswahlListe($this->dienste, new \DateTimeImmutable(self::HEUTE)),
            $eingabe,
            new Konto(1, 'Test', $rolle),
        );
    }

    /**
     * @param array<string, mixed> $eingabe
     * @return list<string> "Nachname Vorname"
     */
    private function namen(array $eingabe = []): array
    {
        return array_map(
            static fn($z): string => $z->werte['name'] . ' ' . $z->werte['vorname'],
            $this->ansicht($eingabe)->zeilen,
        );
    }

    /** @return list<string> */
    private static function schluessel(ListenAnsicht $ansicht): array
    {
        return array_map(static fn(Spalte $s): string => $s->schluessel, $ansicht->ergebnis->spalten);
    }

    /** @param array<string, mixed> $felder */
    private function exportieren(array $felder): StreamResponse
    {
        $session = new Session();
        $session->start();
        $felder['_csrf'] = $session->csrfToken();
        $antwort = $this->kernel->handle(new Request(HttpMethod::Post, '/app/listen/eigene-auswahl/export', post: $felder, ip: '203.0.113.7'));
        self::assertInstanceOf(StreamResponse::class, $antwort, 'expected a download');

        return $antwort;
    }

    private static function inhalt(StreamResponse $antwort): string
    {
        return implode('', iterator_to_array($antwort->chunks, false));
    }

    public function testByDefaultOnlyActiveMembersAndNeverFormerOnes(): void
    {
        self::assertSame(
            ['Alt Anna', 'Jung Jan', 'Kicker Karl', 'Kicker Kim', 'Kicker Klaus', 'Ohne Otto', 'Zukunft Zoe'],
            $this->namen(),
            'ordered by name; Passiv is passive, Ehemalig has left',
        );
        self::assertSame(['Passiv Paula'], $this->namen(['status' => 'passiv']));
        self::assertSame(
            ['Alt Anna', 'Jung Jan', 'Kicker Karl', 'Kicker Kim', 'Kicker Klaus', 'Ohne Otto', 'Passiv Paula', 'Zukunft Zoe'],
            $this->namen(['status' => 'alle']),
        );
    }

    public function testDepartmentStatusAndAgeWithBothBoundsIncluded(): void
    {
        $gymnastik = (string) $this->gymnastik;

        self::assertSame(['Alt Anna'], $this->namen(['abteilung' => $gymnastik, 'alter_von' => '67']), '67 today counts, 66 not, without birth date out');
        self::assertSame(['Alt Anna', 'Passiv Paula'], $this->namen(['abteilung' => $gymnastik, 'status' => 'alle', 'alter_von' => '67']));
        self::assertSame(['Jung Jan'], $this->namen(['abteilung' => $gymnastik, 'alter_von' => '66', 'alter_bis' => '66']), 'one age: from and to the same');
        self::assertSame(['Alt Anna', 'Jung Jan'], $this->namen(['abteilung' => $gymnastik, 'alter_von' => '66', 'alter_bis' => '67']));
        self::assertSame(['Jung Jan', 'Zukunft Zoe'], $this->namen(['abteilung' => $gymnastik, 'alter_bis' => '66']), 'Ohne has no birth date');

        $ergebnis = $this->ansicht(['abteilung' => $gymnastik, 'alter_von' => '67'])->ergebnis;
        self::assertSame('Gymnastik Test · nur aktive · Alter ab 67', $ergebnis->filterbeschreibung);
        self::assertSame(['1 Mitglied passt zu dieser Auswahl. Mitglieder ohne Geburtsdatum sind nicht dabei.'], $ergebnis->infos);
        self::assertSame(['7 Mitglieder passen zu dieser Auswahl.'], $this->ansicht()->ergebnis->infos);
    }

    public function testNoHitsGivesNoInfoOfItsOwn(): void
    {
        $ergebnis = $this->ansicht(['alter_von' => '120'])->ergebnis;
        self::assertSame([], $ergebnis->zeilen);
        self::assertSame([], $ergebnis->infos, 'the general empty message of the list view is enough');
    }

    public function testYearOfBirthFromAndToIncluded(): void
    {
        self::assertSame(['Kicker Karl', 'Kicker Kim'], $this->namen(['jahrgang_von' => '2012', 'jahrgang_bis' => '2013']), '31.12.2013 is in, 01.01.2014 out');
        self::assertSame(['Kicker Kim', 'Kicker Klaus'], $this->namen(['jahrgang_von' => '2013']), 'without birth date out');
        self::assertSame(['Alt Anna', 'Jung Jan'], $this->namen(['jahrgang_bis' => '1960']));
        self::assertSame('nur aktive · Jahrgang 2012 bis 2013', $this->ansicht(['jahrgang_von' => '2012', 'jahrgang_bis' => '2013'])->ergebnis->filterbeschreibung);
    }

    public function testSexIncludingWithoutAnswer(): void
    {
        self::assertSame(['Ohne Otto'], $this->namen(['geschlecht' => 'ohne']));
        self::assertSame(['Kicker Kim'], $this->namen(['geschlecht' => 'd']));
        self::assertSame(['Alt Anna', 'Zukunft Zoe'], $this->namen(['geschlecht' => 'w']));
        self::assertSame(['Alt Anna', 'Passiv Paula', 'Zukunft Zoe'], $this->namen(['geschlecht' => 'w', 'status' => 'alle']));
        self::assertSame('aktive und passive · Geschlecht ohne Angabe', $this->ansicht(['geschlecht' => 'ohne', 'status' => 'alle'])->ergebnis->filterbeschreibung);
    }

    public function testTheChosenColumnsFollowNameAndFirstNameInTheirOwnOrder(): void
    {
        $vorbelegt = $this->ansicht();
        self::assertSame(['name', 'vorname', 'geburtsdatum', 'status', 'dabei'], self::schluessel($vorbelegt), 'without a choice: the preset');
        self::assertSame('noch dabei?', $vorbelegt->ergebnis->spalten[4]->titel);
        foreach ($vorbelegt->zeilen as $zeile) {
            self::assertSame('', $zeile->werte['dabei'], 'the column to tick on paper is empty');
        }

        $gewaehlt = $this->ansicht(['spalten' => ['ort', 'alter', 'mitgliedsnummer'], 'alter_von' => '67']);
        self::assertSame(['name', 'vorname', 'mitgliedsnummer', 'alter', 'ort'], self::schluessel($gewaehlt), 'the order of the offer, not of the click');
        self::assertSame(['name' => 'Alt', 'vorname' => 'Anna', 'mitgliedsnummer' => 1001, 'alter' => 67, 'ort' => 'Beispielstadt'], $gewaehlt->zeilen[0]->werte);
        self::assertSame($this->ids['Alt Anna'], $gewaehlt->zeilen[0]->mitgliedId);

        self::assertSame(self::schluessel($gewaehlt), self::schluessel($this->ansicht(['spalten' => 'mitgliedsnummer,ort,alter', 'alter_von' => '67'])), 'a link carries the joined value');
        self::assertSame(['alter_von' => '67', 'spalten' => 'mitgliedsnummer,alter,ort'], $gewaehlt->parameter(), 'kept in the links of the page');
    }

    public function testInvalidValuesAreIgnored(): void
    {
        $ansicht = $this->ansicht([
            'abteilung' => '999999',
            'status' => 'ehemalig',
            'geschlecht' => 'x',
            'alter_von' => 'abc',
            'alter_bis' => '-3',
            'jahrgang_von' => '1800',
            'jahrgang_bis' => ['2013'],
            'spalten' => ['iban', 'beitragsart', 'kontoinhaber'],
        ]);

        self::assertSame(['vorlage' => 'keine', 'abteilung' => 'alle', 'status' => 'aktiv', 'geschlecht' => 'alle', 'alter_von' => '', 'alter_bis' => '', 'jahrgang_von' => '', 'jahrgang_bis' => '', 'spalten' => 'geburtsdatum,status,dabei'], $ansicht->filter);
        self::assertCount(7, $ansicht->zeilen);

        $gemischt = $this->ansicht(['spalten' => ['iban', 'ort', 'beitrag_betrag']]);
        self::assertSame(['name', 'vorname', 'ort'], self::schluessel($gemischt), 'unknown columns fall away, known ones stay');
    }

    public function testNoBankOrFeeColumnCanBeChosen(): void
    {
        foreach (EigeneAuswahlListe::SPALTEN as $schluessel => $titel) {
            self::assertNotContains($schluessel, ['iban', 'bic', 'kontoinhaber', 'mandatsreferenz', 'mandatsdatum', 'beitragsart', 'zahlart', 'beitrag_betrag', 'beitrag_status']);
        }
        $alle = $this->ansicht(['spalten' => array_keys(EigeneAuswahlListe::SPALTEN), 'status' => 'alle'], Rolle::Admin);
        $text = json_encode(array_map(static fn($z): array => $z->werte, $alle->zeilen), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        self::assertStringNotContainsString('DE02', $text, 'not even the admin gets the IBAN');
    }

    public function testEveryRoleSeesTheListWithoutBankColumnsEvenWhenAskedFor(): void
    {
        foreach (Rolle::cases() as $rolle) {
            $this->als($rolle);
            $antwort = $this->get('/app/listen/eigene-auswahl', ['spalten' => ['iban', 'kontoinhaber']]);

            self::assertSame(200, $antwort->status, $rolle->value);
            self::assertStringContainsString('<a href="/app/listen/eigene-auswahl" aria-current="page">Eigene Auswahl</a>', $antwort->body, $rolle->value);
            self::assertStringContainsString('passen zu dieser Auswahl.', $antwort->body);
            self::assertStringNotContainsString('IBAN', $antwort->body, $rolle->value);
            self::assertStringNotContainsString('DE02', $antwort->body, $rolle->value);
            self::assertStringNotContainsString('Beitragsart', $antwort->body, $rolle->value);
        }
    }

    public function testThePageShowsFiltersColumnChoiceAndTheChosenColumnsOnly(): void
    {
        $this->als(Rolle::Admin);

        $seite = $this->get('/app/listen/eigene-auswahl', ['spalten' => ['ort'], 'status' => 'alle'])->body;

        self::assertStringContainsString('<input id="filter-alter_von" type="number" name="alter_von" value="" min="0" max="130" inputmode="numeric">', $seite);
        self::assertStringContainsString('<input id="filter-jahrgang_bis" type="number" name="jahrgang_bis" value="" min="1900" max="2200" inputmode="numeric">', $seite);
        self::assertStringContainsString('<label class="feld-haken"><input type="checkbox" name="spalten[]" value="ort" checked> Ort</label>', $seite);
        self::assertStringContainsString('<label class="feld-haken"><input type="checkbox" name="spalten[]" value="geburtsdatum"> Geburtsdatum</label>', $seite);
        self::assertStringContainsString('<p class="hinweis hinweis-info" role="status">8 Mitglieder passen zu dieser Auswahl.</p>', $seite);
        preg_match_all('#<th scope="col"[^>]*><a [^>]*>([^<]*)</a></th>#', $seite, $kopf);
        self::assertSame(['Name', 'Vorname', 'Ort'], $kopf[1]);
    }

    public function testExportsHoldExactlyNameFirstNameAndTheChosenColumns(): void
    {
        $this->als(Rolle::Lesend);
        $felder = ['spalten' => 'mitgliedsnummer,status,dabei', 'abteilung' => (string) $this->gymnastik];

        $csv = explode("\r\n", rtrim(substr(self::inhalt($this->exportieren($felder + ['format' => 'csv'])), 3), "\r\n"));
        self::assertSame('Name;Vorname;Mitgliedsnummer;Status;noch dabei?', $csv[0]);
        self::assertSame('Alt;Anna;1001;aktiv;', $csv[1], 'the column to tick is empty');
        self::assertCount(1 + 4, $csv, 'Alt, Jung, Ohne, Zukunft');

        $datei = tempnam(sys_get_temp_dir(), 'mv-auswahl-');
        self::assertIsString($datei);
        try {
            file_put_contents($datei, self::inhalt($this->exportieren($felder + ['format' => 'xlsx'])));
            $zip = new \ZipArchive();
            self::assertTrue($zip->open($datei, \ZipArchive::CHECKCONS));
            $blatt = simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
            self::assertInstanceOf(\SimpleXMLElement::class, $blatt);
            $blatt->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $kopf = array_map(static fn(\SimpleXMLElement $c): string => (string) $c->is->t, $blatt->xpath('//m:row[@r="1"]/m:c') ?: []);
            self::assertSame(['Name', 'Vorname', 'Mitgliedsnummer', 'Status', 'noch dabei?'], $kopf);
        } finally {
            @unlink($datei);
        }

        $pdf = new PdfLeser(self::inhalt($this->exportieren($felder + ['format' => 'pdf'])));
        self::assertSame(
            ['Eigene Auswahl', 'Gymnastik Test · nur aktive · Stand: ' . date('d.m.Y'), 'Name', 'Vorname', 'Mitgliedsnummer', 'Status', 'noch dabei?', 'Alt', 'Anna', '1001', 'aktiv'],
            array_slice($pdf->textliste(0), 0, 11),
            'no club name set: title, filters, the head and the rows; the empty column stays empty',
        );
    }

    public function testTheExportIsAuditedWithoutMemberData(): void
    {
        $konto = $this->als(Rolle::Vorstand);

        $antwort = $this->exportieren(['format' => 'csv']);
        self::inhalt($antwort);

        self::assertSame('attachment; filename="eigene-auswahl-' . date('Y-m-d') . '.csv"', $antwort->headers['Content-Disposition']);
        [$eintrag] = $this->dienste->audit()->neueste(1);
        self::assertSame('export.erzeugt', $eintrag->action);
        self::assertSame($konto->id, $eintrag->userId);
        self::assertSame('liste', $eintrag->entity);
        self::assertSame('eigene-auswahl', $eintrag->entityId);
        self::assertSame(['format' => 'csv', 'zeilen' => 7], json_decode($eintrag->details, true));
    }

    public function testARowOpensTheMemberOnTheListPage(): void
    {
        $this->als(Rolle::Admin);
        $id = $this->ids['Passiv Paula'];

        $seite = $this->get('/app/listen/eigene-auswahl', ['status' => 'passiv'])->body;
        self::assertStringContainsString('href="/app/listen/eigene-auswahl?status=passiv&amp;mitglied=' . $id . '"', $seite);
        self::assertStringNotContainsString('href="/app/mitglieder?mitglied=', $seite);

        $offen = $this->get('/app/listen/eigene-auswahl', ['status' => 'passiv', 'spalten' => ['ort'], 'mitglied' => (string) $id])->body;
        self::assertStringContainsString('<h2 id="mitglied-titel" tabindex="-1" autofocus>Paula Passiv</h2>', $offen);
        self::assertStringContainsString('<input type="hidden" name="zurueck" value="/app/listen/eigene-auswahl?status=passiv&amp;spalten=ort">', $offen, 'forms of the person lead back to this choice');
    }

    public function testTheBarrierefreiModeShowsTheList(): void
    {
        $this->als(Rolle::Verwaltung, barrierefrei: true);

        $seite = $this->get('/app/listen/eigene-auswahl')->body;

        self::assertStringContainsString('<html lang="de" class="modus-barrierefrei">', $seite);
        self::assertStringContainsString('<h2 id="liste-titel">Eigene Auswahl</h2>', $seite);
    }
}
