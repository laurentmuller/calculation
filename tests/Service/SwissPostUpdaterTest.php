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

namespace App\Tests\Service;

use App\Model\ImportAddress;
use App\Parameter\ApplicationParameters;
use App\Parameter\DatesParameter;
use App\Service\SwissPostService;
use App\Service\SwissPostUpdater;
use App\Utils\FileUtils;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Translation\IdentityTranslator;

final class SwissPostUpdaterTest extends TestCase
{
    private string $databaseName;

    private Stub&ApplicationParameters $parameters;
    private SwissPostUpdater $service;

    #[\Override]
    protected function setUp(): void
    {
        $source = __DIR__ . '/../files/sqlite/swiss_test_empty.sqlite';
        $this->databaseName = __DIR__ . '/../files/csv/swiss_test_model.sqlite';
        FileUtils::copy($source, $this->databaseName);

        $this->parameters = self::createStub(ApplicationParameters::class);
        $service = new SwissPostService($this->databaseName);

        $this->service = new SwissPostUpdater($this->parameters, $service);
        $this->service
            ->setTranslator(new IdentityTranslator())
            ->setLogger(self::createStub(LoggerInterface::class));
    }

    #[\Override]
    protected function tearDown(): void
    {
        if (\is_file($this->databaseName)) {
            \unlink($this->databaseName);
        }
        parent::tearDown();
    }

    public function testImport2FilesInZip(): void
    {
        $sourceFile = __DIR__ . '/../files/zip/two_files.zip';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportEmptyZip(): void
    {
        $sourceFile = __DIR__ . '/../files/zip/empty.zip';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportFileContentEmpty(): void
    {
        $sourceFile = __DIR__ . '/../files/zip/small_post_address_empty.zip';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportFileEmpty(): void
    {
        $sourceFile = __DIR__ . '/../files/txt/empty.txt';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportFileNoExist(): void
    {
        $importAddress = $this->createImport('fake_file');
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportInvalidFile(): void
    {
        $sourceFile = self::createStub(UploadedFile::class);
        $sourceFile->method('isValid')
            ->willReturn(false);
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportNoFile(): void
    {
        $sourceFile = '';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportNotArchive(): void
    {
        $sourceFile = __FILE__;
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportSameAsDatabase(): void
    {
        $sourceFile = $this->databaseName;
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportStateNoFound(): void
    {
        $this->databaseName = __DIR__ . '/../files/sqlite/not_exist.sqlite';
        $this->parameters = self::createStub(ApplicationParameters::class);
        $service = new SwissPostService($this->databaseName);
        $logger = self::createStub(LoggerInterface::class);
        $translator = new IdentityTranslator();

        $this->service = new SwissPostUpdater($this->parameters, $service);
        $this->service->setTranslator($translator)
            ->setLogger($logger);

        $sourceFile = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportSuccess(): void
    {
        $date = new DatePoint('2024-01-17');
        $dateParameter = self::createStub(DatesParameter::class);
        $dateParameter->method('getLastImport')
            ->willReturn($date);
        $this->parameters->method('getDates')
            ->willReturn($dateParameter);

        $sourceFile = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertTrue($actual->isValid());

        $entries = $actual->getValidEntries();
        self::assertSame(29, $entries['state']);
        self::assertSame(1, $entries['city']);
        self::assertSame(2, $entries['street']);

        $entries = $actual->getInvalidEntries();
        self::assertSame(0, $entries['state']);
        self::assertSame(0, $entries['city']);
        self::assertSame(0, $entries['street']);
    }

    public function testImportSuccessOverwrite(): void
    {
        $sourceFile = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport($sourceFile, true);
        $actual = $this->service->import($importAddress);
        self::assertTrue($actual->isValid());

        $entries = $actual->getValidEntries();
        self::assertSame(29, $entries['state']);
        self::assertSame(1, $entries['city']);
        self::assertSame(2, $entries['street']);

        $entries = $actual->getInvalidEntries();
        self::assertSame(0, $entries['state']);
        self::assertSame(0, $entries['city']);
        self::assertSame(0, $entries['street']);
    }

    public function testImportUploadedFile(): void
    {
        $path = __DIR__ . '/../files/zip/small_post_address.zip';
        $originalName = \basename($path);
        $sourceFile = new UploadedFile(
            path: $path,
            originalName: $originalName,
            test: true
        );
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertTrue($actual->isValid());
    }

    public function testImportValidityOlder(): void
    {
        $date = new DatePoint('2024-07-17');
        $dateParameter = self::createStub(DatesParameter::class);
        $dateParameter->method('getLastImport')
            ->willReturn($date);
        $this->parameters->method('getDates')
            ->willReturn($dateParameter);

        $sourceFile = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport($sourceFile);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    private function createImport(UploadedFile|string|null $file = null, bool $overwrite = false): ImportAddress
    {
        $import = new ImportAddress();
        $import->file = $file;
        $import->overwrite = $overwrite;

        return $import;
    }
}
