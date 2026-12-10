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

readonly class CalendarValue
{
    public function __construct(public int $year, public int $value)
    {
    }

    public function greater(int $year, int $value): bool
    {
        return [$this->year, $this->value] > [$year, $value];
    }

    public function match(int $year, int $value): bool
    {
        return [$this->year, $this->value] === [$year, $value];
    }

    public function smaller(int $year, int $value): bool
    {
        return [$this->year, $this->value] < [$year, $value];
    }
}
