<?php

declare(strict_types=1);

namespace App\Support;

/**
 * How many entries a list shows per page - "Je Seite" in the pager
 * (docs/spec/06-oberflaeche.md section 3): 50, 100, 200 or all on one page.
 * The members, the lists and the fees share the choice, the URL parameter
 * `anzahl` and its values. Anything unknown means the default.
 */
final readonly class Seitengroesse
{
    /** 50 per page are enough for a club (06 section 3). */
    public const int STANDARD = 50;

    /** What "Je Seite" offers; 0 means all entries on one page. */
    public const array ANZAHLEN = [50, 100, 200, 0];

    /** The URL parameter and the name of the select. */
    public const string PARAMETER = 'anzahl';

    /** The URL value of "all on one page". */
    private const string ALLE = 'alle';

    /** @param int $anzahl one of ANZAHLEN */
    private function __construct(public int $anzahl)
    {
    }

    /** From a query string or a form; unknown values give the default. */
    public static function aus(mixed $wert): self
    {
        foreach (self::ANZAHLEN as $anzahl) {
            if ($wert === self::wertVon($anzahl)) {
                return new self($anzahl);
            }
        }

        return new self(self::STANDARD);
    }

    /** The URL value of a number of entries. */
    public static function wertVon(int $anzahl): string
    {
        return $anzahl === 0 ? self::ALLE : (string) $anzahl;
    }

    public function wert(): string
    {
        return self::wertVon($this->anzahl);
    }

    public function istStandard(): bool
    {
        return $this->anzahl === self::STANDARD;
    }

    /** @return array<string, string> the address parameter; the default stays out */
    public function parameter(): array
    {
        return $this->istStandard() ? [] : [self::PARAMETER => $this->wert()];
    }

    public function seiten(int $gesamt): int
    {
        return $this->anzahl === 0 ? 1 : max(1, (int) ceil($gesamt / $this->anzahl));
    }

    /** The page to show: 1 to seiten(), anything else is clamped. */
    public function seite(mixed $gewuenscht, int $gesamt): int
    {
        $nummer = is_string($gewuenscht) && preg_match('/^\d+$/D', $gewuenscht) === 1 ? (int) $gewuenscht : 1;

        return min(max(1, $nummer), $this->seiten($gesamt));
    }

    /**
     * The entries of one page.
     *
     * @template T
     * @param list<T> $eintraege
     * @return list<T>
     */
    public function ausschnitt(array $eintraege, int $seite): array
    {
        return $this->anzahl === 0 ? $eintraege : array_slice($eintraege, ($seite - 1) * $this->anzahl, $this->anzahl);
    }
}
