<?php

namespace Erikwang2013\Poster\Adapters\Hyperf;

use Erikwang2013\Poster\Poster\PosterBuilder;
use Erikwang2013\Poster\Drivers\DriverFactory;
use Erikwang2013\Poster\PosterConfig;

class PosterBuilderFactory
{
    public function __invoke(): PosterBuilder
    {
        // 自动发现项目 config/autoload/poster.php，找不到再回落包内默认值
        PosterConfig::load();
        return new PosterBuilder(
            DriverFactory::create(PosterConfig::get('image.driver'))
        );
    }
}
