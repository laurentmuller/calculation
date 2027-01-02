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

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$comment = <<<COMMENT
    This file is part of the Calculation package.

    (c) bibi.nu <bibi@bibi.nu>

    For the full copyright and license information, please view the LICENSE
    file that was distributed with this source code.
    COMMENT;

$rules = [
    // --------------------------------------------------------------
    //  Rule sets
    // --------------------------------------------------------------
    '@auto' => true,
    '@auto:risky' => true,
    '@Symfony' => true,
    '@Symfony:risky' => true,
    '@PHP8x4Migration' => true,
    '@PHP8x4Migration:risky' => true,
    '@DoctrineAnnotation' => true,
    '@PHPUnit11x0Migration:risky' => true,

    // --------------------------------------------------------------
    //  Rules override
    // --------------------------------------------------------------
    'strict_param' => true,
    'php_unit_strict' => true,
    'no_useless_else' => true,
    'no_unused_imports' => true,
    'no_useless_return' => true,
    'strict_comparison' => true,
    'ordered_interfaces' => true,
    'final_internal_class' => true,
    'method_chaining_indentation' => true,
    'concat_space' => ['spacing' => 'one'],
    'list_syntax' => ['syntax' => 'short'],
    'array_syntax' => ['syntax' => 'short'],
    'ordered_class_elements' => ['sort_algorithm' => 'alpha'],
    'attribute_empty_parentheses' => ['use_parentheses' => false],
    'doctrine_annotation_array_assignment' => ['operator' => '='],
    'native_function_invocation' => ['include' => ['@internal', '@all', '@compiler_optimized']],
    'php_unit_test_case_static_method_calls' => ['call_type' => 'self'],
    'new_with_parentheses' => ['anonymous_class' => false, 'named_class' => true],
    'ordered_imports' => ['imports_order' => ['const', 'class', 'function']],
    'blank_line_before_statement' => ['statements' => ['declare', 'try', 'return']],
    'header_comment' => ['header' => $comment, 'location' => 'after_open'],
    'phpdoc_to_comment' => [
        'allow_before_return_statement' => true,
        'ignored_tags' => ['phpstan-var', 'phpstan-param', 'phpstan-ignore'],
    ],
    'phpdoc_line_span' => [
        'case' => 'single',
        'const' => 'single',
        'function' => 'single',
        'other' => 'single',
        'property' => 'single',
        'trait_import' => 'single',
    ],
    'fully_qualified_strict_types' => [
        'import_symbols' => true,
    ],
    'modifier_keywords' => [
        'omit_public_visibility_set_visibility_present' => true,
    ],
    'phpdoc_multiline_throws' => [
        'format' => 'union',
    ],
];

$paths = [
    __DIR__ . '/config',
    __DIR__ . '/src',
    __DIR__ . '/tests',
];

$files = [
    __FILE__,
    __DIR__ . '/.twig-cs-fixer.php',
    __DIR__ . '/rector.php',
    __DIR__ . '/public/index.php',
];

$notName = 'reference.php';

$finder = Finder::create()
    ->in($paths)
    ->append($files)
    ->notName($notName);

$config = new Config();

return $config
    ->setCacheFile(__DIR__ . '/var/cache/php-cs-fixer/.php-cs-fixer.cache')
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setUnsupportedPhpVersionAllowed(false)
    ->setRiskyAllowed(true)
    ->setFinder($finder)
    ->setRules($rules);
