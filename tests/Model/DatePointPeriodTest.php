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

final class DatePointPeriodTest extends TestCase
{
    public function testDatePointPeriod(): void
    {
        $start = DateUtils::createDate('2024-01-01');
        $endOrRecurrences = DateUtils::createDate('2024-12-31');
        $interval = 'P1M';

        $period = new DatePointPeriod($start, $interval, $endOrRecurrences);
        $actual = $period->toArray();
        self::assertCount(12, $actual);
    }
}
