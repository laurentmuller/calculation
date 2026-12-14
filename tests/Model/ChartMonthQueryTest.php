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

use App\Model\ChartMonthQuery;
use App\Tests\DateAssertTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class ChartMonthQueryTest extends TestCase
{
    use DateAssertTrait;

    public function testCreateRangeFromDatesValid(): void
    {
        $from = new DatePoint('2024-01-01');
        $to = new DatePoint('2024-02-01');
        $query = new ChartMonthQuery(from: $from, to: $to);
        $monthRange = $query->createRangeFromDates();
        self::assertDateTimeEquals('2024-01-01 00:00:00', $monthRange->from);
        self::assertDateTimeEquals('2024-02-29 23:59:59', $monthRange->to);
    }

    public function testCreateRangeFromDatesWithoutDates(): void
    {
        $query = new ChartMonthQuery();
        self::expectException(\LogicException::class);
        self::expectExceptionMessageIsOrContains('Date from and to must be set.');
        $query->createRangeFromDates();
    }

    public function testCreateRangeFromMonthsValid(): void
    {
        $endDate = new DatePoint('2024-02-01');
        $query = new ChartMonthQuery(months: 2);
        $monthRange = $query->createRangeFromMonths($endDate);
        self::assertDateTimeEquals('2024-01-01 00:00:00', $monthRange->from);
        self::assertDateTimeEquals('2024-02-29 23:59:59', $monthRange->to);
    }

    public function testCreateRangeFromMonthsWithoutMonths(): void
    {
        $endDate = new DatePoint('2024-02-01');
        $query = new ChartMonthQuery();
        self::expectException(\LogicException::class);
        self::expectExceptionMessageIsOrContains('Months must be set.');
        $query->createRangeFromMonths($endDate);
    }

    public function testCreateRangeFromYearValid(): void
    {
        $query = new ChartMonthQuery(year: 2025);
        $monthRange = $query->createRangeFromYear();
        self::assertDateTimeEquals('2025-01-01 00:00:00', $monthRange->from);
        self::assertDateTimeEquals('2025-12-31 23:59:59', $monthRange->to);
    }

    public function testCreateRangeFromYearWithoutYear(): void
    {
        $query = new ChartMonthQuery();
        self::expectException(\LogicException::class);
        self::expectExceptionMessageIsOrContains('Year must be set.');
        $query->createRangeFromYear();
    }

    public function testDatesInvalid(): void
    {
        $query = new ChartMonthQuery(from: new DatePoint('2024-12-31'), to: new DatePoint('2024-01-01'));
        $validator = $this->createValidator();
        $errors = $validator->validate($query);
        self::assertCount(1, $errors);
        self::assertSame('month_range.to_date', $errors[0]?->getMessage());
    }

    public function testDatesValid(): void
    {
        $query = new ChartMonthQuery(from: new DatePoint('2024-01-01'), to: new DatePoint('2024-02-01'));
        self::assertFalse($query->isMonths());
        self::assertTrue($query->isDates());
        self::assertFalse($query->isYear());

        $validator = $this->createValidator();
        $errors = $validator->validate($query);
        self::assertCount(0, $errors);
    }

    public function testMonthsInvalid(): void
    {
        $query = new ChartMonthQuery(months: 0);
        $validator = $this->createValidator();
        $errors = $validator->validate($query);
        self::assertCount(1, $errors);
        self::assertSame('month_query.months', $errors[0]?->getMessage());
    }

    public function testMonthsValid(): void
    {
        $query = new ChartMonthQuery(months: 6);
        self::assertTrue($query->isMonths());
        self::assertFalse($query->isDates());
        self::assertFalse($query->isYear());

        $validator = $this->createValidator();
        $errors = $validator->validate($query);
        self::assertCount(0, $errors);
    }

    public function testYearInvalid(): void
    {
        $query = new ChartMonthQuery(year: 0);
        $validator = $this->createValidator();
        $errors = $validator->validate($query);
        self::assertCount(1, $errors);
        self::assertSame('month_query.year', $errors[0]?->getMessage());
    }

    public function testYearValid(): void
    {
        $query = new ChartMonthQuery(year: 2024);
        self::assertFalse($query->isMonths());
        self::assertFalse($query->isDates());
        self::assertTrue($query->isYear());

        $validator = $this->createValidator();
        $errors = $validator->validate($query);
        self::assertCount(0, $errors);
    }

    private function createValidator(): ValidatorInterface
    {
        return Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }
}
