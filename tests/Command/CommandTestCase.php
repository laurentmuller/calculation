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

namespace App\Tests\Command;

use App\Utils\FileUtils;
use App\Utils\StringUtils;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;

abstract class CommandTestCase extends KernelTestCase
{
    private const array OUTPUT_REPLACE = [
        '/\n/' => '',
        '/\s+/' => ' ',
    ];

    #[\Override]
    public static function setUpBeforeClass(): void
    {
        \putenv('COLUMNS=360');
    }

    protected static function assertOutputContainsString(string $actual, string ...$expected): void
    {
        $actual = StringUtils::pregReplaceAll(self::OUTPUT_REPLACE, $actual);
        foreach ($expected as $value) {
            self::assertStringContainsString($value, $actual);
        }
    }

    protected function createTempDirectory(): string
    {
        $path = FileUtils::tempDir(__DIR__);
        self::assertIsString($path);

        return $path;
    }

    protected function execute(
        array $input = [],
        int $statusCode = Command::SUCCESS,
        ?bool $interactive = null,
        ?int $verbosity = null,
        array $interactiveInputs = []
    ): string {
        $result = static::runCommand(
            name: $this->getCommandName(),
            input: $input,
            interactiveInputs: $interactiveInputs,
            interactive: $interactive,
            verbosity: $verbosity
        );
        self::assertSame($statusCode, $result->statusCode);

        return $result->getDisplay();
    }

    protected function executeFailure(
        array $input = [],
        ?bool $interactive = null,
        ?int $verbosity = null,
        array $interactiveInputs = []
    ): string {
        return $this->execute(
            input: $input,
            statusCode: Command::FAILURE,
            interactive: $interactive,
            verbosity: $verbosity,
            interactiveInputs: $interactiveInputs
        );
    }

    protected function executeInvalid(
        array $input = [],
        ?bool $interactive = null,
        ?int $verbosity = null,
        array $interactiveInputs = []
    ): string {
        return $this->execute(
            input: $input,
            statusCode: Command::INVALID,
            interactive: $interactive,
            verbosity: $verbosity,
            interactiveInputs: $interactiveInputs
        );
    }

    abstract protected function getCommandName(): string;
}
