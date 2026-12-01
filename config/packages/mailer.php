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

use App\Service\ApplicationService;

return App::config([
    'mailer' => [
        'dsn' => '%env(MAILER_DSN)%',
        'envelope' => [
            'sender' => ApplicationService::OWNER_EMAIL,
        ],
    ],
]);
