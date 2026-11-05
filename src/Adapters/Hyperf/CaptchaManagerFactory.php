<?php

namespace Erikwang2013\Poster\Adapters\Hyperf;

use Erikwang2013\Poster\Captcha\CaptchaManager;
use Erikwang2013\Poster\Drivers\DriverFactory;
use Erikwang2013\Poster\Storage\StorageFactory;
use Erikwang2013\Poster\PosterConfig;

class CaptchaManagerFactory
{
    public function __invoke(): CaptchaManager
    {
        // 自动发现项目 config/autoload/poster.php，找不到再回落包内默认值
        PosterConfig::load();
        return new CaptchaManager(
            DriverFactory::create(PosterConfig::get('image.driver')),
            StorageFactory::create(PosterConfig::get('captcha.storage'))
        );
    }
}
