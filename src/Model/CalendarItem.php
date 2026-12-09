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

class CalendarItem
{
    use MathTrait;

    public float $overallMargin {
        get => $this->getSafeMargin($this->overallTotal, $this->itemsTotal);
    }

    public function __construct(
        public int $id,
        public DatePoint $date,
        public string $customer,
        public string $description,
        public float $itemsTotal,
        public float $overallTotal,
        public int $stateId,
        public string $stateCode
    ) {
    }
}
