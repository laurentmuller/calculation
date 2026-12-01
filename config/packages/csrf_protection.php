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

return App::config([
    'framework' => [
        'csrf_protection' => [
            'stateless_token_ids' => [
                'authenticate',
                'logout',
                'switch_user',
            ],
        ],
        'form' => [
            'csrf_protection' => [
                'field_name' => 'csrf_token',
                'field_attr' => [],
            ],
        ],
    ],
]);
