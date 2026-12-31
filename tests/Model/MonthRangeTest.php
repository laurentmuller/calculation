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

use App\Model\MonthRange;
use App\Tests\DateAssertTrait;
use App\Utils\DateUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class MonthRangeTest extends TestCase
{
    use ClockSensitiveTrait;
    use DateAssertTrait;

    public function testConstructor(): void
    {
        self::mockTime(new \DateTimeImmutable('2022-03-02'));

        $from = DateUtils::getStartOfMonth();
        $to = DateUtils::getEndOfMonth();
        $monthRange = new MonthRange();
        self::assertDateTimeEquals($from, $monthRange->from);
        self::assertDateTimeEquals($to, $monthRange->to);
    }

    public function testDatesWithSingleDate(): void
    {
        $date = new DatePoint('2024-06-06');
        $monthRange = MonthRange::instance($date, $date);
        self::assertDateTimeEquals('2024-06-01 00:00:00', $monthRange->from);
        self::assertDateTimeEquals('2024-06-30 23:59:59', $monthRange->to);
    }

    public function testDatesWithTwoDates(): void
    {
        $monthRange = MonthRange::instance(new DatePoint('2024-06-06'), new DatePoint('2024-07-06'));
        self::assertDateTimeEquals('2024-06-01 00:00:00', $monthRange->from);
        self::assertDateTimeEquals('2024-07-31 23:59:59', $monthRange->to);
    }

    public function testInstance(): void
    {
        $monthRange = MonthRange::instance(
            new DatePoint('2024-01-10'),
            new DatePoint('2024-01-11')
        );
        self::assertDateTimeEquals('2024-01-01 00:00:00', $monthRange->from);
        self::assertDateTimeEquals('2024-01-31 23:59:59', $monthRange->to);
    }

    public function testMonthsWithSingleDate(): void
    {
        $date = new DatePoint('2024-06-06');
        $monthRange = MonthRange::instance($date, $date);
        $actual = $monthRange->months();
        self::assertSame(1, $actual);
    }

    public function testMonthsWithTwoDates(): void
    {
        $monthRange = MonthRange::instance(new DatePoint('2024-06-06'), new DatePoint('2024-07-06'));
        $actual = $monthRange->months();
        self::assertSame(2, $actual);
    }

    public function testMonthsWithTwoYears(): void
    {
        $monthRange = MonthRange::instance(new DatePoint('2024-01-01'), new DatePoint('2025-12-31'));
        $actual = $monthRange->months();
        self::assertSame(24, $actual);
    }

    public function testValidationFail(): void
    {
        $monthRange = MonthRange::instance(new DatePoint('2024-06-06'), new DatePoint('2024-05-06'));
        $validator = $this->createValidator();
        $errors = $validator->validate($monthRange);
        self::assertCount(1, $errors);
        self::assertSame('month_range.to_date', $errors[0]?->getMessage());
    }

    public function testValidationValid(): void
    {
        $date = new DatePoint('2024-06-06');
        $monthRange = MonthRange::instance($date, $date);
        $validator = $this->createValidator();
        $errors = $validator->validate($monthRange);
        self::assertCount(0, $errors);
    }

    public function testWithFromAndTo(): void
    {
        $date = new DatePoint('2024-06-06');
        $monthRange = new MonthRange()
            ->withFrom($date)
            ->withTo($date);
        self::assertDateTimeEquals('2024-06-01 00:00:00', $monthRange->from);
        self::assertDateTimeEquals('2024-06-30 23:59:59', $monthRange->to);
    }

    private function createValidator(): ValidatorInterface
    {
        return Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }
}
