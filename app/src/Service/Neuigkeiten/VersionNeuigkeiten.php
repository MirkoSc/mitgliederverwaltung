<?php

declare(strict_types=1);

namespace App\Service\Neuigkeiten;

/**
 * What one version brought (app/data/neuigkeiten.php, issue #145): its
 * date and the points, plain text.
 *
 * Kept to PHP 8.3 syntax: tools/neuigkeiten.php loads it on the runner of
 * the release workflow (docs/spec/04-installation-und-update.md section 1).
 */
final readonly class VersionNeuigkeiten
{
    /**
     * @param string $datum JJJJ-MM-TT
     * @param list<array{titel: string, text: string}> $punkte
     */
    public function __construct(
        public string $version,
        public string $datum,
        public array $punkte,
    ) {
    }

    /** "Version 0.9.0 · 14.12.2026" - the heading on the page and in the dialog. */
    public function ueberschrift(): string
    {
        $datum = \DateTimeImmutable::createFromFormat('!Y-m-d', $this->datum);

        return 'Version ' . $this->version . ($datum === false ? '' : ' · ' . $datum->format('d.m.Y'));
    }

    /** A stable id for aria-labelledby, e.g. "neuigkeiten-0-9-0". */
    public function anker(string $praefix): string
    {
        return $praefix . '-' . preg_replace('/[^0-9a-z]+/', '-', strtolower($this->version));
    }
}
