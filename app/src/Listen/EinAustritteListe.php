<?php

declare(strict_types=1);

namespace App\Listen;

use App\Dienste;
use App\Domain\ErweiterteSuche;
use App\Domain\Geschlecht;
use App\Domain\Konto;
use App\Domain\MitgliederFilter;
use App\Domain\Permission;
use App\Repository\AbteilungRepository;
use App\Repository\MitgliederListeRepository;
use App\Support\Datum;

/**
 * "Ein- und Austritte" (docs/spec/09-listen-und-exporte.md section 2, issue
 * #159): who joined and who left in a year - by default the current one -
 * with the columns ticked by the user, to look at and to export.
 *
 * Joined counts everyone with an entry date in the year, also who has left
 * since. Left counts everyone with an exit date in the year, also one noted
 * for later (marked "vorgemerkt") - unlike the statistics, which count only
 * exits already reached. With both chosen a column "Art" tells them apart,
 * and who joined and left in the same year has two rows.
 *
 * Filtering happens in SQL (MitgliederListeRepository::auswahl()). Bank and
 * fee columns are not offered at all, so no parameter can ask for them.
 */
final readonly class EinAustritteListe implements Liste
{
    public const string SCHLUESSEL = 'ein-austritte';

    private const string EINTRITTE = 'eintritte';

    private const string AUSTRITTE = 'austritte';

    private const string BEIDE = 'beide';

    /** What "Zeigen" offers; the first is the default. */
    private const array ARTEN = [
        self::EINTRITTE => 'Eintritte',
        self::AUSTRITTE => 'Austritte',
        self::BEIDE => 'Eintritte und Austritte',
    ];

    /** Only shown when exits are: in a list of entries it would say nothing. */
    private const string GRUND = 'austrittsgrund';

    /** The columns to choose from, in the order they appear. Never bank or fee columns. */
    public const array SPALTEN = [
        self::GRUND => 'Austrittsgrund (nur bei Austritten)',
        'mitgliedsnummer' => 'Mitgliedsnummer',
        'geburtsdatum' => 'Geburtsdatum',
        'geschlecht' => 'Geschlecht',
        'status' => 'Status',
        'abteilungen' => 'Abteilungen',
        'eintrittsdatum' => 'Eintrittsdatum',
        'austrittsdatum' => 'Austrittsdatum',
        'strasse' => 'Straße',
        'plz' => 'PLZ',
        'ort' => 'Ort',
        'telefon' => 'Telefon',
        'handy' => 'Handy',
        'email' => 'E-Mail',
    ];

    /** The columns ticked when none are chosen. */
    public const array VORBELEGT = [self::GRUND, 'geburtsdatum', 'abteilungen'];

    private const string ALLE = 'alle';

    /** The years of ListenFilter::jahr(), for "Zurück" and "Vor". */
    private const int JAHR_MIN = 1900;
    private const int JAHR_MAX = 2200;

    /** The database is only asked when the list is shown. */
    public function __construct(private Dienste $dienste, private ?\DateTimeImmutable $heute = null)
    {
    }

    public static function erzeugen(Dienste $dienste): self
    {
        return new self($dienste);
    }

    public function schluessel(): string
    {
        return self::SCHLUESSEL;
    }

    public function titel(): string
    {
        return 'Ein- und Austritte';
    }

    public function beschreibung(): string
    {
        return 'Eintritte und Austritte eines Jahres, auch schon vermerkte künftige.';
    }

    public function reihenfolge(): int
    {
        return 75;
    }

    public function recht(): Permission
    {
        return Permission::ListenSehen;
    }

    public function filter(): array
    {
        $abteilungen = [self::ALLE => 'Alle Abteilungen'];
        foreach (new AbteilungRepository($this->dienste->pdo())->alle() as $abteilung) {
            $abteilungen[(string) $abteilung->id] = $abteilung->name . ($abteilung->aktiv ? '' : ' (inaktiv)');
        }

        return [
            ListenFilter::auswahl('art', 'Zeigen', self::ARTEN),
            ListenFilter::jahr('jahr', 'Jahr', $this->diesesJahr()),
            ListenFilter::auswahl('abteilung', 'Abteilung', $abteilungen),
            ListenFilter::mehrfach('spalten', 'Spalten', self::SPALTEN, self::VORBELEGT),
        ];
    }

    public function ergebnis(array $filter, Konto $konto): ListenErgebnis
    {
        $heute = $this->heute ?? Datum::heute();
        $art = (string) $filter['art'];
        $jahr = (int) $filter['jahr'];
        $abteilungId = $filter['abteilung'] === self::ALLE ? null : (int) $filter['abteilung'];

        $spalten = $this->spalten($art, ListenFilter::gewaehlt($filter['spalten']));
        $zeilen = [];
        $saetze = [];
        foreach ($art === self::BEIDE ? [self::EINTRITTE, self::AUSTRITTE] : [$art] as $eine) {
            $anzahl = 0;
            $kuenftig = 0;
            foreach ($this->mitglieder($eine, $jahr, $abteilungId, $heute) as $m) {
                $datum = $eine === self::EINTRITTE ? $m['eintrittsdatum'] : $m['austrittsdatum'];
                $nochNicht = $datum > $heute;
                $anzahl++;
                $kuenftig += $nochNicht ? 1 : 0;
                $zeilen[] = new ListenZeile(self::werte($spalten, $m, $eine, $datum, $heute), $m['id'], $nochNicht ? 'vorgemerkt' : null);
            }
            $saetze[] = self::zaehlung($eine, $anzahl, $kuenftig);
        }
        // In the order of the year; on the same day by name, as SQL delivers them.
        $tag = match ($art) {
            self::EINTRITTE => 'eintrittsdatum',
            self::AUSTRITTE => 'austrittsdatum',
            default => 'datum',
        };
        usort($zeilen, static fn(ListenZeile $a, ListenZeile $b): int => $a->werte[$tag] <=> $b->werte[$tag]);

        return new ListenErgebnis(
            $spalten,
            $zeilen,
            navigation: new ListenNavigation(
                'Jahr ' . $jahr,
                ['jahr' => max(self::JAHR_MIN, $jahr - 1)],
                ['jahr' => min(self::JAHR_MAX, $jahr + 1)],
            ),
            filterbeschreibung: implode(' · ', array_filter([
                self::ARTEN[$art],
                'Jahr ' . $jahr,
                $abteilungId === null ? '' : $this->abteilung($abteilungId),
            ], static fn(string $teil): bool => $teil !== '')),
            // With no hits the general "empty" message of the list view is enough.
            infos: $zeilen === [] ? [] : [$jahr . ': ' . implode(' und ', $saetze) . '.'],
        );
    }

    /** "austritte-2026" - never personal data. */
    public function dateiname(array $filter): string
    {
        $art = (string) ($filter['art'] ?? self::EINTRITTE);

        return ($art === self::BEIDE ? self::SCHLUESSEL : $art) . '-' . (int) ($filter['jahr'] ?? $this->diesesJahr());
    }

    private function diesesJahr(): int
    {
        return (int) ($this->heute ?? Datum::heute())->format('Y');
    }

    private function abteilung(int $id): string
    {
        foreach (new AbteilungRepository($this->dienste->pdo())->alle() as $abteilung) {
            if ($abteilung->id === $id) {
                return $abteilung->name;
            }
        }

        return '';
    }

    /**
     * Who joined or left in the year, former members included, by name.
     *
     * @return list<array<string, mixed>> the rows of MitgliederListeRepository::auswahl()
     */
    private function mitglieder(string $art, int $jahr, ?int $abteilungId, \DateTimeImmutable $heute): array
    {
        $von = sprintf('%04d-01-01', $jahr);
        $bis = sprintf('%04d-12-31', $jahr);

        return new MitgliederListeRepository($this->dienste->pdo(), false)->auswahl(new MitgliederFilter(
            abteilungId: $abteilungId,
            mitEhemaligen: true,
            anzahl: 0,
            erweitert: $art === self::EINTRITTE
                ? new ErweiterteSuche(eintrittVon: $von, eintrittBis: $bis)
                : new ErweiterteSuche(austrittVon: $von, austrittBis: $bis),
        ), $heute);
    }

    /**
     * Name and Vorname, the date the list is about, then the chosen ones.
     *
     * @param list<string> $gewaehlt
     * @return list<Spalte>
     */
    private function spalten(string $art, array $gewaehlt): array
    {
        $spalten = [Spalte::text('name', 'Name'), Spalte::text('vorname', 'Vorname')];
        if ($art === self::BEIDE) {
            array_push($spalten, Spalte::text('art', 'Art'), Spalte::datum('datum', 'Datum'));
        } else {
            $immer = $art === self::EINTRITTE ? 'eintrittsdatum' : 'austrittsdatum';
            $spalten[] = Spalte::datum($immer, self::SPALTEN[$immer]);
            $gewaehlt = array_diff($gewaehlt, [$immer]);
        }
        foreach ($gewaehlt as $schluessel) {
            if ($schluessel === self::GRUND) {
                if ($art !== self::EINTRITTE) {
                    $spalten[] = Spalte::text(self::GRUND, 'Austrittsgrund');
                }
                continue;
            }
            $titel = self::SPALTEN[$schluessel];
            $spalten[] = match ($schluessel) {
                'mitgliedsnummer' => Spalte::zahl($schluessel, $titel),
                'geburtsdatum', 'eintrittsdatum', 'austrittsdatum' => Spalte::datum($schluessel, $titel),
                default => Spalte::text($schluessel, $titel),
            };
        }

        return $spalten;
    }

    /**
     * @param list<Spalte> $spalten
     * @param array<string, mixed> $m
     * @return array<string, string|int|\DateTimeInterface|null>
     */
    private static function werte(array $spalten, array $m, string $art, \DateTimeImmutable $datum, \DateTimeImmutable $heute): array
    {
        $alle = [
            ...$m,
            'name' => $m['nachname'],
            'art' => $art === self::EINTRITTE ? 'Eintritt' : 'Austritt',
            'datum' => $datum,
            'geschlecht' => $m['geschlecht'] === null ? '' : (Geschlecht::tryFrom($m['geschlecht'])?->bezeichnung() ?? ''),
            'status' => match (true) {
                $m['austrittsdatum'] !== null && $m['austrittsdatum'] <= $heute => 'ehemalig',
                $m['aktiv'] => 'aktiv',
                default => 'passiv',
            },
            'abteilungen' => implode(', ', $m['abteilungen']),
            // The reason belongs to the row of the exit.
            self::GRUND => $art === self::AUSTRITTE ? $m['austrittsgrund'] : '',
        ];
        $werte = [];
        foreach ($spalten as $spalte) {
            $werte[$spalte->schluessel] = $alle[$spalte->schluessel];
        }

        return $werte;
    }

    /** "12 Eintritte", "7 Austritte (3 davon vorgemerkt)" */
    private static function zaehlung(string $art, int $anzahl, int $kuenftig): string
    {
        $wort = $art === self::EINTRITTE ? 'Eintritt' : 'Austritt';

        return $anzahl . ' ' . $wort . ($anzahl === 1 ? '' : 'e')
            . match (true) {
                $kuenftig === 0 => '',
                $anzahl === 1 => ' (vorgemerkt)',
                default => ' (' . $kuenftig . ' davon vorgemerkt)',
            };
    }
}
