<?php

/**
 * The pager below a list (design system "Liste", 06-oberflaeche.md section
 * 3): "Vorherige Seite", "Seite x von y" with "Je Seite", "Nächste Seite".
 * Also shown with one page when a larger size was chosen - without it nobody
 * could go back from "Alle". Used by the lists and the fees; the members have
 * their own, whose select belongs to the search form.
 *
 * A new page starts at the top of the table (`blaettern-ziel` in the CSS);
 * the caller's links see to it.
 *
 * "Je Seite" is a form of its own with the state of the list as hidden
 * fields: with htmx the change applies at once, without a script the button
 * sends it. A new size starts on page 1.
 *
 * @var \App\Support\Seitengroesse $groesse
 * @var int $seite
 * @var int $seiten
 * @var \Closure(int): string $seitenLink attributes of the link to a page (HTML)
 * @var string $formAdresse where "Je Seite" leads, without a query
 * @var array<string, string> $formFelder the state of the list, without page and size
 * @var string $formHtmx the htmx attributes of the form (HTML)
 */

use App\Support\Seitengroesse;
?>
<?php if ($seiten > 1 || !$groesse->istStandard()): ?>
    <nav class="blaettern" aria-label="Seiten der Liste">
        <?php if ($seite > 1): ?>
            <a class="knopf" <?= $seitenLink($seite - 1) ?>>Vorherige Seite</a>
        <?php else: ?>
            <span class="knopf" aria-disabled="true">Vorherige Seite</span>
        <?php endif; ?>
        <div class="blaettern-mitte">
            <p class="blaettern-stand">Seite <?= e($seite) ?> von <?= e($seiten) ?></p>
            <form class="feld blaettern-anzahl" method="get" action="<?= e($formAdresse) ?>" <?= $formHtmx ?>>
                <?php foreach ($formFelder as $name => $wert): ?>
                    <input type="hidden" name="<?= e($name) ?>" value="<?= e($wert) ?>">
                <?php endforeach; ?>
                <label for="je-seite">Je Seite</label>
                <select id="je-seite" name="<?= e(Seitengroesse::PARAMETER) ?>">
                    <?php foreach (Seitengroesse::ANZAHLEN as $anzahlJeSeite): ?>
                        <option value="<?= e(Seitengroesse::wertVon($anzahlJeSeite)) ?>"<?= $anzahlJeSeite === $groesse->anzahl ? ' selected' : '' ?>><?= e($anzahlJeSeite === 0 ? 'Alle' : $anzahlJeSeite) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button type="submit" class="knopf">Übernehmen</button></noscript>
            </form>
        </div>
        <?php if ($seite < $seiten): ?>
            <a class="knopf" <?= $seitenLink($seite + 1) ?>>Nächste Seite</a>
        <?php else: ?>
            <span class="knopf" aria-disabled="true">Nächste Seite</span>
        <?php endif; ?>
    </nav>
<?php endif; ?>
