<?php

/**
 * The notes of a GitHub release (docs/spec/04-installation-und-update.md
 * section 1, issue #145). Not part of a release: the release workflow runs
 * it on the runner's PHP, without Composer.
 *
 *   php tools/neuigkeiten.php <version>
 *       Prints the points of app/data/neuigkeiten.php for this version as
 *       Markdown ("v0.9.0" and "0.9.0" both work). Prints nothing for a
 *       version without an entry - the release then has empty notes and
 *       does not fail.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/app/src/Service/Neuigkeiten/VersionNeuigkeiten.php';
require_once dirname(__DIR__) . '/app/src/Service/Neuigkeiten/Neuigkeiten.php';

use App\Service\Neuigkeiten\Neuigkeiten;

/**
 * @param list<string> $argv
 */
function neuigkeiten_main(array $argv, ?string $datei = null): int
{
    $version = $argv[1] ?? '';
    if ($version === '') {
        fwrite(STDERR, "Aufruf: php tools/neuigkeiten.php <version>\n");

        return 2;
    }

    echo Neuigkeiten::markdown(Neuigkeiten::lies($datei ?? dirname(__DIR__) . '/app/data/neuigkeiten.php'), $version);

    return 0;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(neuigkeiten_main($argv));
}
