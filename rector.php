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

use Rector\Arguments\Rector\ClassMethod\ArgumentAdderRector;
use Rector\CodingStyle\Rector\Catch_\CatchExceptionNameMatchingTypeRector;
use Rector\CodingStyle\Rector\ClassLike\NewlineBetweenClassLikeStmtsRector;
use Rector\CodingStyle\Rector\ClassMethod\MakeInheritedMethodVisibilitySameAsParentRector;
use Rector\CodingStyle\Rector\ClassMethod\NewlineBeforeNewAssignSetRector;
use Rector\Config\RectorConfig;
use Rector\Doctrine\Set\DoctrineSetList;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\NoSetupWithParentCallOverrideRector;
use Rector\PHPUnit\Set\PHPUnitSetList;
use Rector\Renaming\Rector\Name\RenameClassRector;
use Rector\Set\ValueObject\SetList;

$paths = [
    __DIR__ . '/config',
    __DIR__ . '/src',
    __DIR__ . '/tests',
    __DIR__ . '/public',
];

$skip = [
    // allow self::functions for PHP unit
    PreferPHPUnitThisCallRector::class,
    // not convert class-string to class
    StringClassNameToClassConstantRector::class => [
        __DIR__ . '/tests/Traits/CheckSubClassTraitTest.php',
    ],
    // not update method visibility
    MakeInheritedMethodVisibilitySameAsParentRector::class,
    // no space before or after statements
    NewlineBeforeNewAssignSetRector::class,
    // don't separate constants
    NewlineBetweenClassLikeStmtsRector::class,
    // don't rename exception
    CatchExceptionNameMatchingTypeRector::class,
    // allow override attribute for setUp method in tests
    NoSetupWithParentCallOverrideRector::class,
    // prevent FQCN for vote argument
    ArgumentAdderRector::class => [
        __DIR__ . '/src/Security/EntityVoter.php',
    ],
    // prevent FQCN for SQLitePlatform
    RenameClassRector::class => [
        __DIR__ . '/tests/Service/SchemaServiceTest.php',
    ],
];

$sets = [
    // global
    SetList::CODE_QUALITY,
    SetList::CODING_STYLE,
    SetList::DEAD_CODE,
    SetList::PRIVATIZATION,
    SetList::TYPE_DECLARATION,
    // Doctrine
    DoctrineSetList::DOCTRINE_CODE_QUALITY,
    DoctrineSetList::TYPED_COLLECTIONS,
    DoctrineSetList::TYPED_COLLECTIONS_DOCBLOCKS,
    // PHP-Unit
    PHPUnitSetList::PHPUNIT_CODE_QUALITY,
    PHPUnitSetList::PHPUNIT_MOCK_TO_STUB,
    PHPUnitSetList::PHPUNIT_NARROW_ASSERTS,
];

return RectorConfig::configure()
    ->withCache(__DIR__ . '/var/cache/rector')
    ->withRootFiles()
    ->reportUnusedSkips()
    ->withPhpSets(php84: true)
    ->withPaths($paths)
    ->withSkip($skip)
    ->withSets($sets)
    ->withComposerBased(
        twig: true,
        doctrine: true,
        phpunit: true,
        symfony: true,
    )->withAttributesSets(
        symfony: true,
        doctrine: true,
        phpunit: true,
    );
