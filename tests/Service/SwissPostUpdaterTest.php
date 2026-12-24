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
        $file = __DIR__ . '/../files/zip/two_files.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportEmptyZip(): void
    {
        $file = __DIR__ . '/../files/zip/empty.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportFileContentEmpty(): void
    {
        $file = __DIR__ . '/../files/zip/small_post_address_empty.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportFileEmpty(): void
    {
        $file = __DIR__ . '/../files/txt/empty.txt';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportFileNotExist(): void
    {
        $file = self::createStub(UploadedFile::class);
        $file->method('isValid')
            ->willReturn(true);
        $file->method('getPathname')
            ->willReturn('fake');
        $importAddress = $this->createImport(file: $file);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportFileNull(): void
    {
        $importAddress = $this->createImport(file: null);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportInvalidDate(): void
    {
        $file = __DIR__ . '/../files/zip/small_post_address_invalid_date.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportInvalidFile(): void
    {
        $file = self::createStub(UploadedFile::class);
        $file->method('isValid')
            ->willReturn(false);
        $importAddress = $this->createImport(file: $file);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportNoFile(): void
    {
        $file = '';
        $importAddress = $this->createImport(file: $file);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportNotArchive(): void
    {
        $file = __FILE__;
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    public function testImportSameAsDatabase(): void
    {
        $file = $this->databaseName;
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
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

        $file = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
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

        $file = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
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
        $file = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport(file: $file, overwrite: true, error: \UPLOAD_ERR_OK);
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
        $file = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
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

        $file = __DIR__ . '/../files/zip/small_post_address.zip';
        $importAddress = $this->createImport(file: $file, error: \UPLOAD_ERR_OK);
        $actual = $this->service->import($importAddress);
        self::assertFalse($actual->isValid());
    }

    private function createImport(
        UploadedFile|string|null $file,
        bool $overwrite = false,
        int $error = \UPLOAD_ERR_NO_FILE
    ): ImportAddress {
        if (\is_string($file)) {
            $file = new UploadedFile(
                path: $file,
                originalName: \basename($file),
                error: $error,
                test: true
            );
        }

        $import = new ImportAddress();
        $import->file = $file;
        $import->overwrite = $overwrite;

        return $import;
    }
}
