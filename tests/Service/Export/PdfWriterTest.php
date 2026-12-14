<?php

declare(strict_types=1);

namespace App\Tests\Service\Export;

use App\Listen\ListenZeile;
use App\Listen\Spalte;
use App\Service\Export\PdfWriter;
use App\Tests\Support\PdfLeser;
use PHPUnit\Framework\TestCase;

/**
 * The PDF of a list, read back with a small parser of its own
 * (tests/Support/PdfLeser) - no external tools (docs/spec/09-listen-und-
 * exporte.md section 1, issue #144). Made-up names only.
 */
final class PdfWriterTest extends TestCase
{
    private const string STAND = '2026-12-14';

    /** @return list<Spalte> */
    private static function spalten(): array
    {
        return [
            Spalte::text('name', 'Name'),
            Spalte::datum('geburtstag', 'Geburtstag'),
            Spalte::zahl('alter', 'Alter'),
            Spalte::geld('betrag', 'Betrag'),
        ];
    }

    /**
     * @param array<string, string|int|null> $werte
     */
    private static function zeile(array $werte, int $id = 1): ListenZeile
    {
        return new ListenZeile($werte, $id);
    }

    /**
     * @param list<Spalte> $spalten
     * @param list<ListenZeile> $zeilen
     */
    private static function lesen(array $spalten, array $zeilen, string $verein = 'TSV Beispielstadt e. V.', string $filter = ''): PdfLeser
    {
        return new PdfLeser(PdfWriter::erzeugen($spalten, $zeilen, 'Geburtstage', $verein, $filter, new \DateTimeImmutable(self::STAND)));
    }

    public function testTheFileHasAValidFrameAndOnePortraitPage(): void
    {
        $pdf = self::lesen(self::spalten(), [self::zeile(['name' => 'Muster, Erika', 'geburtstag' => '1977-01-05', 'alter' => 50, 'betrag' => 123456])], filter: 'Monat Januar 2027 · nur runde');

        // The parser has checked header, xref offsets, startxref, stream lengths and %%EOF.
        self::assertStringEndsWith("%%EOF\n", $pdf->pdf);
        self::assertCount(1, $pdf->seiten());
        self::assertSame(595.28, $pdf->seiten()[0]['breite']);
        self::assertSame(841.89, $pdf->seiten()[0]['hoehe'], 'portrait');
        self::assertSame(
            [
                'TSV Beispielstadt e. V.',
                'Geburtstage',
                'Monat Januar 2027 · nur runde · Stand: 14.12.2026',
                'Name', 'Geburtstag', 'Alter', 'Betrag',
                'Muster, Erika', '05.01.1977', '50', "1.234,56\u{00A0}€",
                'Seite 1 von 1',
            ],
            $pdf->textliste(0),
        );
        $texte = $pdf->texte(0);
        self::assertTrue($texte[1]['fett'], 'the title is bold');
        self::assertTrue($texte[3]['fett'], 'the header row is bold');
        self::assertFalse($texte[7]['fett']);
        self::assertStringContainsString('/Title <feff', $pdf->info());
    }

    public function testWithoutClubNameAndFiltersOnlyTitleAndDateStandOnTop(): void
    {
        $pdf = self::lesen(self::spalten(), [], verein: '');

        self::assertSame(['Geburtstage', 'Stand: 14.12.2026', 'Name', 'Geburtstag', 'Alter', 'Betrag', 'Seite 1 von 1'], $pdf->textliste(0));
    }

    public function testUmlautsAndEuroAreWindows1252BytesAndOtherCharactersAQuestionMark(): void
    {
        $pdf = self::lesen(self::spalten(), [self::zeile(['name' => 'Jürgen Öß – „Zoë" 李', 'betrag' => 500])]);

        $roh = array_column($pdf->texte(0), 'roh');
        self::assertContains("J\xFCrgen \xD6\xDF \x96 \x84Zo\xEB\" ?", $roh);
        self::assertContains("5,00\xA0\x80", $roh);
        self::assertStringContainsString("J\xFCrgen", $pdf->seiten()[0]['inhalt'], 'the bytes stand in the content stream as they are');

        self::assertSame("\xE4\xF6\xFC\xC4\xD6\xDC\xDF\xE9\x80\x85\x96\x97\x84\x93", PdfWriter::winAnsi('äöüÄÖÜßé€…–—„“'));
        self::assertSame('a?b?c', PdfWriter::winAnsi("a😀b\u{0141}c"), 'outside Windows-1252');
        self::assertSame("ab\nc d", PdfWriter::winAnsi("a\x00b\r\nc\td"), 'control characters dropped, line breaks kept');
        self::assertSame('x?y', PdfWriter::winAnsi("x\xFFy"), 'broken UTF-8');
    }

    public function testATextCannotLeaveItsString(): void
    {
        $boese = 'a) Tj ET BT (b\\';
        $pdf = self::lesen([Spalte::text('name', 'Name')], [self::zeile(['name' => $boese])]);

        self::assertContains($boese, $pdf->textliste(0));
    }

    public function testManyRowsGiveSeveralPagesWithTheHeaderRowOnEach(): void
    {
        $zeilen = [];
        for ($n = 1; $n <= 150; $n++) {
            $zeilen[] = self::zeile(['name' => sprintf('Person %03d', $n), 'geburtstag' => '2000-02-29', 'alter' => $n, 'betrag' => $n * 100], $n);
        }

        $pdf = self::lesen(self::spalten(), $zeilen);

        $anzahl = count($pdf->seiten());
        self::assertGreaterThan(2, $anzahl);
        $personen = [];
        foreach (array_keys($pdf->seiten()) as $seite) {
            $texte = $pdf->textliste($seite);
            self::assertSame(['TSV Beispielstadt e. V.', 'Geburtstage', 'Stand: 14.12.2026', 'Name', 'Geburtstag', 'Alter', 'Betrag'], array_slice($texte, 0, 7), 'head and header row on every page');
            self::assertSame(sprintf('Seite %d von %d', $seite + 1, $anzahl), $texte[array_key_last($texte)]);
            $personen = [...$personen, ...array_values(array_filter($texte, static fn(string $t): bool => str_starts_with($t, 'Person ')))];
        }
        self::assertCount(150, $personen, 'every row once');
        self::assertSame('Person 001', $personen[0]);
        self::assertSame('Person 150', $personen[149]);
    }

    public function testManyOrWideColumnsTurnThePageToLandscape(): void
    {
        $spalten = [];
        $werte = [];
        for ($n = 1; $n <= 12; $n++) {
            $spalten[] = Spalte::text('spalte_' . $n, 'Spalte ' . $n);
            $werte['spalte_' . $n] = 'Beispielwert ' . $n;
        }

        $pdf = self::lesen($spalten, [self::zeile($werte)]);

        self::assertSame(841.89, $pdf->seiten()[0]['breite']);
        self::assertSame(595.28, $pdf->seiten()[0]['hoehe'], 'landscape');
    }

    public function testALongTextWrapsInItsCellAndKeepsThePortrait(): void
    {
        $text = trim(str_repeat('Bemerkung mit vielen Worten ', 20));

        $pdf = self::lesen([Spalte::text('name', 'Name'), Spalte::text('notiz', 'Notiz')], [self::zeile(['name' => 'Muster', 'notiz' => $text])]);

        self::assertSame(841.89, $pdf->seiten()[0]['hoehe'], 'still portrait');
        $teile = array_values(array_filter($pdf->textliste(0), static fn(string $t): bool => str_starts_with($t, 'Bemerkung') || str_starts_with($t, 'mit') || str_starts_with($t, 'vielen') || str_starts_with($t, 'Worten')));
        self::assertGreaterThan(1, count($teile), 'wrapped into several lines');
        self::assertSame($text, implode(' ', $teile), 'no word lost');
    }

    public function testNumbersAndAmountsAreRightAligned(): void
    {
        $pdf = self::lesen(self::spalten(), [
            self::zeile(['name' => 'A', 'alter' => 7, 'betrag' => 5]),
            self::zeile(['name' => 'B', 'alter' => 1234, 'betrag' => 123456], 2),
        ]);

        $x = [];
        foreach ($pdf->texte(0) as $text) {
            $x[$text['text']] = $text['x'];
        }
        self::assertGreaterThan($x['1234'], $x['7']);
        self::assertGreaterThan($x["1.234,56\u{00A0}€"], $x["0,05\u{00A0}€"]);
        self::assertSame($x['A'], $x['B'], 'text is left-aligned');
    }
}
