<?php

declare(strict_types=1);

namespace App\Tests\Listen;

use App\Listen\FilterArt;
use App\Listen\ListenFilter;
use PHPUnit\Framework\TestCase;

/** The filter kinds added for the list "Eigene Auswahl" (issue #146). */
final class ListenFilterZahlUndMehrfachTest extends TestCase
{
    public function testANumberIsAWholeNumberInItsRangeOrNotSet(): void
    {
        $filter = ListenFilter::zahl('alter_von', 'Alter von', 0, 130);

        self::assertSame(FilterArt::Zahl, $filter->art);
        self::assertSame('', $filter->standard);
        self::assertSame(67, $filter->lesen(['alter_von' => '67']));
        self::assertSame(0, $filter->lesen(['alter_von' => '0']));
        self::assertSame(130, $filter->lesen(['alter_von' => ' 130 ']));
        self::assertSame('', $filter->lesen(['alter_von' => '131']));
        self::assertSame('', $filter->lesen(['alter_von' => '-1']));
        self::assertSame('', $filter->lesen(['alter_von' => '6.5']));
        self::assertSame('', $filter->lesen(['alter_von' => 'abc']));
        self::assertSame('', $filter->lesen(['alter_von' => ['67']]));
        self::assertSame('', $filter->lesen([]));
    }

    public function testSeveralKeepTheirOptionOrderAndFallBackToTheDefault(): void
    {
        $filter = ListenFilter::mehrfach('spalten', 'Spalten', ['a' => 'A', 'b' => 'B', 'c' => 'C'], ['c', 'a']);

        self::assertSame(FilterArt::Mehrfach, $filter->art);
        self::assertSame('a,c', $filter->standard, 'in the order of the options');
        self::assertSame('b,c', $filter->lesen(['spalten' => ['c', 'b']]), 'from the form');
        self::assertSame('b,c', $filter->lesen(['spalten' => 'c,b']), 'from a link');
        self::assertSame('b', $filter->lesen(['spalten' => ['b', 'x', 'b', ['a']]]), 'unknown and repeated are dropped');
        self::assertSame('a,c', $filter->lesen(['spalten' => ['x']]), 'nothing valid: the default');
        self::assertSame('a,c', $filter->lesen(['spalten' => '']));
        self::assertSame('a,c', $filter->lesen([]));
        self::assertSame(['a', 'c'], ListenFilter::gewaehlt('a,c'));
        self::assertSame([], ListenFilter::gewaehlt(''));
    }

    public function testSeveralNeedAValidDefaultAndPlainKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ListenFilter::mehrfach('spalten', 'Spalten', ['a' => 'A'], ['x']);
    }

    public function testAKeyWithACommaIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ListenFilter::mehrfach('spalten', 'Spalten', ['a,b' => 'A'], ['a,b']);
    }
}
