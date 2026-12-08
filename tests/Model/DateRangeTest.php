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

use App\Model\DateRange;
use App\Tests\DateAssertTrait;
use App\Utils\DateUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class DateRangeTest extends TestCase
{
    use DateAssertTrait;

    public function testContains(): void
    {
        $range = DateRange::instance('2024-06-05', '2024-06-07');
        self::assertFalse($range->contains(new DatePoint('2024-06-04')));
        self::assertTrue($range->contains(new DatePoint('2024-06-06')));
        self::assertFalse($range->contains(new DatePoint('2024-06-08')));
    }

    public function testDiff(): void
    {
        $range = DateRange::instance('2024-06-06', '2024-06-08');
        $interval = $range->diff();
        self::assertSame(2, $interval->d);
    }

    public function testGetPeriod(): void
    {
        $range = DateRange::instance('2024-01-01', '2024-12-31');
        $period = $range->getDatePeriod(
            interval: 'P1M',
            excludeStartDate: true,
            includeEndDate: true,
        );
        $actual = $period->toArray();
        self::assertCount(11, $actual);
    }

    public function testInstanceWithDate(): void
    {
        $date = new DatePoint('2024-06-06');
        $range = DateRange::instance($date, $date);
        self::assertDateTimeEquals($date, $range->from);
        self::assertDateTimeEquals($date, $range->to);
    }

    public function testInstanceWithNull(): void
    {
        $date = DateUtils::createDate();
        $range = DateRange::instance(null, null);
        self::assertDateEquals($date, $range->from);
        self::assertDateEquals($date, $range->to);
    }

    public function testInstanceWithString(): void
    {
        $date = '2024-06-06 00:00:00';
        $range = DateRange::instance($date, $date);
        self::assertDateTimeEquals($date, $range->from);
        self::assertDateTimeEquals($date, $range->to);
    }

    public function testValidationFail(): void
    {
        $range = DateRange::instance('2024-06-06', '2024-05-06');
        $validator = $this->createValidator();
        $errors = $validator->validate($range);
        self::assertCount(1, $errors);
        self::assertSame('date_range.to_date', $errors[0]?->getMessage());
    }

    public function testValidationValid(): void
    {
        $range = DateRange::instance('2024-06-06', '2024-06-06');
        $validator = $this->createValidator();
        $errors = $validator->validate($range);
        self::assertCount(0, $errors);
    }

    public function testWithValues(): void
    {
        $date = DateUtils::createDate();
        $range = DateRange::instance('2024-06-06', '2024-05-06');
        $range->withFrom($date)
            ->withTo($date);
        self::assertDateTimeEquals($date, $range->from);
        self::assertDateTimeEquals($date, $range->to);
    }

    private function createValidator(): ValidatorInterface
    {
        return Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
    }
}
