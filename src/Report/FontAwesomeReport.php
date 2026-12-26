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

namespace App\Report;

use App\Enums\FontAwesomePath;
use App\Interfaces\DocumentHelperInterface;
use App\Model\FontAwesomeIcon;
use App\Pdf\PdfColumn;
use App\Pdf\PdfFontAwesomeCell;
use App\Pdf\PdfStyle;
use App\Pdf\PdfTable;
use App\Pdf\Traits\PdfMemoryImageTrait;
use App\Service\FontAwesomeImageService;
use fpdf\Enums\PdfMove;
use fpdf\PdfException;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Finder\SplFileInfo;

class FontAwesomeReport extends AbstractReport
{
    use PdfMemoryImageTrait;

    private const int COLUMNS = 3;
    private const string IMAGE_URL = 'https://fontawesome.com/icons/classic/%s/%s';

    public function __construct(DocumentHelperInterface $helper, private readonly FontAwesomeImageService $service)
    {
        parent::__construct($helper);
        $this->properties->setTitle('Font Awesome Icons');
    }

    #[\Override]
    public function render(): bool
    {
        $this->addPage();
        foreach (FontAwesomePath::cases() as $path) {
            $this->renderTitle($path);
            $this->renderImages($path);
        }

        return true;
    }

    /**
     * @return \LimitIterator<string, SplFileInfo, \Iterator<non-empty-string, SplFileInfo>>
     */
    private function createIterator(string $path): \LimitIterator
    {
        $finder = Finder::create()
            ->name('???*' . FontAwesomeImageService::SVG_EXTENSION)
            ->in($path)
            ->files();

        return new \LimitIterator(iterator: $finder->getIterator(), limit: 45);
    }

    private function createTable(): PdfTable
    {
        $table = PdfTable::instance($this);
        $width = $this->getPrintableWidth() / (float) self::COLUMNS;
        for ($i = 0; $i < self::COLUMNS; ++$i) {
            $table->addColumn(PdfColumn::left(width: $width));
        }

        return $table;
    }

    private function getImageUrl(FontAwesomePath $path, string $name): string
    {
        return \sprintf(self::IMAGE_URL, $path->value, $name);
    }

    private function renderImage(PdfTable $table, int $index, FontAwesomeIcon $icon, string $url): void
    {
        $image = $this->service->getImage($icon) ?? throw PdfException::format('Unable to get image: "%s".', $icon->getKey());
        if (0 === $index % self::COLUMNS) {
            $table->startRow();
        }
        $cell = new PdfFontAwesomeCell(
            image: $image,
            text: ': ' . $icon->icon,
            link: $url,
        );
        $table->addCell($cell);
        if (0 === ++$index % self::COLUMNS) {
            $table->endRow();
        }
    }

    private function renderImages(FontAwesomePath $path): void
    {
        $index = 0;
        $directory = $path->getPath();
        $table = $this->createTable();
        $iterator = $this->createIterator($directory);
        foreach ($iterator as $file) {
            $name = $file->getFilenameWithoutExtension();
            $url = $this->getImageUrl($path, $name);
            $icon = new FontAwesomeIcon($path, $name);
            $this->renderImage($table, $index, $icon, $url);
            ++$index;
        }
        if ($table->isRowStarted()) {
            $table->completeRow();
        }
        $this->lineBreak(self::LINE_HEIGHT);
    }

    private function renderTitle(FontAwesomePath $path): void
    {
        $text = \ucfirst($path->value);
        $this->useCellMargin(function () use ($text): void {
            $this->styledCell(
                style: PdfStyle::getBoldCellStyle(),
                text: $text,
                move: PdfMove::NEW_LINE
            );
        });
    }
}
