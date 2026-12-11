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

namespace App\Calendar;

use App\Model\CalculationDto;

/**
 * Trait to manage an array of CalculationDto.
 */
trait CalendarCalculationsTrait
{
    /** @var CalculationDto[] */
    private array $calculations = [];

    public function addItem(CalculationDto $calculation): self
    {
        $this->calculations[$calculation->id] = $calculation;

        return $this;
    }

    public function count(): int
    {
        return \count($this->calculations);
    }

    /**
     * @return CalculationDto[]
     */
    public function getCalculations(): array
    {
        return $this->calculations;
    }

    public function isEmpty(): bool
    {
        return [] === $this->calculations;
    }
}
