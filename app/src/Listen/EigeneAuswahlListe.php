<?php

declare(strict_types=1);

namespace App\Listen;

use App\Dienste;
use App\Domain\ErweiterteSuche;
use App\Domain\Geschlecht;
use App\Domain\Konto;
use App\Domain\MitgliederFilter;
use App\Domain\MitgliederStatus;
use App\Domain\Permission;
use App\Repository\AbteilungRepository;
use App\Repository\MitgliederListeRepository;
use App\Support\Alter;
use App\Support\Datum;

/**
 * "Eigene Auswahl" (docs/spec/09-listen-und-exporte.md section 2, issue
 * #146): a list of members put together by a few filters - department,
 * active/passive, age, year of birth, sex - with the columns ticked by the
 * user, e.g. for a trainer to tick off who is still there. Nothing is
 * saved; nothing is changed from the list.
 *
 * All filters are AND; former members never appear. Filtering happens in
 * SQL (MitgliederListeRepository::auswahl(), the same conditions as the
 * member list); an age or year of birth leaves out members without a date
 * of birth. Bank and fee columns are not offered at all, so no parameter
 * can ask for them.
 *
 * The filter values are choices, not personal data, and stand in the
 * address like those of the other lists - so a link can preset them
 * (e.g. `?abteilung=3&jahrgang_von=2012&jahrgang_bis=2013`).
 */
final readonly class EigeneAuswahlListe implements Liste
{
    public const string SCHLUESSEL = 'eigene-auswahl';

    /** Youngest and oldest age the filter accepts. */
    private const int ALTER_MIN = 0;
    private const int ALTER_MAX = 130;

    /** Years of birth the filter accepts (as ListenFilter::jahr()). */
    private const int JAHR_MIN = 1900;
    private const int JAHR_MAX = 2200;

    /** "Name" and "Vorname" are always there, in front. */
    private const array IMMER = ['name' => 'Name', 'vorname' => 'Vorname'];

    /** The columns to choose from, in the order they appear. Never bank or fee columns. */
    public const array SPALTEN = [
        'mitgliedsnummer' => 'Mitgliedsnummer',
        'geburtsdatum' => 'Geburtsdatum',
        'alter' => 'Alter',
        'geschlecht' => 'Geschlecht',
        'status' => 'Status',
        'abteilungen' => 'Abteilungen',
        'strasse' => 'Straße',
        'plz' => 'PLZ',
        'ort' => 'Ort',
        'telefon' => 'Telefon',
        'handy' => 'Handy',
        'email' => 'E-Mail',
        'eintrittsdatum' => 'Eintrittsdatum',
        'dabei' => 'noch dabei?',
    ];

    /** The columns ticked when none are chosen. */
    public const array VORBELEGT = ['geburtsdatum', 'status', 'dabei'];

    private const string ALLE = 'alle';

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
        return 'Eigene Auswahl';
    }

    public function reihenfolge(): int
    {
        return 80;
    }

    public function recht(): Permission
    {
        return Permission::ListenSehen;
    }

    public function beschreibung(): string
    {
        return 'Mitglieder nach Abteilung, Status, Alter, Jahrgang und Geschlecht auswählen, die Spalten festlegen und exportieren – etwa als Liste für Trainer zum Ankreuzen.';
    }

    public function filter(): array
    {
        $abteilungen = [self::ALLE => 'Alle Abteilungen'];
        foreach (new AbteilungRepository($this->dienste->pdo())->alle() as $abteilung) {
            $abteilungen[(string) $abteilung->id] = $abteilung->name . ($abteilung->aktiv ? '' : ' (inaktiv)');
        }
        $geschlechter = [self::ALLE => 'Alle'];
        foreach (Geschlecht::cases() as $geschlecht) {
            $geschlechter[$geschlecht->value] = $geschlecht->bezeichnung();
        }
        $geschlechter[ErweiterteSuche::OHNE_ANGABE] = 'ohne Angabe';

        return [
            ListenFilter::auswahl('abteilung', 'Abteilung', $abteilungen),
            ListenFilter::auswahl('status', 'Status', [
                MitgliederStatus::Aktiv->value => MitgliederStatus::Aktiv->bezeichnung(),
                MitgliederStatus::Passiv->value => MitgliederStatus::Passiv->bezeichnung(),
                MitgliederStatus::Alle->value => MitgliederStatus::Alle->bezeichnung(),
            ]),
            ListenFilter::auswahl('geschlecht', 'Geschlecht', $geschlechter),
            ListenFilter::zahl('alter_von', 'Alter von', self::ALTER_MIN, self::ALTER_MAX),
            ListenFilter::zahl('alter_bis', 'Alter bis', self::ALTER_MIN, self::ALTER_MAX),
            ListenFilter::zahl('jahrgang_von', 'Jahrgang von', self::JAHR_MIN, self::JAHR_MAX),
            ListenFilter::zahl('jahrgang_bis', 'Jahrgang bis', self::JAHR_MIN, self::JAHR_MAX),
            ListenFilter::mehrfach('spalten', 'Spalten', self::SPALTEN, self::VORBELEGT),
        ];
    }

    public function ergebnis(array $filter, Konto $konto): ListenErgebnis
    {
        $heute = $this->heute ?? Datum::heute();
        $abteilungId = $filter['abteilung'] === self::ALLE ? null : (int) $filter['abteilung'];
        $geschlecht = $filter['geschlecht'] === self::ALLE ? '' : (string) $filter['geschlecht'];
        $zahl = static fn(string $name): ?int => is_int($filter[$name]) ? $filter[$name] : null;
        $alterVon = $zahl('alter_von');
        $alterBis = $zahl('alter_bis');
        $jahrVon = $zahl('jahrgang_von');
        $jahrBis = $zahl('jahrgang_bis');

        $auswahl = new MitgliederFilter(
            abteilungId: $abteilungId,
            status: MitgliederStatus::tryFrom((string) $filter['status']) ?? MitgliederStatus::Aktiv,
            anzahl: 0,
            erweitert: new ErweiterteSuche(
                geschlecht: $geschlecht,
                alterVon: $alterVon,
                alterBis: $alterBis,
                geburtVon: $jahrVon === null ? null : sprintf('%04d-01-01', $jahrVon),
                geburtBis: $jahrBis === null ? null : sprintf('%04d-12-31', $jahrBis),
            ),
        );
        $mitglieder = new MitgliederListeRepository($this->dienste->pdo(), false)->auswahl($auswahl, $heute);

        $gewaehlt = ListenFilter::gewaehlt($filter['spalten']);
        $spalten = [Spalte::text('name', self::IMMER['name']), Spalte::text('vorname', self::IMMER['vorname'])];
        foreach ($gewaehlt as $schluessel) {
            $spalten[] = self::spalte($schluessel);
        }

        $zeilen = [];
        foreach ($mitglieder as $m) {
            $alle = [
                'name' => $m['nachname'],
                'vorname' => $m['vorname'],
                'mitgliedsnummer' => $m['mitgliedsnummer'],
                'geburtsdatum' => $m['geburtsdatum'],
                'alter' => $m['geburtsdatum'] === null ? null : Alter::am($m['geburtsdatum'], $heute),
                'geschlecht' => $m['geschlecht'] === null ? '' : (Geschlecht::tryFrom($m['geschlecht'])?->bezeichnung() ?? ''),
                'status' => $m['aktiv'] ? 'aktiv' : 'passiv',
                'abteilungen' => implode(', ', $m['abteilungen']),
                'strasse' => $m['strasse'],
                'plz' => $m['plz'],
                'ort' => $m['ort'],
                'telefon' => $m['telefon'],
                'handy' => $m['handy'],
                'email' => $m['email'],
                'eintrittsdatum' => $m['eintrittsdatum'],
                'dabei' => '',
            ];
            $werte = [];
            foreach ($spalten as $spalte) {
                $werte[$spalte->schluessel] = $alle[$spalte->schluessel];
            }
            $zeilen[] = new ListenZeile($werte, $m['id']);
        }

        $anzahl = count($zeilen);
        // With no hits the general "empty" message of the list view is enough.
        $infos = [];
        if ($anzahl > 0) {
            $info = $anzahl === 1 ? '1 Mitglied passt zu dieser Auswahl.' : $anzahl . ' Mitglieder passen zu dieser Auswahl.';
            if ($alterVon !== null || $alterBis !== null || $jahrVon !== null || $jahrBis !== null) {
                $info .= ' Mitglieder ohne Geburtsdatum sind nicht dabei.';
            }
            $infos[] = $info;
        }

        return new ListenErgebnis(
            $spalten,
            $zeilen,
            filterbeschreibung: $this->beschreibungDerFilter($filter, $alterVon, $alterBis, $jahrVon, $jahrBis),
            infos: $infos,
        );
    }

    public function dateiname(array $filter): string
    {
        return self::SCHLUESSEL . '-' . ($this->heute ?? Datum::heute())->format('Y-m-d');
    }

    private static function spalte(string $schluessel): Spalte
    {
        $titel = self::SPALTEN[$schluessel];

        return match ($schluessel) {
            'mitgliedsnummer', 'alter' => Spalte::zahl($schluessel, $titel),
            'geburtsdatum', 'eintrittsdatum' => Spalte::datum($schluessel, $titel),
            default => Spalte::text($schluessel, $titel),
        };
    }

    /**
     * The filters in words for the head of the PDF, e.g. "Gymnastik · nur
     * aktive · Alter ab 67".
     *
     * @param array<string, string|int|bool> $filter
     */
    private function beschreibungDerFilter(array $filter, ?int $alterVon, ?int $alterBis, ?int $jahrVon, ?int $jahrBis): string
    {
        $teile = [];
        $optionen = [];
        foreach ($this->filter() as $f) {
            $optionen[$f->name] = $f->optionen;
        }
        if ($filter['abteilung'] !== self::ALLE) {
            $teile[] = $optionen['abteilung'][(string) $filter['abteilung']] ?? '';
        }
        $teile[] = mb_strtolower(MitgliederStatus::tryFrom((string) $filter['status'])?->bezeichnung() ?? '');
        if ($filter['geschlecht'] === ErweiterteSuche::OHNE_ANGABE) {
            $teile[] = 'Geschlecht ohne Angabe';
        } elseif ($filter['geschlecht'] !== self::ALLE) {
            $teile[] = $optionen['geschlecht'][(string) $filter['geschlecht']] ?? '';
        }
        $teile[] = self::bereich('Alter', $alterVon, $alterBis);
        $teile[] = self::bereich('Jahrgang', $jahrVon, $jahrBis);

        return implode(' · ', array_filter($teile, static fn(string $t): bool => $t !== ''));
    }

    /** "Alter ab 67", "Alter bis 12", "Alter 10 bis 14", "Alter 67" - or '' when not set. */
    private static function bereich(string $wort, ?int $von, ?int $bis): string
    {
        return match (true) {
            $von !== null && $bis !== null => $von === $bis ? "$wort $von" : "$wort $von bis $bis",
            $von !== null => "$wort ab $von",
            $bis !== null => "$wort bis $bis",
            default => '',
        };
    }
}
