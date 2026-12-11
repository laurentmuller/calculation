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

namespace App\Tests\Spreadsheet;

use App\Interfaces\DocumentHelperInterface;
use App\Model\CalculationDto;
use App\Spreadsheet\CalculationsBelowDocument;
use App\Utils\DateUtils;
use PHPUnit\Framework\TestCase;

final class CalculationsBelowDocumentTest extends TestCase
{
    public function testRender(): void
    {
        $helper = self::createStub(DocumentHelperInterface::class);
        $calculation = new CalculationDto(
            id: 1,
            date: DateUtils::createDate('2019-01-01'),
            customer: 'Customer 1',
            description: 'Description 1',
            itemsTotal: 1300.0,
            overallTotal: 1350.0,
            stateId: 1,
            stateCode: 'State 1',
            statEditable: true
        );
        $document = new CalculationsBelowDocument($helper, [$calculation]);
        $actual = $document->render();
        self::assertTrue($actual);
    }
}
