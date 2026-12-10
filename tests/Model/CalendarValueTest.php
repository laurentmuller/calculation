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

namespace App\Tests\Model;

use App\Model\CalendarValue;
use PHPUnit\Framework\TestCase;

final class CalendarValueTest extends TestCase
{
    private CalendarValue $value;

    #[\Override]
    protected function setUp(): void
    {
        $this->value = new CalendarValue(2004, 6);
    }

    public function testGreater(): void
    {
        self::assertTrue($this->value->greater(2004, 5));
        self::assertFalse($this->value->greater(2004, 6));
        self::assertFalse($this->value->greater(2004, 7));
    }

    public function testMatch(): void
    {
        self::assertFalse($this->value->match(2004, 5));
        self::assertTrue($this->value->match(2004, 6));
        self::assertFalse($this->value->match(2004, 7));
    }

    public function testSmaller(): void
    {
        self::assertFalse($this->value->smaller(2004, 5));
        self::assertFalse($this->value->smaller(2004, 6));
        self::assertTrue($this->value->smaller(2004, 7));
    }
}
