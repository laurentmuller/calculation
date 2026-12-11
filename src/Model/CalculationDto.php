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

use App\Traits\MathTrait;
use Symfony\Component\Clock\DatePoint;

final class CalculationDto
{
    use MathTrait;

    public float $overallMargin {
        get => $this->getSafeMargin($this->overallTotal, $this->itemsTotal);
    }

    public function __construct(
        public readonly int $id,
        public readonly DatePoint $date,
        public readonly string $customer,
        public readonly string $description,
        public readonly float $itemsTotal,
        public readonly float $overallTotal,
        public readonly int $stateId,
        public readonly string $stateCode,
        public readonly bool $statEditable,
    ) {
    }
}
