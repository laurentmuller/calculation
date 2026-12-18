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

use App\Utils\FormatUtils;

return App::config([
    'framework' => [
        'secret' => '%env(APP_SECRET)%',
        'http_method_override' => true,
        'default_locale' => FormatUtils::DEFAULT_LOCALE,
        'enabled_locales' => [FormatUtils::DEFAULT_LOCALE],
        'session' => [
            'name' => 'CALCULATION_SESSION_ID',
            'cookie_path' => '%env(COOKIE_PATH)%',
            'enabled' => true,
        ],
    ],
    'when@dev' => [
        'framework' => [
            'profiler' => [
                'only_exceptions' => false,
                'excluded_paths' => ['^/\.well-known/'],
            ],
        ],
    ],
    'when@test' => [
        'framework' => [
            'test' => true,
            'validation' => ['not_compromised_password' => false],
        ],
    ],
]);
