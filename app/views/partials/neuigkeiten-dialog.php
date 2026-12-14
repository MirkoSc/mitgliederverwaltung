<?php

/**
 * The news after an update (issue #145, docs/spec/06-oberflaeche.md
 * section 7): on the next full page, once per account, the versions it has
 * not seen yet.
 *
 * Rendered as an open, non-modal <dialog>: without a script it is a box at
 * the top of the page, and "Verstanden" posts the form. With a script
 * (public/js/neuigkeiten.js) it becomes modal; "Schließen" and Escape close
 * it and send the same POST. "Schließen" is a submit button of the same
 * form, so it works without a script too.
 *
 * @var list<\App\Service\Neuigkeiten\VersionNeuigkeiten> $neuigkeiten
 * @var string|null $csrfToken
 * @var string $pfad the page the dialog is on - where the form returns to
 */

use App\App\NeuigkeitenController;

$versionen = $neuigkeiten;
$ebene = 3;
$praefix = 'neu';
?>
<dialog class="neuigkeiten-dialog" open aria-labelledby="neuigkeiten-titel" data-neuigkeiten>
    <div class="neuigkeiten-dialog-kopf">
        <h2 id="neuigkeiten-titel" tabindex="-1">Was ist neu</h2>
        <button type="submit" form="neuigkeiten-formular" class="knopf knopf-still" data-neuigkeiten-schliessen>Schließen</button>
    </div>
    <div class="neuigkeiten-dialog-inhalt">
        <p>Die Mitgliederverwaltung hat ein Update bekommen. Das ist neu:</p>
        <?php require __DIR__ . '/neuigkeiten-liste.php'; ?>
    </div>
    <form id="neuigkeiten-formular" class="neuigkeiten-dialog-fuss" method="post" action="<?= e(NeuigkeitenController::GESEHEN) ?>">
        <input type="hidden" name="_csrf" value="<?= e((string) $csrfToken) ?>">
        <input type="hidden" name="zurueck" value="<?= e($pfad) ?>">
        <button type="submit" class="knopf knopf-haupt">Verstanden</button>
    </form>
</dialog>
