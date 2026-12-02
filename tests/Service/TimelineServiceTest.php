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

use App\Entity\Calculation;
use App\Model\DateRange;
use App\Repository\CalculationRepository;
use App\Service\TimelineService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;

final class TimelineServiceTest extends TestCase
{
    public function testCurrent(): void
    {
        $repository = $this->createMockRepository();
        $service = new TimelineService($repository);
        $actual = $service->current();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(0, $actual['count']);
    }

    public function testCurrentWithDates(): void
    {
        $calculation = new Calculation();
        $repository = $this->createMockRepository($calculation);
        $service = new TimelineService($repository);
        $actual = $service->current();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(1, $actual['count']);
    }

    public function testFirst(): void
    {
        $repository = $this->createMockRepository();
        $service = new TimelineService($repository);
        $actual = $service->first();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(0, $actual['count']);
    }

    public function testLast(): void
    {
        $repository = $this->createMockRepository();
        $service = new TimelineService($repository);
        $actual = $service->last();
        self::assertArrayHasKey('count', $actual);
        self::assertSame(0, $actual['count']);
    }

    private function createMockRepository(?Calculation $calculation = null): CalculationRepository
    {
        $date = new DatePoint('today');
        $repository = self::createStub(CalculationRepository::class);

        if ($calculation instanceof Calculation) {
            $repository->method('getByInterval')
                ->willReturn([$calculation]);
            $date = $calculation->date;
        }

        $range = DateRange::instance($date, $date);
        $repository->method('getMinMaxDates')
            ->willReturn($range);

        return $repository;
    }
}
