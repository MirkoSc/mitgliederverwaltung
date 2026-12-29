<?php

declare(strict_types=1);

namespace App\Listen;

use App\Support\Datum;

/**
 * One filter of a list. The page reads its value from the query string, the
 * export from the posted form - both through lesen(), so that a value is
 * always valid: an unknown option, a broken date or a year out of range
 * falls back to the default instead of failing.
 */
final readonly class ListenFilter
{
    private const int JAHR_MIN = 1900;

    private const int JAHR_MAX = 2200;

    /** Separates the keys of a Mehrfach value. */
    private const string TRENNER = ',';

    /**
     * @param array<string, string> $optionen value => label, for Auswahl and Mehrfach
     * @param int|null $min smallest value of a Zahl
     * @param int|null $max largest value of a Zahl
     */
    private function __construct(
        public string $name,
        public string $label,
        public FilterArt $art,
        public array $optionen,
        public string|int|bool $standard,
        public ?int $min = null,
        public ?int $max = null,
    ) {
        if (preg_match('/^[a-z][a-z0-9_]*$/D', $name) !== 1 || in_array($name, ['sortierung', 'richtung', 'seite', 'anzahl', 'format', '_csrf'], true)) {
            throw new \InvalidArgumentException(sprintf('Filter name "%s" is not allowed.', $name));
        }
    }

    /**
     * @param array<string, string> $optionen value => label; the first is the
     *        default unless $standard names another
     */
    public static function auswahl(string $name, string $label, array $optionen, ?string $standard = null): self
    {
        if ($optionen === []) {
            throw new \InvalidArgumentException('A selection needs options.');
        }
        $schluessel = array_map(strval(...), array_keys($optionen));
        $standard ??= $schluessel[0];
        if (!in_array($standard, $schluessel, true)) {
            throw new \InvalidArgumentException('The default is not among the options.');
        }

        return new self($name, $label, FilterArt::Auswahl, $optionen, $standard);
    }

    public static function haken(string $name, string $label): self
    {
        return new self($name, $label, FilterArt::Haken, [], false);
    }

    public static function jahr(string $name, string $label, int $standard): self
    {
        return new self($name, $label, FilterArt::Jahr, [], $standard);
    }

    /** @param string $standard "Y-m-d", or '' for "not set" */
    public static function datum(string $name, string $label, string $standard = ''): self
    {
        return new self($name, $label, FilterArt::Datum, [], $standard);
    }

    /**
     * A whole number from $min to $max, or '' when none is given (or an
     * invalid one) - e.g. "Alter von". A range is two of these.
     */
    public static function zahl(string $name, string $label, int $min, int $max): self
    {
        if ($min > $max) {
            throw new \InvalidArgumentException('The smallest value is larger than the largest.');
        }

        return new self($name, $label, FilterArt::Zahl, [], '', $min, $max);
    }

    /**
     * Several of the options as checkboxes. The value is the chosen keys
     * joined by commas in the order of the options (gewaehlt() splits it);
     * none chosen means $standard.
     *
     * @param array<string, string> $optionen value => label; keys of lowercase
     *        letters, digits and underscores
     * @param list<string> $standard the keys chosen by default
     */
    public static function mehrfach(string $name, string $label, array $optionen, array $standard): self
    {
        foreach (array_keys($optionen) as $schluessel) {
            if (preg_match('/^[a-z0-9_]+$/D', (string) $schluessel) !== 1) {
                throw new \InvalidArgumentException(sprintf('Option key "%s" must be lowercase letters, digits and underscores.', $schluessel));
            }
        }
        $wert = self::mehrfachWert($optionen, $standard);
        if ($standard === [] || count(self::gewaehlt($wert)) !== count(array_unique($standard))) {
            throw new \InvalidArgumentException('The default must be some of the options.');
        }

        return new self($name, $label, FilterArt::Mehrfach, $optionen, $wert);
    }

    /**
     * The keys of a Mehrfach value, in the order of the options.
     *
     * @return list<string>
     */
    public static function gewaehlt(string|int|bool $wert): array
    {
        return is_string($wert) && $wert !== '' ? explode(self::TRENNER, $wert) : [];
    }

    /**
     * The valid value out of a query string or a posted form.
     *
     * @param array<string, mixed> $eingabe
     */
    public function lesen(array $eingabe): string|int|bool
    {
        $roh = $eingabe[$this->name] ?? null;
        if ($this->art === FilterArt::Mehrfach) {
            // The form sends a list (name[]), a link the joined value.
            $teile = is_array($roh) ? $roh : (is_string($roh) ? explode(self::TRENNER, $roh) : []);
            $wert = self::mehrfachWert($this->optionen, array_map(
                static fn(mixed $teil): string => is_string($teil) ? trim($teil) : '',
                array_values($teile),
            ));

            return $wert === '' ? $this->standard : $wert;
        }
        if (!is_string($roh) && !is_int($roh)) {
            return $this->standard;
        }
        $roh = trim((string) $roh);

        return match ($this->art) {
            FilterArt::Auswahl => array_key_exists($roh, $this->optionen) ? $roh : $this->standard,
            FilterArt::Haken => in_array($roh, ['1', 'on', 'true'], true),
            FilterArt::Jahr => preg_match('/^\d{4}$/D', $roh) === 1
                && (int) $roh >= self::JAHR_MIN && (int) $roh <= self::JAHR_MAX ? (int) $roh : $this->standard,
            FilterArt::Datum => ($datum = Datum::ausEingabe($roh)) !== null ? Datum::fuerDatenbank($datum) : $this->standard,
            FilterArt::Zahl => preg_match('/^\d{1,6}$/D', $roh) === 1
                && (int) $roh >= (int) $this->min && (int) $roh <= (int) $this->max ? (int) $roh : $this->standard,
            FilterArt::Mehrfach => $this->standard, // handled above
        };
    }

    /**
     * The known keys among $schluessel, in the order of the options, joined.
     *
     * @param array<string, string> $optionen
     * @param list<string> $schluessel
     */
    private static function mehrfachWert(array $optionen, array $schluessel): string
    {
        $bekannt = array_filter(
            array_map(strval(...), array_keys($optionen)),
            static fn(string $s): bool => in_array($s, $schluessel, true),
        );

        return implode(self::TRENNER, $bekannt);
    }
}
