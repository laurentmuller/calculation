<?php

/*
 * This file is part of the Calculation package.
 *
 * (c) bibi.nu <bibi@bibi.nu>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Tests\Model;

use App\Model\DatePointPeriod;
use App\Utils\DateUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;

final class DatePointPeriodTest extends TestCase
{
    public function testInstance(): void
    {
        $start = DateUtils::createDate('2024-01-01');
        $endOrRecurrences = DateUtils::createDate('2024-12-31');
        $interval = 'P1M';

        $period = new DatePointPeriod($start, $interval, $endOrRecurrences);
        self::assertInstanceOf(DatePoint::class, $period->start);
        self::assertInstanceOf(DatePoint::class, $period->end);
        self::assertInstanceOf(DatePoint::class, $period->getStartDate());
        self::assertInstanceOf(DatePoint::class, $period->getEndDate());

        $actual = $period->toArray();
        self::assertCount(12, $actual);
        self::assertContainsOnlyInstancesOf(DatePoint::class, $actual);
    }

    public function testMonthly(): void
    {
        $start = DateUtils::createDate('2024-01-01');
        $end = DateUtils::createDate('2024-12-31');
        $period = DatePointPeriod::monthly($start, $end, \DatePeriod::INCLUDE_END_DATE);
        $actual = $period->toArray();
        self::assertCount(12, $actual);
    }
}
