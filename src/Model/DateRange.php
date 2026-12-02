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
use Symfony\Component\Validator\Constraints as Assert;

class DateRange
{
    public function __construct(
        #[Assert\NotNull]
        public DatePoint $from,
        #[Assert\NotNull]
        #[Assert\GreaterThanOrEqual(propertyPath: 'from', message: 'date_range.to_date')]
        public DatePoint $to
    ) {
    }

    public function contains(DatePoint $date): bool
    {
        return $date >= $this->from && $date <= $this->to;
    }

    public function diff(bool $absolute = false): \DateInterval
    {
        return $this->from->diff($this->to, $absolute);
    }

    public static function instance(DatePoint|string|null $from, DatePoint|string|null $to): self
    {
        if (null === $from) {
            $from = DateUtils::createDate();
        } elseif (\is_string($from)) {
            $from = DateUtils::createDate($from);
        }
        if (null === $to) {
            $to = $from;
        } elseif (\is_string($to)) {
            $to = DateUtils::createDate($to);
        }

        return new self($from, $to);
    }

    public function withFrom(DatePoint $from): self
    {
        $this->from = $from;

        return $this;
    }

    public function withTo(DatePoint $to): self
    {
        $this->to = $to;

        return $this;
    }
}
