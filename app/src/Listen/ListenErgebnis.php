<?php

declare(strict_types=1);

namespace App\Listen;

/** What a list delivers for one set of filter values. */
final readonly class ListenErgebnis
{
    /**
     * @param list<Spalte> $spalten
     * @param list<ListenZeile> $zeilen in the list's own default order
     * @param list<string> $hinweise shown above the table, never in the export
     *        (e.g. members without a birth date in the BLSV report)
     * @param string $filterbeschreibung the filters in words for the head of
     *        the PDF, e.g. "Monat Januar 2027 · nur runde"; empty = no line
     * @param list<string> $infos shown above the table as plain information
     *        (e.g. the number of hits), never in the export
     */
    public function __construct(
        public array $spalten,
        public array $zeilen,
        public array $hinweise = [],
        public ?ListenNavigation $navigation = null,
        public string $filterbeschreibung = '',
        public array $infos = [],
    ) {
        $schluessel = array_map(static fn(Spalte $s): string => $s->schluessel, $spalten);
        if ($schluessel === [] || count($schluessel) !== count(array_unique($schluessel))) {
            throw new \InvalidArgumentException('A list needs at least one column, and column keys must be unique.');
        }
    }

    /**
     * The columns of the view: all but those for the export only. The export
     * takes $spalten.
     *
     * @return list<Spalte>
     */
    public function ansichtSpalten(): array
    {
        return array_values(array_filter($this->spalten, static fn(Spalte $s): bool => !$s->nurExport));
    }
}
