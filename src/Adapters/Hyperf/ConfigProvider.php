<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Adapters\Hyperf;

use Erikwang2013\Poster\Captcha\CaptchaManager;
use Erikwang2013\Poster\Poster\PosterBuilder;

class ConfigProvider
{
    public function __invoke(): array
    {
        return [
            'dependencies' => [
                CaptchaManager::class => CaptchaManagerFactory::class,
                PosterBuilder::class => PosterBuilderFactory::class,
            ],
            'publish' => [[
                'id' => 'poster-config', 'description' => 'Poster-php config',
                'source' => dirname(__DIR__, 3) . '/config/poster.php',
                'destination' => BASE_PATH . '/config/autoload/poster.php',
            ]],
        ];
    }
}
