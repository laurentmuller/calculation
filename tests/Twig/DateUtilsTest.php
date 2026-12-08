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

namespace App\Tests\Twig;

use App\Utils\DateUtils;
use Twig\Extension\AttributeExtension;
use Twig\Test\IntegrationTestCase;

final class DateUtilsTest extends IntegrationTestCase
{
    #[\Override]
    protected function getExtensions(): array
    {
        return \array_merge(parent::getExtensions(), [
            new AttributeExtension(DateUtils::class),
        ]);
    }

    #[\Override]
    protected static function getFixturesDirectory(): string
    {
        return __DIR__ . '/Fixtures/DateUtils';
    }
}
