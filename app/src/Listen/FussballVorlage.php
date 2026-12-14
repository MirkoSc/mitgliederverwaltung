<?php

declare(strict_types=1);

namespace App\Listen;

/**
 * The football templates of the list "Eigene Auswahl" (issue #147,
 * docs/spec/09-listen-und-exporte.md section 2): the youth teams by year of
 * birth after the rule of the German football association, and the men.
 * The only place that knows the rule.
 *
 * - Season: from 1 July of year J the season is J/J+1, before it (J-1)/J.
 *   E is the second year of the season (2026/27 -> E = 2027).
 * - A youth team U<u> takes the years E-u and E-u+1; the G-Jugend (U7)
 *   takes E-7 and younger, without a lower bound.
 * - Herren: E-20 and older, without an upper bound - women included, as
 *   every template takes all sexes.
 */
enum FussballVorlage: string
{
    case G = 'g-jugend';
    case F = 'f-jugend';
    case E = 'e-jugend';
    case D = 'd-jugend';
    case C = 'c-jugend';
    case B = 'b-jugend';
    case A = 'a-jugend';
    case Herren = 'herren';

    /** The month the new season starts in. */
    private const int SAISONBEGINN_MONAT = 7;

    /** The age the men start at, counted like the "U" of the youth. */
    private const int HERREN_AB = 20;

    public function bezeichnung(): string
    {
        return match ($this) {
            self::Herren => 'Herren',
            default => $this->name . '-Jugend',
        };
    }

    /**
     * The first year of the season on $stichtag: 2026 for 2026/27.
     */
    public static function saisonbeginn(\DateTimeInterface $stichtag): int
    {
        $jahr = (int) $stichtag->format('Y');

        return (int) $stichtag->format('n') >= self::SAISONBEGINN_MONAT ? $jahr : $jahr - 1;
    }

    /** "2026/27" */
    public static function saison(\DateTimeInterface $stichtag): string
    {
        $beginn = self::saisonbeginn($stichtag);

        return sprintf('%d/%02d', $beginn, ($beginn + 1) % 100);
    }

    /**
     * The years of birth of this template on $stichtag, oldest first;
     * null where there is no bound (G-Jugend: no youngest year, Herren: no
     * oldest year).
     *
     * @return array{0: ?int, 1: ?int} [von, bis]
     */
    public function jahrgaenge(\DateTimeInterface $stichtag): array
    {
        $e = self::saisonbeginn($stichtag) + 1;

        return match ($this) {
            self::G => [$e - 7, null],
            self::Herren => [null, $e - self::HERREN_AB],
            default => [$e - $this->u(), $e - $this->u() + 1],
        };
    }

    /** The "U" of a youth team: U9 for the F-Jugend. */
    private function u(): int
    {
        return match ($this) {
            self::G => 7,
            self::F => 9,
            self::E => 11,
            self::D => 13,
            self::C => 15,
            self::B => 17,
            self::A => 19,
            self::Herren => self::HERREN_AB,
        };
    }
}
