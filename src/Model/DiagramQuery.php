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

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Contains parameters to get a Mermaid diagram.
 */
class DiagramQuery
{
    public const float MAX_ZOOM = 2.5;
    public const float MIN_ZOOM = 0.5;

    public function __construct(
        public ?string $name = null,
        #[Assert\Range(min: self::MIN_ZOOM, max: self::MAX_ZOOM)]
        public ?float $zoom = null,
    ) {
    }
}
