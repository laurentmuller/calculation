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

use Symfony\Component\Clock\DatePoint;

final readonly class CalculationExport
{
    public function __construct(
        public int $id,
        public DatePoint $date,
        public string $customer,
        public string $description,
        public float $itemsTotal,
        public float $overallTotal,
        public string $code,
        public bool $editable,
    ) {
    }
}
