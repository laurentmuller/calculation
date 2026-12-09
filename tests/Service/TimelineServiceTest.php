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

namespace App\Tests\Service;

use App\Model\CalendarItem;
use App\Model\DateRange;
use App\Repository\CalculationRepository;
use App\Service\TimelineService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;

final class TimelineServiceTest extends TestCase
{
    public function testCurrent(): void
    {
        $repository = $this->createRepository();
        $service = new TimelineService($repository);
        $actual = $service->current();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(0, $actual['count']);
    }

    public function testCurrentWithDates(): void
    {
        $item = $this->createCalendarItem();
        $repository = $this->createRepository($item);
        $service = new TimelineService($repository);
        $actual = $service->current();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(1, $actual['count']);
    }

    public function testFirst(): void
    {
        $repository = $this->createRepository();
        $service = new TimelineService($repository);
        $actual = $service->first();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(0, $actual['count']);
    }

    public function testLast(): void
    {
        $repository = $this->createRepository();
        $service = new TimelineService($repository);
        $actual = $service->last();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(0, $actual['count']);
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

    private function createRepository(?CalendarItem $item = null): CalculationRepository
    {
        $date = new DatePoint('2025-01-01');
        $repository = self::createStub(CalculationRepository::class);

        if ($item instanceof CalendarItem) {
            $repository->method('getByInterval')
                ->willReturn([$item]);
            $date = $item->date;
        }

        $range = DateRange::instance($date, $date);
        $repository->method('getMinMaxDates')
            ->willReturn($range);

        return $repository;
    }
}
