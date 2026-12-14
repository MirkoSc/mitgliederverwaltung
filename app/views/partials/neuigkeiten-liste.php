<?php

/**
 * The versions of "Was ist neu" (issue #145): one block per version with
 * its heading and the points, newest first. Shared by the page and the
 * dialog after an update; plain text, escaped.
 *
 * @var list<\App\Service\Neuigkeiten\VersionNeuigkeiten> $versionen
 * @var int $ebene heading level of a version (2 on the page, 3 in the dialog)
 * @var string $praefix id prefix, unique on the page
 */
$h = 'h' . $ebene;
?>
<div class="neuigkeiten">
    <?php foreach ($versionen as $version): ?>
        <?php $id = $version->anker($praefix); ?>
        <section class="neuigkeiten-version" aria-labelledby="<?= e($id) ?>">
            <<?= $h ?> id="<?= e($id) ?>" class="neuigkeiten-ueberschrift"><?= e($version->ueberschrift()) ?></<?= $h ?>>
            <ul class="neuigkeiten-punkte">
                <?php foreach ($version->punkte as $punkt): ?>
                    <li>
                        <strong><?= e($punkt['titel']) ?></strong>
                        <p><?= e($punkt['text']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
