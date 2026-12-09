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

/**
 * @extends \DatePeriod<DatePoint, ?DatePoint, ?int>
 */
final class DatePointPeriod extends \DatePeriod
{
    /**
     * @param int-mask<0, \DatePeriod::EXCLUDE_START_DATE, \DatePeriod::INCLUDE_END_DATE> $options
     */
    public function __construct(
        DatePoint $start,
        \DateInterval|string $interval,
        DatePoint|int $endOrRecurrences,
        int $options = 0,
    ) {
        if (\is_string($interval)) {
            $interval = DateUtils::createDateInterval($interval);
        }
        parent::__construct($start, $interval, $endOrRecurrences, $options);
    }

    #[\Override]
    public function getEndDate(): ?DatePoint
    {
        $date = parent::getEndDate();

        return $date instanceof \DateTimeInterface ? DateUtils::toDatePoint($date) : null;
    }

    /**
     * @return \Iterator<int, DatePoint>
     */
    #[\Override]
    public function getIterator(): \Iterator
    {
        foreach (parent::getIterator() as $date) {
            yield DateUtils::toDatePoint($date);
        }
    }

    #[\Override]
    public function getStartDate(): DatePoint
    {
        return DateUtils::toDatePoint(parent::getStartDate());
    }

    /**
     * @param int-mask<0, \DatePeriod::EXCLUDE_START_DATE, \DatePeriod::INCLUDE_END_DATE> $options
     */
    public static function monthly(
        DatePoint $start,
        DatePoint $end,
        int $options = 0,
    ): self {
        return new self($start, 'P1M', $end, $options);
    }

    /**
     * @return list<DatePoint>
     */
    public function toArray(): array
    {
        return \iterator_to_array($this, false);
    }
}
