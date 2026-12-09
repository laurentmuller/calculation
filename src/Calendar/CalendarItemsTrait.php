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

use App\Model\CalendarItem;

/**
 * Trait to manage an array of CalendarItem.
 */
trait CalendarItemsTrait
{
    /** @var CalendarItem[] */
    private array $items = [];

    public function addItem(CalendarItem $item): self
    {
        $this->items[$item->id] = $item;

        return $this;
    }

    public function count(): int
    {
        return \count($this->items);
    }

    /**
     * @return CalendarItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function isEmpty(): bool
    {
        return [] === $this->items;
    }
}
