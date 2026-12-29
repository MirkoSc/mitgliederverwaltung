<?php

declare(strict_types=1);

namespace App\Listen;

use App\Domain\Konto;
use App\Support\Seitengroesse;

/**
 * A list for one request: validated filter values and the sort order on top
 * of what the list delivers. The page and the export both build it from the
 * same parameters - so the export has exactly the columns, filters and order
 * of the view (09 section 1).
 */
final readonly class ListenAnsicht
{
    /**
     * @param array<string, string|int|bool> $filter
     * @param list<ListenZeile> $zeilen all rows, sorted
     */
    private function __construct(
        public Liste $liste,
        public array $filter,
        public ListenErgebnis $ergebnis,
        public ?string $sortierung,
        public bool $absteigend,
        public array $zeilen,
        public Seitengroesse $groesse,
    ) {
    }

    /**
     * @param array<string, mixed> $eingabe query string of the page or posted form of the export
     */
    public static function aus(Liste $liste, array $eingabe, Konto $konto): self
    {
        $filter = [];
        foreach ($liste->filter() as $f) {
            $filter[$f->name] = $f->lesen($eingabe);
        }
        $ergebnis = $liste->ergebnis($filter, $konto);

        $sortierung = is_string($eingabe['sortierung'] ?? null) ? $eingabe['sortierung'] : null;
        $spalte = null;
        foreach ($ergebnis->ansichtSpalten() as $s) {
            if ($s->schluessel === $sortierung) {
                $spalte = $s;
            }
        }
        $absteigend = $spalte !== null && ($eingabe['richtung'] ?? null) === 'ab';

        return new self(
            $liste,
            $filter,
            $ergebnis,
            $spalte?->schluessel,
            $absteigend,
            $spalte === null ? $ergebnis->zeilen : self::sortiert($ergebnis->zeilen, $spalte, $absteigend),
            Seitengroesse::aus($eingabe[Seitengroesse::PARAMETER] ?? null),
        );
    }

    public function seitenzahl(): int
    {
        return $this->groesse->seiten(count($this->zeilen));
    }

    /** The page to show: 1 to seitenzahl(), anything else is clamped. */
    public function seite(mixed $gewuenscht): int
    {
        return $this->groesse->seite($gewuenscht, count($this->zeilen));
    }

    /**
     * The state of this view as address parameters: the filters that differ
     * from their default, the sort order, the page and its size - nothing else, so the
     * address stays short and a person opened beside the list (06 section 5)
     * is added by whoever embeds the list. $aenderungen changes values
     * (null removes one); a changed value that equals its default is left
     * out as well.
     *
     * @param array<string, string|int|bool|null> $aenderungen
     * @param int|null $seite the page to carry, null or 1 = none
     * @return array<string, string>
     */
    public function parameter(array $aenderungen = [], ?int $seite = null): array
    {
        $standards = [];
        foreach ($this->liste->filter() as $f) {
            $standards[$f->name] = $f->standard;
        }
        $werte = [
            ...$this->filter,
            'sortierung' => $this->sortierung,
            'richtung' => $this->absteigend ? 'ab' : null,
            'seite' => $seite !== null && $seite > 1 ? $seite : null,
            ...$this->groesse->parameter(),
            ...$aenderungen,
        ];
        $abfrage = [];
        foreach ($werte as $name => $wert) {
            if ($wert === null || $wert === false || $wert === '' || $wert === ($standards[$name] ?? null)) {
                continue;
            }
            $abfrage[$name] = $wert === true ? '1' : (string) $wert;
        }

        return $abfrage;
    }

    /** @return list<ListenZeile> */
    public function zeilenAufSeite(int $seite): array
    {
        return $this->groesse->ausschnitt($this->zeilen, $seite);
    }

    /**
     * @param list<ListenZeile> $zeilen
     * @return list<ListenZeile>
     */
    private static function sortiert(array $zeilen, Spalte $spalte, bool $absteigend): array
    {
        $schluessel = static fn(ListenZeile $z): string|int|null => self::sortwert($z->werte[$spalte->schluessel] ?? null, $spalte->typ);
        // usort is stable: rows with equal values keep the list's own order.
        usort($zeilen, static function (ListenZeile $a, ListenZeile $b) use ($schluessel, $absteigend): int {
            $x = $schluessel($a);
            $y = $schluessel($b);
            // Empty cells last, whichever way it is sorted.
            if ($x === null || $y === null) {
                return ($x === null) <=> ($y === null);
            }

            $vergleich = is_string($x) && is_string($y) ? strcmp($x, $y) : $x <=> $y; // "10" is no number here

            return $absteigend ? -$vergleich : $vergleich;
        });

        return $zeilen;
    }

    private static function sortwert(string|int|\DateTimeInterface|null $wert, SpaltenTyp $typ): string|int|null
    {
        if ($wert === null || $wert === '') {
            return null;
        }
        if ($wert instanceof \DateTimeInterface) {
            return $wert->format('Y-m-d H:i:s');
        }
        if ($typ === SpaltenTyp::Zahl || $typ === SpaltenTyp::Geld) {
            return (int) $wert;
        }
        if ($typ === SpaltenTyp::Datum) {
            return (string) $wert; // "Y-m-d" sorts as text
        }

        // An umlaut sorts as its base letter ("Müller" as "Muller", after "Mueller").
        return strtr(mb_strtolower((string) $wert), ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss']);
    }
}
