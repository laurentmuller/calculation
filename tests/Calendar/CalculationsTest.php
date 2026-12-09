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

namespace App\Tests\Calendar;

use App\Calendar\CalculationsDay;
use App\Calendar\CalculationsMonth;
use App\Calendar\CalculationsWeek;
use App\Calendar\Calendar;
use App\Model\CalendarItem;
use Symfony\Component\Clock\DatePoint;

final class CalculationsTest extends CalendarTestCase
{
    private Calendar $calendar;

    #[\Override]
    protected function setUp(): void
    {
        $this->calendar = $this->createCalendar();
    }

    public function testCalculationDay(): void
    {
        $actual = $this->createCalculationsDay();
        self::assertTrue($actual->isEmpty());
        self::assertSame([], $actual->getItems());

        $item = $this->createCalendarItem();
        $actual->addItem($item);
        self::assertFalse($actual->isEmpty());
        self::assertCount(1, $actual);
        self::assertSame([$item], $actual->getItems());
    }

    public function testCalculationMonth(): void
    {
        $actual = $this->createCalculationsMonth();
        self::assertTrue($actual->isEmpty());
        self::assertSame([], $actual->getItems());

        $item = $this->createCalendarItem();
        $actual->addItem($item);
        self::assertFalse($actual->isEmpty());
        self::assertCount(1, $actual);
        self::assertSame([$item], $actual->getItems());
    }

    public function testCalculationsWeek(): void
    {
        $actual = $this->createCalculationsWeek();
        self::assertTrue($actual->isEmpty());
        self::assertSame([], $actual->getItems());

        $item = $this->createCalendarItem();
        $actual->addItem($item);
        self::assertFalse($actual->isEmpty());
        self::assertCount(1, $actual);
        self::assertSame([$item], $actual->getItems());
    }

    private function createCalculationsDay(): CalculationsDay
    {
        $date = new DatePoint('2024-01-01');

        return new CalculationsDay($this->calendar, $date);
    }

    private function createCalculationsMonth(): CalculationsMonth
    {
        return new CalculationsMonth($this->calendar, 1);
    }

    private function createCalculationsWeek(): CalculationsWeek
    {
        return new CalculationsWeek($this->calendar, 1);
    }

    private function createCalendarItem(): CalendarItem
    {
        return new CalendarItem(
            id: 0,
            date: new DatePoint('2024-01-01'),
            customer: 'Customer',
            description: 'Description',
            itemsTotal: 100.0,
            overallTotal: 120.0,
            stateId: 1,
            stateCode: 'Code'
        );
    }
}
