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

namespace App\Spreadsheet;

use App\Interfaces\DocumentHelperInterface;
use App\Model\CalculationDto;
use App\Traits\CalculationDocumentMarginTrait;

/**
 * Spreadsheet document for the list of calculations.
 */
class CalculationsDocument extends AbstractDocument
{
    use CalculationDocumentMarginTrait;

    private readonly float $minMargin;

    /**
     * @param iterable<CalculationDto> $entities the calculations to render
     */
    public function __construct(DocumentHelperInterface $helper, private readonly iterable $entities)
    {
        parent::__construct($helper);
        $this->minMargin = $helper->getMinMargin();
    }

    #[\Override]
    public function render(): bool
    {
        $sheet = $this->start('calculation.list.title', true)
            ->getActiveSheet();

        $row = $this->renderHeaders($sheet);
        foreach ($this->entities as $entity) {
            $row = $this->renderEntity($sheet, $entity, $row);
        }
        $sheet->finish();

        return $row > 1;
    }

    private function renderEntity(WorksheetDocument $sheet, CalculationDto $entity, int $row): int
    {
        $itemsTotal = $entity->itemsTotal;
        $overallTotal = $entity->overallTotal;
        $margins = $entity->overallMargin;

        $sheet->setRowValues($row++, [
            $entity->id,
            $entity->date,
            $entity->stateCode,
            $entity->customer,
            $entity->description,
            $itemsTotal,
            $margins,
            $overallTotal,
        ]);

        return $row;
    }

    private function renderHeaders(WorksheetDocument $sheet): int
    {
        $marginFormat = $this->getMarginFormat($sheet, $this->minMargin);

        return $sheet->setHeaders([
            'calculation.fields.id' => HeaderFormat::id(),
            'calculation.fields.date' => HeaderFormat::date(),
            'calculation.fields.state' => HeaderFormat::instance(),
            'calculation.fields.customer' => HeaderFormat::instance(),
            'calculation.fields.description' => HeaderFormat::instance(),
            'calculationgroup.fields.amount' => HeaderFormat::amount(),
            'calculation.fields.margin' => HeaderFormat::percentCustom($marginFormat),
            'calculation.fields.total' => HeaderFormat::amount(),
        ]);
    }
}
