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

namespace App\Model;

use App\Utils\DateUtils;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Validator\Constraints as Assert;

class ChartMonthQuery
{
    public const array ALLOWED_MONTHS = [6, 9, 12, 18, 24];

    public function __construct(
        #[Assert\Choice(choices: self::ALLOWED_MONTHS, message: 'month_query.months')]
        public ?int $months = null,
        #[Assert\Positive(message: 'month_query.year')]
        public ?int $year = null,
        #[Context([DateTimeNormalizer::FORMAT_KEY => DateUtils::FORM_DATE_FORMAT])]
        public ?DatePoint $from = null,
        #[Context([DateTimeNormalizer::FORMAT_KEY => DateUtils::FORM_DATE_FORMAT])]
        #[Assert\GreaterThanOrEqual(propertyPath: 'from', message: 'month_range.to_date')]
        public ?DatePoint $to = null,
    ) {
    }

    public function createRangeFromDates(): MonthRange
    {
        if (!$this->isDates()) {
            throw new \LogicException('Date from and to must be set.');
        }

        return MonthRange::instance($this->from, $this->to);
    }

    public function createRangeFromMonths(DatePoint $endDate): MonthRange
    {
        if (!$this->isMonths()) {
            throw new \LogicException('Months must be set.');
        }
        $from = DateUtils::getStartOfMonth($endDate);
        $to = DateUtils::getEndOfMonth($endDate);
        if ($this->months > 1) {
            $interval = \sprintf('P%dM', $this->months - 1);
            $from = DateUtils::sub($from, $interval);
        }

        return MonthRange::instance($from, $to);
    }

    public function createRangeFromYear(): MonthRange
    {
        if (!$this->isYear()) {
            throw new \LogicException('Year must be set.');
        }
        $year = DateUtils::completYear($this->year);
        $from = DateUtils::getStartOfMonth(DateUtils::createDate($year . '-01-01'));
        $to = DateUtils::getEndOfMonth(DateUtils::createDate($year . '-12-31'));

        return MonthRange::instance($from, $to);
    }

    /**
     * @phpstan-assert-if-true DatePoint $this->from
     * @phpstan-assert-if-true DatePoint $this->to
     */
    public function isDates(): bool
    {
        return $this->from instanceof DatePoint && $this->to instanceof DatePoint;
    }

    /**
     * @phpstan-assert-if-true int $this->months
     */
    public function isMonths(): bool
    {
        return null !== $this->months;
    }

    /**
     * @phpstan-assert-if-true int $this->months
     */
    public function isYear(): bool
    {
        return null !== $this->year;
    }
}
