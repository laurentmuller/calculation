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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use App\Service\LogParserService;
use Psr\Log\LogLevel;

return App::config([
    'when@prod' => [
        'monolog' => [
            'channels' => ['deprecation'],
            'handlers' => [
                'main' => [
                    'type' => 'fingers_crossed',
                    'action_level' => LogLevel::ERROR,
                    'handler' => 'nested',
                    'buffer_size' => 50,
                    'excluded_http_codes' => [404, 405],
                ],
                'nested' => [
                    'type' => 'stream',
                    'path' => '%kernel.logs_dir%/%kernel.environment%.log',
                    'level' => LogLevel::INFO,
                    'formatter' => LogParserService::FORMATTER_NAME,
                    'channels' => ['!deprecation'],
                ],
                'console' => [
                    'type' => 'console',
                    'process_psr_3_messages' => false,
                    'channels' => ['!event', '!doctrine', '!console', '!deprecation'],
                ],
                'deprecation' => [
                    'type' => 'stream',
                    'path' => '%kernel.logs_dir%/%kernel.environment%.deprecations.log',
                    'formatter' => LogParserService::FORMATTER_NAME,
                    'channels' => ['deprecation'],
                ],
            ],
        ],
    ],
    'when@dev' => [
        'monolog' => [
            'channels' => ['deprecation'],
            'handlers' => [
                'request_filter' => [
                    'type' => 'fingers_crossed',
                    'action_level' => LogLevel::DEBUG,
                    'handler' => 'nested',
                    'channels' => ['request'],
                    'excluded_http_codes' => [
                        [404 => ['^\/.well-known\/']],
                    ],
                ],
                'main' => [
                    'type' => 'stream',
                    'path' => '%kernel.logs_dir%/%kernel.environment%.log',
                    'level' => LogLevel::DEBUG,
                    'formatter' => LogParserService::FORMATTER_NAME,
                    'channels' => ['!event', '!deprecation', '!request'],
                ],
                'nested' => [
                    'type' => 'stream',
                    'path' => '%kernel.logs_dir%/%kernel.environment%.log',
                    'level' => LogLevel::DEBUG,
                    'formatter' => LogParserService::FORMATTER_NAME,
                ],
                'console' => [
                    'type' => 'console',
                    'process_psr_3_messages' => false,
                    'channels' => ['!event', '!doctrine', '!console', '!deprecation', '!request'],
                ],
                'deprecation' => [
                    'type' => 'stream',
                    'path' => '%kernel.logs_dir%/%kernel.environment%.deprecations.log',
                    'formatter' => LogParserService::FORMATTER_NAME,
                    'channels' => ['deprecation'],
                ],
            ],
        ],
    ],
    'when@test' => [
        'monolog' => [
            'handlers' => [
                'main' => [
                    'type' => 'stream',
                    'path' => '%kernel.logs_dir%/%kernel.environment%.log',
                    'formatter' => LogParserService::FORMATTER_NAME,
                    'channels' => ['app'],
                ],
            ],
        ],
    ],
]);
