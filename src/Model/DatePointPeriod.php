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
 * @implements \IteratorAggregate<int, DatePoint>
 */
final readonly class DatePointPeriod implements \IteratorAggregate
{
    /** @var \DatePeriod<\DateTimeInterface, ?\DateTimeInterface, ?int> */
    private \DatePeriod $period;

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
        $this->period = new \DatePeriod($start, $interval, $endOrRecurrences, $options);
    }

    /**
     * @return \Generator<int, DatePoint>
     */
    #[\Override]
    public function getIterator(): \Generator
    {
        foreach ($this->period as $date) {
            yield DatePoint::createFromInterface($date);
        }
    }

    /**
     * @return list<DatePoint>
     */
    public function toArray(): array
    {
        return \iterator_to_array($this, false);
    }
}
