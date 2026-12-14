<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PHPUnit\Framework\Assert;

/**
 * Reads back the PDF of App\Service\Export\PdfWriter, without external
 * tools: checks the frame of the file the way a viewer relies on it
 * (header, cross-reference table whose offsets point at the objects,
 * startxref, %%EOF, stream lengths) and returns the pages with their size
 * and the text drawn on them. Only as much PDF as that writer produces.
 */
final class PdfLeser
{
    /** @var array<int, array{dict: string, stream: string|null}> object number => object */
    private array $objekte = [];

    /** @var list<array{breite: float, hoehe: float, inhalt: string}> */
    private array $seiten = [];

    public function __construct(public readonly string $pdf)
    {
        Assert::assertStringStartsWith("%PDF-1.4\n", $pdf);
        Assert::assertSame(1, preg_match('/startxref\n(\d+)\n%%EOF\n$/D', $pdf, $treffer), 'startxref and %%EOF at the end');
        $xref = (int) $treffer[1];
        Assert::assertSame("xref\n", substr($pdf, $xref, 5), 'startxref points at the xref table');

        $stelle = $xref + 5;
        $kopf = substr($pdf, $stelle, (int) strpos($pdf, "\n", $stelle) - $stelle);
        Assert::assertSame(1, preg_match('/^0 (\d+)$/D', $kopf, $treffer));
        $anzahl = (int) $treffer[1];
        $stelle += strlen($kopf) + 1;
        for ($nummer = 0; $nummer < $anzahl; $nummer++) {
            $eintrag = substr($pdf, $stelle + 20 * $nummer, 20);
            Assert::assertSame(1, preg_match('/^(\d{10}) (\d{5}) ([nf]) \n$/D', $eintrag, $teile), 'an xref entry has 20 bytes');
            if ($teile[3] === 'n') {
                $this->objekte[$nummer] = $this->objekt((int) $teile[1], $nummer);
            }
        }
        $stelle += 20 * $anzahl;
        Assert::assertSame(1, preg_match('/^trailer\n<< \/Size (\d+) \/Root (\d+) 0 R \/Info (\d+) 0 R >>\nstartxref\n/', substr($pdf, $stelle), $treffer));
        Assert::assertSame($anzahl, (int) $treffer[1], '/Size counts the objects');

        $katalog = $this->dict((int) $treffer[2]);
        Assert::assertStringContainsString('/Type /Catalog', $katalog);
        $baum = $this->dict($this->verweis($katalog, 'Pages'));
        Assert::assertSame(1, preg_match('/\/Kids \[([^\]]*)\] \/Count (\d+)/', $baum, $kinder));
        preg_match_all('/(\d+) 0 R/', $kinder[1], $seiten);
        Assert::assertCount((int) $kinder[2], $seiten[1], '/Count matches the kids');
        foreach ($seiten[1] as $nummer) {
            $seite = $this->dict((int) $nummer);
            Assert::assertSame(1, preg_match('/\/MediaBox \[0 0 ([\d.]+) ([\d.]+)\]/', $seite, $format));
            Assert::assertStringContainsString('/F1 3 0 R /F2 4 0 R', $seite);
            $inhalt = $this->objekte[$this->verweis($seite, 'Contents')];
            Assert::assertNotNull($inhalt['stream']);
            $this->seiten[] = ['breite' => (float) $format[1], 'hoehe' => (float) $format[2], 'inhalt' => $inhalt['stream']];
        }
        foreach ([3 => 'Helvetica', 4 => 'Helvetica-Bold'] as $nummer => $schrift) {
            Assert::assertSame('<< /Type /Font /Subtype /Type1 /BaseFont /' . $schrift . ' /Encoding /WinAnsiEncoding >>', $this->dict($nummer));
        }
    }

    /** @return list<array{breite: float, hoehe: float, inhalt: string}> content streams decompressed */
    public function seiten(): array
    {
        return $this->seiten;
    }

    /**
     * The strings drawn on a page, in order, as Windows-1252 bytes - or in
     * UTF-8, with position, font and size.
     *
     * @return list<array{text: string, roh: string, x: float, y: float, fett: bool, groesse: float}>
     */
    public function texte(int $seite): array
    {
        preg_match_all(
            '/BT \/(F[12]) ([\d.]+) Tf (-?[\d.]+) (-?[\d.]+) Td \(((?:\\\\.|[^\\\\()])*)\) Tj ET/s',
            $this->seiten[$seite]['inhalt'],
            $treffer,
            PREG_SET_ORDER,
        );

        return array_map(static function (array $t): array {
            $roh = (string) preg_replace_callback('/\\\\(.)/s', static fn(array $z): string => $z[1], $t[5]);

            return [
                'text' => mb_convert_encoding($roh, 'UTF-8', 'Windows-1252'),
                'roh' => $roh,
                'x' => (float) $t[3],
                'y' => (float) $t[4],
                'fett' => $t[1] === 'F2',
                'groesse' => (float) $t[2],
            ];
        }, $treffer);
    }

    /** @return list<string> the strings of a page in UTF-8 */
    public function textliste(int $seite): array
    {
        return array_column($this->texte($seite), 'text');
    }

    /** Every string of every page in UTF-8, joined by line breaks. */
    public function text(): string
    {
        $alle = [];
        foreach (array_keys($this->seiten) as $seite) {
            $alle = [...$alle, ...$this->textliste($seite)];
        }

        return implode("\n", $alle);
    }

    public function info(): string
    {
        return $this->dict(5);
    }

    /** @return array{dict: string, stream: string|null} */
    private function objekt(int $stelle, int $nummer): array
    {
        $anfang = $nummer . " 0 obj\n";
        Assert::assertSame($anfang, substr($this->pdf, $stelle, strlen($anfang)), sprintf('the xref offset of object %d points at it', $nummer));
        $stelle += strlen($anfang);
        $zeilenende = (int) strpos($this->pdf, "\n", $stelle);
        $dict = substr($this->pdf, $stelle, $zeilenende - $stelle);
        $rest = substr($this->pdf, $zeilenende + 1, 7);
        if ($rest === "endobj\n") {
            return ['dict' => $dict, 'stream' => null];
        }

        Assert::assertSame("stream\n", $rest);
        Assert::assertSame(1, preg_match('/\/Length (\d+) \/Filter \/FlateDecode/', $dict, $laenge));
        $daten = substr($this->pdf, $zeilenende + 8, (int) $laenge[1]);
        Assert::assertSame("\nendstream\nendobj\n", substr($this->pdf, $zeilenende + 8 + (int) $laenge[1], 18), '/Length is the length of the stream');
        $inhalt = gzuncompress($daten);
        Assert::assertIsString($inhalt);

        return ['dict' => $dict, 'stream' => $inhalt];
    }

    private function dict(int $nummer): string
    {
        Assert::assertArrayHasKey($nummer, $this->objekte, sprintf('object %d exists', $nummer));

        return $this->objekte[$nummer]['dict'];
    }

    private function verweis(string $dict, string $name): int
    {
        Assert::assertSame(1, preg_match('/\/' . $name . ' (\d+) 0 R/', $dict, $treffer));

        return (int) $treffer[1];
    }
}
