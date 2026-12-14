<?php

/**
 * The versions of "Was ist neu" (issue #145): one block per version with
 * its heading and the points, newest first. Shared by the page and the
 * dialog after an update; plain text, escaped.
 *
 * @var list<\App\Service\Neuigkeiten\VersionNeuigkeiten> $versionen
 * @var int $ebene heading level of a version (2 on the page, 3 in the dialog)
 * @var string $praefix id prefix, unique on the page
 *
 * Included into the layout, too: the loop variables carry a prefix so they
 * never overwrite one of the layout ($version is the application's).
 */
$neuH = 'h' . $ebene;
?>
<div class="neuigkeiten">
    <?php foreach ($versionen as $neuVersion): ?>
        <?php $neuId = $neuVersion->anker($praefix); ?>
        <section class="neuigkeiten-version" aria-labelledby="<?= e($neuId) ?>">
            <<?= $neuH ?> id="<?= e($neuId) ?>" class="neuigkeiten-ueberschrift"><?= e($neuVersion->ueberschrift()) ?></<?= $neuH ?>>
            <ul class="neuigkeiten-punkte">
                <?php foreach ($neuVersion->punkte as $neuPunkt): ?>
                    <li>
                        <strong><?= e($neuPunkt['titel']) ?></strong>
                        <p><?= e($neuPunkt['text']) ?></p>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
