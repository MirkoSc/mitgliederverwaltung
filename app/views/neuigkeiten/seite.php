<?php

/**
 * "Was ist neu" from the user menu (issue #145, docs/spec/06-oberflaeche.md
 * section 7): every version up to the running one, newest first.
 *
 * @var list<\App\Service\Neuigkeiten\VersionNeuigkeiten> $versionen
 */
?>
<div class="seitenkopf">
    <h1>Was ist neu</h1>
    <p>Hier steht, was in jeder Version der Mitgliederverwaltung dazugekommen ist. Die neueste steht oben.</p>
</div>

<?php if ($versionen === []): ?>
    <div class="leer">
        <p>Es gibt noch keine Neuigkeiten.</p>
    </div>
<?php else: ?>
    <?php
    $ebene = 2;
    $praefix = 'version';
    require __DIR__ . '/../partials/neuigkeiten-liste.php';
    ?>
<?php endif; ?>
