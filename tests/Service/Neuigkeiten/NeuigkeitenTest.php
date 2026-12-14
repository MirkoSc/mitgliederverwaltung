<?php

declare(strict_types=1);

namespace App\Tests\Service\Neuigkeiten;

use App\Service\Neuigkeiten\Neuigkeiten;
use App\Service\Neuigkeiten\VersionNeuigkeiten;
use PHPUnit\Framework\TestCase;

/**
 * "Was ist neu" (issue #145): which versions the page and the dialog show,
 * the release notes of tools/neuigkeiten.php, and app/data/neuigkeiten.php
 * itself.
 */
final class NeuigkeitenTest extends TestCase
{
    /** Deliberately not in order: the service sorts. */
    private const array EINTRAEGE = [
        '0.8.0' => ['datum' => '2026-11-19', 'punkte' => [['titel' => 'Acht', 'text' => 'Achter Text.']]],
        '0.10.0' => ['datum' => '2027-01-10', 'punkte' => [['titel' => 'Zehn', 'text' => 'Zehnter Text.']]],
        '0.9.0' => ['datum' => '2026-12-14', 'punkte' => [
            ['titel' => 'Neun *fett*', 'text' => 'Mit [Klammer] und <b>Tag</b>.'],
            ['titel' => 'Noch was', 'text' => 'Zweiter Punkt.'],
        ]],
        '0.1.0' => ['datum' => '2026-10-29', 'punkte' => [['titel' => 'Eins', 'text' => 'Erster Text.']]],
    ];

    /**
     * @param list<VersionNeuigkeiten> $liste
     * @return list<string>
     */
    private static function versionen(array $liste): array
    {
        return array_map(static fn(VersionNeuigkeiten $v): string => $v->version, $liste);
    }

    public function testThePageShowsEveryVersionUpToTheRunningOneNewestFirst(): void
    {
        self::assertSame(['0.9.0', '0.8.0', '0.1.0'], self::versionen(new Neuigkeiten(self::EINTRAEGE, '0.9.0')->alle()));
        self::assertSame(['0.9.0', '0.8.0', '0.1.0'], self::versionen(new Neuigkeiten(self::EINTRAEGE, '0.9.3')->alle()));
        self::assertSame(['0.8.0', '0.1.0'], self::versionen(new Neuigkeiten(self::EINTRAEGE, '0.8.4')->alle()));
    }

    public function testADevelopmentVersionShowsEverything(): void
    {
        self::assertSame(['0.10.0', '0.9.0', '0.8.0', '0.1.0'], self::versionen(new Neuigkeiten(self::EINTRAEGE, '0.0.0-dev')->alle()));
    }

    public function testTheDialogShowsOnlyVersionsAfterTheSeenOneUpToTheRunningOne(): void
    {
        $neuigkeiten = new Neuigkeiten(self::EINTRAEGE, '0.9.0');

        self::assertSame(['0.9.0'], self::versionen($neuigkeiten->ungesehen('0.8.0')));
        self::assertSame(['0.9.0', '0.8.0'], self::versionen($neuigkeiten->ungesehen('0.7.0')));
        self::assertSame([], self::versionen($neuigkeiten->ungesehen('0.9.0')));
        // An update in steps: 0.10.0 is not running yet.
        self::assertSame(['0.10.0', '0.9.0'], self::versionen(new Neuigkeiten(self::EINTRAEGE, '0.10.0')->ungesehen('0.8.2')));
        self::assertSame(['0.10.0', '0.9.0', '0.8.0', '0.1.0'], self::versionen(new Neuigkeiten(self::EINTRAEGE, '0.0.0-dev')->ungesehen('0.0.1')));
    }

    public function testNothingRecordedOrADevelopmentVersionSeenMeansNoDialog(): void
    {
        $neuigkeiten = new Neuigkeiten(self::EINTRAEGE, '0.0.0-dev');

        self::assertSame([], $neuigkeiten->ungesehen(null));
        self::assertSame([], $neuigkeiten->ungesehen(''));
        self::assertSame([], $neuigkeiten->ungesehen('0.0.0-dev'));
    }

    public function testTheHeadingNamesVersionAndDate(): void
    {
        $version = new Neuigkeiten(self::EINTRAEGE, '0.9.0')->alle()[0];

        self::assertSame('Version 0.9.0 · 14.12.2026', $version->ueberschrift());
        self::assertSame('neu-0-9-0', $version->anker('neu'));
    }

    public function testMarkdownForTheReleaseNotes(): void
    {
        $erwartet = "- **Neun \\*fett\\***: Mit \\[Klammer\\] und \\<b\\>Tag\\</b\\>.\n"
            . "- **Noch was**: Zweiter Punkt.\n";

        self::assertSame($erwartet, Neuigkeiten::markdown(self::EINTRAEGE, 'v0.9.0'));
        self::assertSame($erwartet, Neuigkeiten::markdown(self::EINTRAEGE, '0.9.0'));
        self::assertSame('', Neuigkeiten::markdown(self::EINTRAEGE, 'v0.9.1'));
        self::assertSame('', Neuigkeiten::markdown([], 'v1.0.0'));
    }

    public function testTheToolPrintsTheNotesOfAVersionAndNothingForAnUnknownOne(): void
    {
        require_once dirname(__DIR__, 3) . '/tools/neuigkeiten.php';
        $datei = sys_get_temp_dir() . '/mv-neuigkeiten-' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents($datei, '<?php return ' . var_export(self::EINTRAEGE, true) . ';');

        try {
            ob_start();
            $status = \neuigkeiten_main(['neuigkeiten.php', 'v0.8.0'], $datei);
            self::assertSame("- **Acht**: Achter Text.\n", ob_get_clean());
            self::assertSame(0, $status);

            ob_start();
            $status = \neuigkeiten_main(['neuigkeiten.php', 'v2.0.0'], $datei);
            self::assertSame('', ob_get_clean());
            self::assertSame(0, $status);
        } finally {
            unlink($datei);
        }
    }

    public function testTheToolReadsTheRealFileByDefault(): void
    {
        require_once dirname(__DIR__, 3) . '/tools/neuigkeiten.php';

        ob_start();
        \neuigkeiten_main(['neuigkeiten.php', 'v0.9.0']);
        $ausgabe = (string) ob_get_clean();

        self::assertStringStartsWith('- **Was ist neu**: ', $ausgabe);
    }

    /**
     * app/data/neuigkeiten.php: every version with a date and at least one
     * point, versions descending (and their dates not ascending), titles
     * and texts plain text.
     */
    public function testTheDataFileIsValid(): void
    {
        $eintraege = require dirname(__DIR__, 3) . '/app/data/neuigkeiten.php';
        self::assertIsArray($eintraege);
        self::assertNotEmpty($eintraege);

        $vorige = null;
        $voriges = null;
        foreach ($eintraege as $version => $eintrag) {
            $version = (string) $version;
            self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $version);
            if ($vorige !== null) {
                self::assertTrue(version_compare($version, $vorige, '<'), "$version must come after $vorige");
            }
            self::assertSame(['datum', 'punkte'], array_keys($eintrag), $version);

            $datum = \DateTimeImmutable::createFromFormat('!Y-m-d', $eintrag['datum']);
            self::assertNotFalse($datum, "$version: date JJJJ-MM-TT");
            self::assertSame($eintrag['datum'], $datum->format('Y-m-d'), $version);
            if ($voriges !== null) {
                self::assertLessThanOrEqual($voriges, $datum, "$version: date after the newer version");
            }

            self::assertIsList($eintrag['punkte']);
            self::assertNotEmpty($eintrag['punkte'], "$version has no points");
            foreach ($eintrag['punkte'] as $punkt) {
                self::assertSame(['titel', 'text'], array_keys($punkt), $version);
                foreach ($punkt as $wert) {
                    self::assertIsString($wert);
                    self::assertNotSame('', trim($wert), $version);
                    self::assertSame(strip_tags($wert), $wert, "$version: plain text only");
                    self::assertDoesNotMatchRegularExpression('/[*_`#\[\]]/', $wert, "$version: no Markdown");
                }
            }
            $vorige = $version;
            $voriges = $datum;
        }
    }
}
