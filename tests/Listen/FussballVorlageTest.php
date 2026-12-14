<?php

declare(strict_types=1);

namespace App\Tests\Listen;

use App\Listen\FussballVorlage;
use PHPUnit\Framework\TestCase;

/** The football rule of the templates (issue #147): season and years of birth. */
final class FussballVorlageTest extends TestCase
{
    public function testTheSeasonChangesOnTheFirstOfJuly(): void
    {
        self::assertSame('2026/27', FussballVorlage::saison(new \DateTimeImmutable('2027-06-30')));
        self::assertSame('2027/28', FussballVorlage::saison(new \DateTimeImmutable('2027-07-01')));
        self::assertSame('2026/27', FussballVorlage::saison(new \DateTimeImmutable('2026-07-01')));
        self::assertSame('2026/27', FussballVorlage::saison(new \DateTimeImmutable('2026-12-31')));
        self::assertSame('2099/00', FussballVorlage::saison(new \DateTimeImmutable('2099-08-01')), 'two digits of the second year');
    }

    public function testAllEightTemplatesGiveTheYearsOfTheExampleFor2026To27(): void
    {
        $tag = new \DateTimeImmutable('2027-03-15');

        $erwartet = [
            'G-Jugend' => [2020, null],
            'F-Jugend' => [2018, 2019],
            'E-Jugend' => [2016, 2017],
            'D-Jugend' => [2014, 2015],
            'C-Jugend' => [2012, 2013],
            'B-Jugend' => [2010, 2011],
            'A-Jugend' => [2008, 2009],
            'Herren' => [null, 2007],
        ];
        $ist = [];
        foreach (FussballVorlage::cases() as $vorlage) {
            $ist[$vorlage->bezeichnung()] = $vorlage->jahrgaenge($tag);
        }

        self::assertSame($erwartet, $ist, 'G without a lower bound, Herren without an upper one');
    }

    public function testTheYearsMoveWithTheSeason(): void
    {
        self::assertSame([2016, 2017], FussballVorlage::E->jahrgaenge(new \DateTimeImmutable('2027-06-30')));
        self::assertSame([2017, 2018], FussballVorlage::E->jahrgaenge(new \DateTimeImmutable('2027-07-01')));
        self::assertSame([null, 2008], FussballVorlage::Herren->jahrgaenge(new \DateTimeImmutable('2027-07-01')));
    }
}
