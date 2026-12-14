<?php

declare(strict_types=1);

namespace App\Service\Export;

use App\Listen\ListenZeile;
use App\Listen\Spalte;
use App\Listen\SpaltenTyp;

/**
 * A small PDF writer for the lists (docs/spec/09-listen-und-exporte.md
 * section 1): one table on A4 pages, to print or to pass on. Built in
 * memory, never stored on the webspace - like XlsxWriter, a few hundred
 * lines of exactly specified format instead of a large library (05 section 5).
 *
 * PDF 1.4 with the standard fonts Helvetica and Helvetica-Bold, not
 * embedded, in WinAnsiEncoding: the text is turned from UTF-8 into
 * Windows-1252, a character without a counterpart becomes "?". The widths
 * come from the font metrics (Helvetica), so the columns fit their content
 * and long texts wrap inside their cell.
 *
 * Portrait when the table fits, landscape otherwise; a table too wide even
 * for landscape gets a smaller font (down to 6 pt). Every page carries the
 * club name, the title, the filters and the date on top, the header row of
 * the table, and "Seite x von y" at the bottom. Text only ever goes into the
 * content streams as escaped literal strings: no links, no actions, no
 * scripts.
 */
final class PdfWriter
{
    private const float A4_KURZ = 595.28;
    private const float A4_LANG = 841.89;

    /** Margin on every side, 12.7 mm. */
    private const float RAND = 36.0;

    /** Font sizes of the table, tried in this order for a wide table. */
    private const array SCHRIFTGROESSEN = [9.0, 8.0, 7.0, 6.0, 5.0];

    /** Padding inside a cell, left/right and top/bottom, as a factor of the font size (3 pt at 9 pt). */
    private const float POLSTER = 1 / 3;

    /** Line height as a factor of the font size. */
    private const float ZEILENABSTAND = 1.2;

    /** A column wider than this (at 9 pt) wraps rather than turn the page to landscape. */
    private const float BREIT = 170.0;

    /** No single word makes a column wider than this share of the page. */
    private const float WORT_ANTEIL = 0.3;

    /** A column title broken by character keeps at least this much per line (1/1000 em, about five letters). */
    private const int TITEL_STUECK = 3000;

    /** Space kept free at the bottom for "Seite x von y". */
    private const float FUSS = 20.0;

    /** Unicode code point => Windows-1252 byte, for 0x80 to 0x9F. */
    private const array WINDOWS_1252 = [
        0x20AC => 0x80, 0x201A => 0x82, 0x0192 => 0x83, 0x201E => 0x84, 0x2026 => 0x85,
        0x2020 => 0x86, 0x2021 => 0x87, 0x02C6 => 0x88, 0x2030 => 0x89, 0x0160 => 0x8A,
        0x2039 => 0x8B, 0x0152 => 0x8C, 0x017D => 0x8E, 0x2018 => 0x91, 0x2019 => 0x92,
        0x201C => 0x93, 0x201D => 0x94, 0x2022 => 0x95, 0x2013 => 0x96, 0x2014 => 0x97,
        0x02DC => 0x98, 0x2122 => 0x99, 0x0161 => 0x9A, 0x203A => 0x9B, 0x0153 => 0x9C,
        0x017E => 0x9E, 0x0178 => 0x9F,
    ];

    /** Windows-1252 "…", put at the end of a cell cut short. */
    private const string AUSLASSUNG = "\x85";

    /**
     * @param list<Spalte> $spalten
     * @param iterable<ListenZeile> $zeilen
     * @param string $verein the club name; empty = no line for it
     * @param string $filter the filters of the view in words; empty = only the date
     */
    public static function erzeugen(
        array $spalten,
        iterable $zeilen,
        string $titel,
        string $verein = '',
        string $filter = '',
        ?\DateTimeImmutable $stand = null,
    ): string {
        $kopfzeile = array_map(static fn(Spalte $s): string => self::winAnsi($s->titel), $spalten);
        $rechts = array_map(static fn(Spalte $s): bool => $s->typ === SpaltenTyp::Zahl || $s->typ === SpaltenTyp::Geld, $spalten);
        $tabelle = [];
        foreach ($zeilen as $zeile) {
            $tabelle[] = array_map(
                static fn(Spalte $s): string => self::winAnsi(Zellwert::anzeige($s, $zeile->werte[$s->schluessel] ?? null)),
                $spalten,
            );
        }

        [$quer, $groesse, $breiten] = self::aufteilung($kopfzeile, $tabelle);
        $seitenbreite = $quer ? self::A4_LANG : self::A4_KURZ;
        $seitenhoehe = $quer ? self::A4_KURZ : self::A4_LANG;
        $nutzbreite = $seitenbreite - 2 * self::RAND;

        $info = array_filter([$filter, 'Stand: ' . ($stand ?? new \DateTimeImmutable('today'))->format('d.m.Y')], static fn(string $t): bool => $t !== '');
        $kopf = [];
        foreach ($verein === '' ? [] : self::umbrechen(self::winAnsi($verein), false, 10.0, $nutzbreite) as $text) {
            $kopf[] = [$text, false, 10.0, 13.0, false];
        }
        foreach (self::umbrechen(self::winAnsi($titel), true, 14.0, $nutzbreite) as $text) {
            $kopf[] = [$text, true, 14.0, 17.0, false];
        }
        foreach (self::umbrechen(self::winAnsi(implode(' · ', $info)), false, 9.0, $nutzbreite) as $text) {
            $kopf[] = [$text, false, 9.0, 12.0, true];
        }
        $kopfhoehe = array_sum(array_column($kopf, 3)) + 8.0;

        $zeilenhoehe = $groesse * self::ZEILENABSTAND;
        $kopfZellen = self::zellen($kopfzeile, $breiten, true, $groesse);
        $kopfZeilenhoehe = self::hoehe($kopfZellen, $groesse);
        $tabellenOben = $seitenhoehe - self::RAND - $kopfhoehe;
        $tabellenUnten = self::RAND + self::FUSS;
        $platz = $tabellenOben - $kopfZeilenhoehe - $tabellenUnten;
        $hoechstensZeilen = max(1, (int) floor(($platz - 2 * self::POLSTER * $groesse) / $zeilenhoehe));

        // Rows onto pages: a row that does not fit any more starts the next page.
        $seiten = [[]];
        $frei = $platz;
        foreach ($tabelle as $werte) {
            $zellen = self::gekuerzt(self::zellen($werte, $breiten, false, $groesse), $hoechstensZeilen);
            $hoehe = self::hoehe($zellen, $groesse);
            if ($hoehe > $frei && $seiten[array_key_last($seiten)] !== []) {
                $seiten[] = [];
                $frei = $platz;
            }
            $seiten[array_key_last($seiten)][] = $zellen;
            $frei -= $hoehe;
        }

        $inhalte = [];
        foreach ($seiten as $nummer => $zeilenDerSeite) {
            $ops = '';
            $y = $seitenhoehe - self::RAND;
            foreach ($kopf as [$text, $fett, $schrift, $abstand, $grau]) {
                $y -= $abstand;
                // Centred in its line: about 0.75 em above the baseline, 0.2 em below.
                $ops .= self::text($text, self::RAND, $y + ($abstand - 0.95 * $schrift) / 2 + 0.2 * $schrift, $schrift, $fett, $grau);
            }

            $y = $tabellenOben;
            $ops .= sprintf("0.92 g %s %s %s %s re f 0 g\n", self::zahl(self::RAND), self::zahl($y - $kopfZeilenhoehe), self::zahl($nutzbreite), self::zahl($kopfZeilenhoehe));
            $ops .= self::reihe($kopfZellen, $breiten, $rechts, $y, true, $groesse, $zeilenhoehe);
            $y -= $kopfZeilenhoehe;
            $ops .= self::linie($y, $nutzbreite, 0.8, '0.2');
            foreach ($zeilenDerSeite as $zellen) {
                $ops .= self::reihe($zellen, $breiten, $rechts, $y, false, $groesse, $zeilenhoehe);
                $y -= self::hoehe($zellen, $groesse);
                $ops .= self::linie($y, $nutzbreite, 0.3, '0.7');
            }

            $fuss = self::winAnsi(sprintf('Seite %d von %d', $nummer + 1, count($seiten)));
            $ops .= self::text($fuss, ($seitenbreite - self::breite($fuss, false, 8.0)) / 2, self::RAND, 8.0, false, true);
            $inhalte[] = $ops;
        }

        return self::dokument($inhalte, $seitenbreite, $seitenhoehe, $titel);
    }

    /**
     * UTF-8 to Windows-1252 (WinAnsiEncoding): line breaks stay "\n", tabs
     * become spaces, other control characters are dropped, a character
     * without a counterpart and broken UTF-8 become "?".
     */
    public static function winAnsi(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $text);
        if (preg_match('/[^\x20-\x7E\n]/', $text) !== 1) {
            return $text;
        }

        $aus = '';
        foreach (mb_str_split(mb_scrub($text, 'UTF-8'), 1, 'UTF-8') as $zeichen) {
            $code = mb_ord($zeichen, 'UTF-8');
            $aus .= match (true) {
                $code === false => '?',
                $code === 0x0A => "\n",
                $code < 0x20 || $code === 0x7F => '',
                $code < 0x7F => $zeichen,
                $code >= 0xA0 && $code <= 0xFF => chr($code),
                isset(self::WINDOWS_1252[$code]) => chr(self::WINDOWS_1252[$code]),
                default => '?',
            };
        }

        return $aus;
    }

    /**
     * Orientation, font size and column widths. Portrait when every column
     * gets its wish (a long text wraps from BREIT on), landscape otherwise;
     * there the largest font size at which no word has to break (down to
     * 5 pt for the full export with its 30 columns).
     *
     * @param list<string> $kopfzeile
     * @param list<list<string>> $tabelle
     * @return array{bool, float, list<float>} landscape?, font size, widths in pt
     */
    private static function aufteilung(array $kopfzeile, array $tabelle): array
    {
        // Widths in 1/1000 of the font size: the longest line, the longest
        // word, and the longest word of the cells alone.
        $zeile = [];
        $wort = [];
        $datenwort = array_fill_keys(array_keys($kopfzeile), 0);
        foreach ($kopfzeile as $i => $titel) {
            [$zeile[$i], $wort[$i]] = self::masse($titel, true);
        }
        foreach ($tabelle as $werte) {
            foreach ($werte as $i => $text) {
                [$z, $w] = self::masse($text, false);
                $zeile[$i] = max($zeile[$i], $z);
                $datenwort[$i] = max($datenwort[$i], $w);
            }
        }
        foreach ($datenwort as $i => $w) {
            // Where a title has to break, it keeps a few letters per line.
            $datenwort[$i] = max($w, min($wort[$i], self::TITEL_STUECK));
            $wort[$i] = max($wort[$i], $w);
        }

        $hoch = self::A4_KURZ - 2 * self::RAND;
        $groesse = self::SCHRIFTGROESSEN[0];
        if (array_sum(self::inPunkt($zeile, $wort, $groesse, $hoch)['wunsch']) <= $hoch) {
            return [false, $groesse, self::verteilen(self::inPunkt($zeile, $wort, $groesse, $hoch), $hoch)];
        }

        // Landscape: the largest font size at which no word breaks; failing
        // that, at which no word of the cells breaks (a column title may).
        $quer = self::A4_LANG - 2 * self::RAND;
        foreach ([$wort, $datenwort] as $woerter) {
            foreach (self::SCHRIFTGROESSEN as $groesse) {
                $masse = self::inPunkt($zeile, $woerter, $groesse, $quer);
                if (array_sum($masse['wort']) <= $quer) {
                    return [true, $groesse, self::verteilen($masse, $quer)];
                }
            }
        }

        return [true, $groesse, self::verteilen(self::inPunkt($zeile, $datenwort, $groesse, $quer), $quer)];
    }

    /**
     * Per column in pt, padding included: the longest word (at most a share
     * of the page), the wish (the longest line, at most BREIT) and the
     * longest line.
     *
     * @param array<int, int> $zeile
     * @param array<int, int> $wort
     * @return array{wort: list<float>, wunsch: list<float>, zeile: list<float>}
     */
    private static function inPunkt(array $zeile, array $wort, float $groesse, float $verfuegbar): array
    {
        $masse = ['wort' => [], 'wunsch' => [], 'zeile' => []];
        $breit = self::BREIT * $groesse / self::SCHRIFTGROESSEN[0];
        foreach ($zeile as $i => $einheiten) {
            $w = min($wort[$i] * $groesse / 1000, $verfuegbar * self::WORT_ANTEIL) + 2 * self::POLSTER * $groesse;
            $z = max($w, $einheiten * $groesse / 1000 + 2 * self::POLSTER * $groesse);
            $masse['wort'][] = $w;
            $masse['wunsch'][] = max($w, min($z, $breit));
            $masse['zeile'][] = $z;
        }

        return $masse;
    }

    /**
     * Widths that fill the table: every column its longest line if all fit
     * (stretched evenly); else every column its wish and the rest to the
     * long texts; else its longest word and the rest by the wishes; and if
     * not even the words fit, short columns keep theirs and the long words
     * share what is left equally, breaking by character.
     *
     * @param array{wort: list<float>, wunsch: list<float>, zeile: list<float>} $masse
     * @return list<float>
     */
    private static function verteilen(array $masse, float $verfuegbar): array
    {
        ['wort' => $wort, 'wunsch' => $wunsch, 'zeile' => $zeile] = $masse;
        $summeZeile = array_sum($zeile);
        $summeWunsch = array_sum($wunsch);
        $summeWort = array_sum($wort);

        if ($summeWort > $verfuegbar) {
            $rest = $verfuegbar;
            $offen = count($wort);
            $grenze = $verfuegbar;
            $sortiert = $wort;
            sort($sortiert);
            foreach ($sortiert as $breite) {
                if ($breite > $rest / $offen) {
                    $grenze = $rest / $offen;
                    break;
                }
                $rest -= $breite;
                $offen--;
            }

            return array_map(static fn(float $breite): float => min($breite, $grenze), $wort);
        }

        $breiten = [];
        foreach ($zeile as $i => $breite) {
            $breiten[] = match (true) {
                $summeZeile <= $verfuegbar => $breite * $verfuegbar / $summeZeile,
                $summeWunsch <= $verfuegbar => $wunsch[$i] + ($verfuegbar - $summeWunsch) * ($breite - $wunsch[$i]) / ($summeZeile - $summeWunsch),
                default => $wort[$i] + ($verfuegbar - $summeWort) * ($wunsch[$i] - $wort[$i]) / ($summeWunsch - $summeWort),
            };
        }

        return $breiten;
    }

    /** @return array{int, int} widest line and widest word, in 1/1000 of the font size */
    private static function masse(string $text, bool $fett): array
    {
        $zeile = 0;
        $wort = 0;
        foreach (explode("\n", $text) as $absatz) {
            $zeile = max($zeile, Helvetica::breite($absatz, $fett));
            foreach (explode(' ', $absatz) as $teil) {
                $wort = max($wort, Helvetica::breite($teil, $fett));
            }
        }

        return [$zeile, $wort];
    }

    /**
     * The lines of every cell of a row.
     *
     * @param list<string> $werte
     * @param list<float> $breiten
     * @return list<list<string>>
     */
    private static function zellen(array $werte, array $breiten, bool $fett, float $groesse): array
    {
        $zellen = [];
        foreach ($werte as $i => $text) {
            $zellen[] = self::umbrechen($text, $fett, $groesse, $breiten[$i] - 2 * self::POLSTER * $groesse);
        }

        return $zellen;
    }

    /**
     * Lines of at most $breite pt: at spaces, a word longer than a line by
     * character.
     *
     * @return list<string>
     */
    private static function umbrechen(string $text, bool $fett, float $groesse, float $breite): array
    {
        $hoechstens = (int) floor(max($breite, 1.0) * 1000 / $groesse);
        $zeilen = [];
        foreach (explode("\n", rtrim($text, "\n")) as $absatz) {
            $zeile = '';
            foreach (explode(' ', $absatz) as $wort) {
                $versuch = $zeile === '' ? $wort : $zeile . ' ' . $wort;
                if (Helvetica::breite($versuch, $fett) <= $hoechstens) {
                    $zeile = $versuch;
                    continue;
                }
                if ($zeile !== '') {
                    $zeilen[] = $zeile;
                }
                while (strlen($wort) > 1 && Helvetica::breite($wort, $fett) > $hoechstens) {
                    $laenge = 1;
                    while ($laenge < strlen($wort) - 1 && Helvetica::breite(substr($wort, 0, $laenge + 1), $fett) <= $hoechstens) {
                        $laenge++;
                    }
                    $zeilen[] = substr($wort, 0, $laenge);
                    $wort = substr($wort, $laenge);
                }
                $zeile = $wort;
            }
            $zeilen[] = $zeile;
        }

        return $zeilen;
    }

    /**
     * A row taller than a page keeps the lines that fit; "…" marks the cut.
     *
     * @param list<list<string>> $zellen
     * @return list<list<string>>
     */
    private static function gekuerzt(array $zellen, int $hoechstens): array
    {
        foreach ($zellen as $i => $zeilen) {
            if (count($zeilen) > $hoechstens) {
                $zeilen = array_slice($zeilen, 0, $hoechstens);
                $zeilen[$hoechstens - 1] .= self::AUSLASSUNG;
                $zellen[$i] = $zeilen;
            }
        }

        return $zellen;
    }

    /** @param list<list<string>> $zellen */
    private static function hoehe(array $zellen, float $groesse): float
    {
        return max(array_map(count(...), $zellen)) * $groesse * self::ZEILENABSTAND + 2 * self::POLSTER * $groesse;
    }

    /**
     * The text of one row, its top at $oben.
     *
     * @param list<list<string>> $zellen
     * @param list<float> $breiten
     * @param list<bool> $rechts
     */
    private static function reihe(array $zellen, array $breiten, array $rechts, float $oben, bool $fett, float $groesse, float $zeilenhoehe): string
    {
        $ops = '';
        $x = self::RAND;
        foreach ($zellen as $i => $zeilen) {
            // The baseline of a line: half the extra line height above, about 0.75 em ascent.
            $grundlinie = $oben - self::POLSTER * $groesse - ($zeilenhoehe - $groesse) / 2 - 0.75 * $groesse;
            foreach ($zeilen as $text) {
                if ($text !== '') {
                    $links = $rechts[$i]
                        ? $x + $breiten[$i] - self::POLSTER * $groesse - self::breite($text, $fett, $groesse)
                        : $x + self::POLSTER * $groesse;
                    $ops .= self::text($text, $links, $grundlinie, $groesse, $fett, false);
                }
                $grundlinie -= $zeilenhoehe;
            }
            $x += $breiten[$i];
        }

        return $ops;
    }

    private static function text(string $winAnsi, float $x, float $y, float $groesse, bool $fett, bool $grau): string
    {
        $text = sprintf(
            "BT /%s %s Tf %s %s Td (%s) Tj ET\n",
            $fett ? 'F2' : 'F1',
            self::zahl($groesse),
            self::zahl($x),
            self::zahl($y),
            strtr($winAnsi, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\n" => ' ']),
        );

        return $grau ? "0.35 g\n" . $text . "0 g\n" : $text;
    }

    private static function linie(float $y, float $breite, float $staerke, string $grau): string
    {
        return sprintf("%s G %s w %s %s m %s %s l S\n", $grau, self::zahl($staerke), self::zahl(self::RAND), self::zahl($y), self::zahl(self::RAND + $breite), self::zahl($y));
    }

    private static function breite(string $winAnsi, bool $fett, float $groesse): float
    {
        return Helvetica::breite($winAnsi, $fett) * $groesse / 1000;
    }

    /** A number for the content stream: at most two decimals, a point, no exponent. */
    private static function zahl(float $wert): string
    {
        $text = rtrim(rtrim(sprintf('%.2F', $wert), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }

    /**
     * The file around the page contents: catalog, page tree, the two
     * fonts, document info, one page and one compressed content stream per
     * page, then the cross-reference table with the byte offset of every
     * object.
     *
     * @param list<string> $inhalte content stream of every page
     */
    private static function dokument(array $inhalte, float $breite, float $hoehe, string $titel): string
    {
        $seitenNummern = array_map(static fn(int $n): int => 6 + 2 * $n, array_keys($inhalte));
        $objekte = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [' . implode(' ', array_map(static fn(int $n): string => $n . ' 0 R', $seitenNummern)) . '] /Count ' . count($inhalte) . ' >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            // The title in UTF-16BE, so the viewer shows umlauts in its window title.
            5 => '<< /Title <' . bin2hex("\xFE\xFF" . mb_convert_encoding(mb_scrub($titel, 'UTF-8'), 'UTF-16BE', 'UTF-8')) . '> /Producer (Mitgliederverwaltung) >>',
        ];
        $format = '[0 0 ' . self::zahl($breite) . ' ' . self::zahl($hoehe) . ']';
        foreach ($inhalte as $n => $ops) {
            $daten = (string) gzcompress($ops, 6);
            $objekte[6 + 2 * $n] = '<< /Type /Page /Parent 2 0 R /MediaBox ' . $format
                . ' /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . (7 + 2 * $n) . ' 0 R >>';
            $objekte[7 + 2 * $n] = '<< /Length ' . strlen($daten) . " /Filter /FlateDecode >>\nstream\n" . $daten . "\nendstream";
        }

        // The second line marks the file as binary for transfer programs.
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $versatz = [];
        foreach ($objekte as $nummer => $objekt) {
            $versatz[$nummer] = strlen($pdf);
            $pdf .= $nummer . " 0 obj\n" . $objekt . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objekte) + 1) . "\n0000000000 65535 f \n";
        foreach ($versatz as $stelle) {
            $pdf .= sprintf("%010d 00000 n \n", $stelle);
        }

        return $pdf . 'trailer' . "\n<< /Size " . (count($objekte) + 1) . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    }
}
