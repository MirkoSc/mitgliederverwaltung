<?php

/**
 * List and opened person side by side (design system "Liste neben
 * Mitglied", 06-oberflaeche.md sections 3 and 5): the part htmx swaps as a
 * whole. The list with filters, table (cards on a phone), paging and the
 * export on the left; the person - the building block of #86 - on the
 * right. Markup as in the pattern page /admin/designsystem.
 *
 * Every link that keeps the list keeps the opened person and its tab; the
 * links of the person lead back to this page ($einbettung).
 *
 * @var \App\Listen\ListenAnsicht $ansicht
 * @var int $seite
 * @var list<\App\Listen\ListenZeile> $zeilen
 * @var list<\App\Service\Export\ExportFormat> $formate
 * @var string $pfad
 * @var \App\App\Mitglied\Einbettung $einbettung
 * @var \App\App\Mitglied\GeoeffnetesMitglied $geoeffnet
 * @var bool $darfMitglied
 * @var string|null $csrf
 */

use App\Listen\FilterArt;
use App\Listen\ListenFilter;
use App\Listen\Spalte;
use App\Listen\SpaltenTyp;
use App\Support\Seitengroesse;

$liste = $ansicht->liste;
$ergebnis = $ansicht->ergebnis;
$spalten = $ergebnis->ansichtSpalten(); // export-only columns stay out of the table
$anzahl = count($ansicht->zeilen);
$seiten = $ansicht->seitenzahl();
$hatAktion = array_filter($ansicht->zeilen, static fn(\App\Listen\ListenZeile $z): bool => $z->aktion !== null) !== [];
$offen = $geoeffnet->id();

/**
 * The state of this list - the current filters, order, page and opened
 * person - changed by $aenderungen (null removes a value). Empty, unchecked
 * and default values are left out.
 *
 * @param array<string, string|int|bool|null> $aenderungen
 * @return array<string, string>
 */
$abfrage = static function (array $aenderungen = []) use ($ansicht, $seite, $offen, $geoeffnet): array {
    $abfrage = $ansicht->parameter($aenderungen, $seite);
    if ($offen !== null) {
        $abfrage['mitglied'] = (string) $offen;
        if ($geoeffnet->reiter !== null) {
            $abfrage['reiter'] = $geoeffnet->reiter;
        }
    }

    return $abfrage;
};

/** The same as an address. @param array<string, string|int|bool|null> $aenderungen */
$link = static function (array $aenderungen = []) use ($pfad, $abfrage): string {
    $parameter = $abfrage($aenderungen);

    return $pfad . ($parameter === [] ? '' : '?' . http_build_query($parameter));
};

/** Attributes of a link that keeps the list and the person: swaps the whole area. */
$bleibt = static fn(array $aenderungen, string $swap = 'outerHTML'): string => $einbettung->link($link($aenderungen), swap: $swap);

/** The cell as shown: dates and amounts in German form. */
$zelle = static function (Spalte $spalte, string|int|\DateTimeInterface|null $wert): string {
    if ($wert === null || $wert === '') {
        return '';
    }

    return match ($spalte->typ) {
        SpaltenTyp::Datum => datum($wert instanceof \DateTimeInterface ? $wert : (string) $wert),
        SpaltenTyp::Geld => is_int($wert) ? geld($wert) : (string) $wert,
        default => $wert instanceof \DateTimeInterface ? datum($wert) : (string) $wert,
    };
};

/** The filter values worth sending along with a form (checked boxes, set values). */
$versteckt = static function () use ($ansicht): array {
    $felder = [];
    foreach ($ansicht->filter as $name => $wert) {
        if ($wert !== false && $wert !== '') {
            $felder[$name] = $wert === true ? '1' : (string) $wert;
        }
    }

    return $felder;
};
?>
<div class="geteilt<?= $geoeffnet->klasse() ?>" id="listen-bereich">
    <div class="geteilt-liste">
        <?php if ($geoeffnet->unbekannt): ?>
            <p class="hinweis hinweis-warnung">Dieses Mitglied gibt es nicht mehr. Möglicherweise wurde es gelöscht.</p>
        <?php endif; ?>

    <section class="liste-seite" aria-labelledby="liste-titel">
        <h2 id="liste-titel"><?= e($liste->titel()) ?></h2>
        <p><?= e($liste->beschreibung()) ?></p>

        <?php foreach ($ergebnis->hinweise as $hinweis): ?>
            <p class="hinweis hinweis-warnung"><?= e($hinweis) ?></p>
        <?php endforeach; ?>

        <?php if ($liste->filter() !== []): ?>
            <form class="suche" method="get" action="<?= e($pfad) ?>">
                <?php if ($offen !== null): ?>
                    <input type="hidden" name="mitglied" value="<?= e($offen) ?>">
                    <?php if ($geoeffnet->reiter !== null): ?><input type="hidden" name="reiter" value="<?= e($geoeffnet->reiter) ?>"><?php endif; ?>
                <?php endif; ?>
                <?php if ($ansicht->sortierung !== null): ?>
                    <input type="hidden" name="sortierung" value="<?= e($ansicht->sortierung) ?>">
                    <?php if ($ansicht->absteigend): ?><input type="hidden" name="richtung" value="ab"><?php endif; ?>
                <?php endif; ?>
                <?php foreach ($ansicht->groesse->parameter() as $name => $wert): ?>
                    <input type="hidden" name="<?= e($name) ?>" value="<?= e($wert) ?>">
                <?php endforeach; ?>
                <div class="filter">
                    <?php foreach ($liste->filter() as $filter): ?>
                        <?php /** @var ListenFilter $filter */ $wert = $ansicht->filter[$filter->name]; $id = 'filter-' . $filter->name; ?>
                        <?php if ($filter->art === FilterArt::Mehrfach): ?>
                            <?php $gewaehlt = ListenFilter::gewaehlt($wert); ?>
                            <details class="aufklapper filter-mehrfach">
                                <summary><?= e($filter->label) ?>: <?= e(implode(', ', array_map(static fn(string $s): string => $filter->optionen[$s] ?? $s, $gewaehlt))) ?></summary>
                                <fieldset class="feldgruppe haken-spalten">
                                    <legend class="nur-lesehilfe"><?= e($filter->label) ?></legend>
                                    <?php foreach ($filter->optionen as $wertOption => $bezeichnung): ?>
                                        <label class="feld-haken"><input type="checkbox" name="<?= e($filter->name) ?>[]" value="<?= e((string) $wertOption) ?>"<?= in_array((string) $wertOption, $gewaehlt, true) ? ' checked' : '' ?>> <?= e($bezeichnung) ?></label>
                                    <?php endforeach; ?>
                                </fieldset>
                            </details>
                        <?php elseif ($filter->art === FilterArt::Haken): ?>
                            <label class="feld-haken"><input type="checkbox" name="<?= e($filter->name) ?>" value="1"<?= $wert === true ? ' checked' : '' ?>> <?= e($filter->label) ?></label>
                        <?php else: ?>
                            <div class="feld<?= $filter->art === FilterArt::Zahl ? ' feld-zahl' : '' ?>">
                                <label for="<?= e($id) ?>"><?= e($filter->label) ?></label>
                                <?php if ($filter->art === FilterArt::Auswahl): ?>
                                    <select id="<?= e($id) ?>" name="<?= e($filter->name) ?>">
                                        <?php foreach ($filter->optionen as $wertOption => $bezeichnung): ?>
                                            <option value="<?= e((string) $wertOption) ?>"<?= (string) $wertOption === (string) $wert ? ' selected' : '' ?>><?= e($bezeichnung) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($filter->art === FilterArt::Zahl): ?>
                                    <input id="<?= e($id) ?>" type="number" name="<?= e($filter->name) ?>" value="<?= e((string) $wert) ?>" min="<?= e((string) $filter->min) ?>" max="<?= e((string) $filter->max) ?>" inputmode="numeric">
                                <?php elseif ($filter->art === FilterArt::Jahr): ?>
                                    <input id="<?= e($id) ?>" type="number" name="<?= e($filter->name) ?>" value="<?= e((string) $wert) ?>" min="1900" max="2200" inputmode="numeric">
                                <?php else: ?>
                                    <input id="<?= e($id) ?>" type="date" name="<?= e($filter->name) ?>" value="<?= e((string) $wert) ?>">
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <button type="submit" class="knopf">Anzeigen</button>
                </div>
            </form>
        <?php endif; ?>

        <?php if ($ergebnis->navigation !== null): ?>
            <nav class="blaettern" aria-label="Zeitraum">
                <a class="knopf" <?= $bleibt($ergebnis->navigation->zurueck + ['seite' => null]) ?>>Zurück</a>
                <p class="blaettern-stand"><?= e($ergebnis->navigation->titel) ?></p>
                <a class="knopf" <?= $bleibt($ergebnis->navigation->vor + ['seite' => null]) ?>>Vor</a>
            </nav>
        <?php endif; ?>

        <?php foreach ($ergebnis->infos as $info): ?>
            <p class="hinweis hinweis-info" role="status"><?= e($info) ?></p>
        <?php endforeach; ?>

        <?php if ($anzahl === 0): ?>
            <div class="leer">
                <p>Für diese Auswahl gibt es keine Einträge.</p>
                <?php if ($liste->filter() !== []): ?>
                    <p class="knopfreihe"><a class="knopf" <?= $einbettung->link($pfad . ($offen !== null ? '?mitglied=' . $offen : ''), swap: 'outerHTML') ?>>Filter zurücksetzen</a></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="tabelle-rahmen blaettern-ziel" id="listen-tabelle">
                <table class="liste">
                    <caption><?= $anzahl === 1 ? '1 Eintrag' : e((string) $anzahl) . ' Einträge' ?><?= $ansicht->sortierung !== null ? ', sortiert' : '' ?></caption>
                    <thead>
                        <tr>
                            <?php foreach ($spalten as $spalte): ?>
                                <?php
                                $sortiert = $spalte->schluessel === $ansicht->sortierung;
                                $richtung = $sortiert && !$ansicht->absteigend ? 'ab' : null;
                                ?>
                                <th scope="col"<?= $sortiert ? ' aria-sort="' . ($ansicht->absteigend ? 'descending' : 'ascending') . '"' : '' ?><?= $spalte->nebenspalte ? ' class="nebenspalte"' : '' ?>><a <?= $bleibt(['sortierung' => $spalte->schluessel, 'richtung' => $richtung, 'seite' => null]) ?>><?= e($spalte->titel) ?></a></th>
                            <?php endforeach; ?>
                            <?php if ($hatAktion): ?><th scope="col">Vermerk</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($zeilen as $zeile): ?>
                            <tr>
                                <?php foreach ($spalten as $nr => $spalte): ?>
                                    <?php
                                    $text = $zelle($spalte, $zeile->werte[$spalte->schluessel] ?? null);
                                    $klassen = array_filter([
                                        $nr === 0 ? 'liste-titel' : null,
                                        $spalte->typ === SpaltenTyp::Zahl || $spalte->typ === SpaltenTyp::Geld ? 'zahl' : null,
                                        $spalte->nebenspalte ? 'nebenspalte' : null,
                                    ]);
                                    ?>
                                    <td<?= $nr > 0 ? ' data-label="' . e($spalte->titel) . '"' : '' ?><?= $klassen === [] ? '' : ' class="' . e(implode(' ', $klassen)) . '"' ?>>
                                        <?php if ($nr === 0 && $zeile->mitgliedId !== null && $darfMitglied): ?>
                                            <?php /* The person opens beside the list; a second click closes it again. */ ?>
                                            <?php $istOffen = $offen === $zeile->mitgliedId; ?>
                                            <a <?= $istOffen ? $einbettung->link($einbettung->rueckweg()) : $einbettung->link($einbettung->adresse($zeile->mitgliedId, $zeile->reiter), 'mitglied') ?><?= $istOffen ? ' aria-current="true"' : '' ?>><?= e($text) ?></a>
                                        <?php else: ?>
                                            <?= e($text) ?>
                                        <?php endif; ?>
                                        <?php if ($nr === 0 && $zeile->marke !== null): ?>
                                            <span class="etikett etikett-info"><?= e($zeile->marke) ?></span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <?php if ($hatAktion): ?>
                                    <td data-label="Vermerk">
                                        <?php if ($zeile->aktion !== null): ?>
                                            <form method="post" action="<?= e($zeile->aktion->pfad) ?>">
                                                <input type="hidden" name="_csrf" value="<?= e((string) $csrf) ?>">
                                                <input type="hidden" name="zurueck" value="<?= e($link()) ?>">
                                                <?php foreach ($zeile->aktion->felder as $name => $wert): ?>
                                                    <input type="hidden" name="<?= e($name) ?>" value="<?= e($wert) ?>">
                                                <?php endforeach; ?>
                                                <button type="submit" class="knopf<?= $zeile->aktion->zurueckgenommen ? '' : ' knopf-haupt' ?>"><?= e($zeile->aktion->beschriftung) ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php
            $groesse = $ansicht->groesse;
            $seitenLink = static fn(int $nummer): string => $bleibt(['seite' => $nummer], 'outerHTML show:#listen-tabelle:top');
            $formAdresse = $pfad;
            $formFelder = $abfrage(['seite' => null, Seitengroesse::PARAMETER => null]);
            $formHtmx = $einbettung->formular('change from:find select, submit');
            require __DIR__ . '/../partials/blaettern.php';
            ?>

            <section class="listen-export" aria-labelledby="export-titel">
                <h3 id="export-titel">Liste exportieren</h3>
                <p class="hinweis hinweis-info">Die Datei enthält Mitgliederdaten im Klartext. Bewahren Sie sie sicher auf
                    und löschen Sie sie, sobald Sie sie nicht mehr brauchen. Sie enthält alle <?= e($anzahl) ?>
                    <?= $anzahl === 1 ? 'Eintrag' : 'Einträge' ?> der Auswahl, nicht nur die Seite.</p>
                <form class="formular listen-export-formular" method="post" action="<?= e($pfad) ?>/export">
                    <input type="hidden" name="_csrf" value="<?= e((string) $csrf) ?>">
                    <?php foreach ($versteckt() as $name => $wert): ?>
                        <input type="hidden" name="<?= e($name) ?>" value="<?= e($wert) ?>">
                    <?php endforeach; ?>
                    <?php if ($ansicht->sortierung !== null): ?>
                        <input type="hidden" name="sortierung" value="<?= e($ansicht->sortierung) ?>">
                        <?php if ($ansicht->absteigend): ?><input type="hidden" name="richtung" value="ab"><?php endif; ?>
                    <?php endif; ?>
                    <div class="feld">
                        <label for="export-format">Dateiformat</label>
                        <select id="export-format" name="format">
                            <?php foreach ($formate as $format): ?>
                                <option value="<?= e($format->value) ?>"><?= e($format->bezeichnung()) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="formular-aktionen">
                        <button type="submit" class="knopf knopf-haupt">Liste exportieren</button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </section>
    </div>

    <?= $geoeffnet->html ?>
</div>
