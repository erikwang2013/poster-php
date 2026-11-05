<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Tests\Adapters;

use Erikwang2013\Poster\Adapters\Hyperf\CaptchaManagerFactory;
use Erikwang2013\Poster\Adapters\Hyperf\ConfigProvider;
use Erikwang2013\Poster\Adapters\Hyperf\PosterBuilderFactory;
use Erikwang2013\Poster\Captcha\CaptchaManager;
use Erikwang2013\Poster\Poster\PosterBuilder;
use PHPUnit\Framework\TestCase;

class HyperfConfigTest extends TestCase
{
    /** ConfigProvider 必须同时注册验证码与海报依赖，并发布合并后的配置 */
    public function testRegistersBothFactoriesAndPublishesConfig(): void
    {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', sys_get_temp_dir());
        }

        $config = (new ConfigProvider())();

        $this->assertSame(CaptchaManagerFactory::class, $config['dependencies'][CaptchaManager::class]);
        $this->assertSame(PosterBuilderFactory::class, $config['dependencies'][PosterBuilder::class]);
        $this->assertSame('poster-config', $config['publish'][0]['id']);
        $this->assertFileExists($config['publish'][0]['source']);
    }
}
