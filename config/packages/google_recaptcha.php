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

use ReCaptcha\ReCaptcha;
use ReCaptcha\RequestMethod\Post;

return App::config([
    'services' => [
        'recaptcha_request_method' => ['class' => Post::class],
        ReCaptcha::class => [
            '$secret' => '%google_recaptcha_secret_key%',
            '$requestMethod' => '@recaptcha_request_method',
        ],
    ],
]);
