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

namespace App\Faker;

use Faker\Provider\fr_CH\Company;
use Faker\UniqueGenerator;

/**
 * Faker provider to generate company names.
 *
 * @property UniqueGenerator $unique
 */
class CustomCompany extends Company
{
    protected static $formats = [
        '{{lastName}} {{companySuffix}}',
        '{{lastName}} {{firstName}} {{companySuffix}}',
    ];
}
