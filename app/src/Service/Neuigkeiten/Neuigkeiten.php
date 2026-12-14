<?php

declare(strict_types=1);

namespace App\Service\Neuigkeiten;

use App\Dienste;

/**
 * "Was ist neu" (docs/spec/06-oberflaeche.md section 7, issue #145): the
 * points of app/data/neuigkeiten.php, filtered by the running version.
 *
 *   - alle(): every version up to the running one, newest first - the page.
 *   - ungesehen(): the versions after the one an account has seen, up to
 *     the running one - the dialog after an update.
 *
 * A development version ("0.0.0-dev") shows every entry. An account that
 * has seen nothing recorded (NULL: created by an older release) or a
 * development version gets no dialog: it is new, like an invited account.
 *
 * Kept to PHP 8.3 syntax: tools/neuigkeiten.php loads this file on the
 * runner of the release workflow (04 section 1) for markdown().
 */
final readonly class Neuigkeiten
{
    /**
     * @param array<string, array{datum: string, punkte: list<array{titel: string, text: string}>}> $eintraege
     */
    public function __construct(
        private array $eintraege,
        private string $laufend,
    ) {
    }

    public static function aus(Dienste $dienste): self
    {
        return $dienste->dienst(self::class, static fn(Dienste $d): self => new self(
            self::lies($d->paths->dataDir() . '/neuigkeiten.php'),
            $d->version->value,
        ));
    }

    /**
     * @return array<string, array{datum: string, punkte: list<array{titel: string, text: string}>}>
     */
    public static function lies(string $datei): array
    {
        $eintraege = is_file($datei) ? require $datei : [];

        return is_array($eintraege) ? $eintraege : [];
    }

    /**
     * Every version up to the running one, newest first.
     *
     * @return list<VersionNeuigkeiten>
     */
    public function alle(): array
    {
        return $this->versionen(null);
    }

    /**
     * The versions after $gesehen up to the running one, newest first;
     * empty for an account that has seen nothing recorded or a development
     * version.
     *
     * @return list<VersionNeuigkeiten>
     */
    public function ungesehen(?string $gesehen): array
    {
        if ($gesehen === null || $gesehen === '' || self::istEntwicklung($gesehen)) {
            return [];
        }

        return $this->versionen($gesehen);
    }

    /**
     * The points of one version as Markdown, for the notes of the GitHub
     * release; empty if there is no entry for it. A leading "v" (the tag)
     * is ignored.
     *
     * @param array<string, array{datum: string, punkte: list<array{titel: string, text: string}>}> $eintraege
     */
    public static function markdown(array $eintraege, string $version): string
    {
        $version = ltrim(trim($version), 'v');
        $eintrag = $eintraege[$version] ?? null;
        if (!is_array($eintrag)) {
            return '';
        }

        $zeilen = [];
        foreach ($eintrag['punkte'] as $punkt) {
            $zeilen[] = '- **' . self::escape($punkt['titel']) . '**: ' . self::escape($punkt['text']);
        }

        return $zeilen === [] ? '' : implode("\n", $zeilen) . "\n";
    }

    /** Whether $version is shown while $laufend runs: up to it, everything for a development version. */
    public static function sichtbar(string $version, string $laufend): bool
    {
        return self::istEntwicklung($laufend) || version_compare($version, $laufend, '<=');
    }

    private static function istEntwicklung(string $version): bool
    {
        return str_ends_with($version, '-dev');
    }

    /**
     * @return list<VersionNeuigkeiten>
     */
    private function versionen(?string $nach): array
    {
        $liste = [];
        foreach ($this->eintraege as $version => $eintrag) {
            $version = (string) $version;
            if (!self::sichtbar($version, $this->laufend)) {
                continue;
            }
            if ($nach !== null && version_compare($version, $nach, '<=')) {
                continue;
            }
            $liste[] = new VersionNeuigkeiten($version, $eintrag['datum'], $eintrag['punkte']);
        }
        usort($liste, static fn(VersionNeuigkeiten $a, VersionNeuigkeiten $b): int => version_compare($b->version, $a->version));

        return $liste;
    }

    /** Plain text into Markdown: the characters that would format are escaped. */
    private static function escape(string $text): string
    {
        return (string) preg_replace('/([\\\\`*_\[\]<>#|])/', '\\\\$1', trim(preg_replace('/\s+/u', ' ', $text) ?? ''));
    }
}
