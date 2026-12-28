<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 *
 * ThinkPHP / Webman 适配层配置加载测试。CI 未装框架，文件末尾用最小 stub 顶替
 * think\Service、Webman\Bootstrap 与 base_path()，只保留被测服务真正用到的契约。
 */

namespace Erikwang2013\Poster\Tests\Adapters {

    use Erikwang2013\Poster\Adapters\ThinkPHP\CaptchaService;
    use Erikwang2013\Poster\Adapters\ThinkPHP\PosterService;
    use Erikwang2013\Poster\Adapters\Webman\CaptchaPlugin;
    use Erikwang2013\Poster\Adapters\Webman\PosterPlugin;
    use Erikwang2013\Poster\Captcha\CaptchaManager;
    use Erikwang2013\Poster\Poster\PosterBuilder;
    use Erikwang2013\Poster\PosterConfig;
    use Erikwang2013\Poster\Storage\StorageFactory;
    use PHPUnit\Framework\TestCase;

    class ThinkPHPWebmanTest extends TestCase
    {
        private string $appDir;

        protected function setUp(): void
        {
            $this->appDir = sys_get_temp_dir() . '/poster-adapter-' . uniqid();
            mkdir($this->appDir . '/config', 0755, true);
            PosterConfig::reset();
        }

        protected function tearDown(): void
        {
            @unlink($this->appDir . '/config/poster.php');
            @rmdir($this->appDir . '/config');
            @rmdir($this->appDir);
            unset($GLOBALS['poster_test_base_path']);
            PosterConfig::reset();
            StorageFactory::reset();
        }

        private function writeProjectConfig(): void
        {
            file_put_contents(
                $this->appDir . '/config/poster.php',
                "<?php return ['captcha' => ['ttl' => 777, 'storage' => 'file'], "
                . "'poster' => ['default_width' => 432, 'jpeg_quality' => 66], 'image' => ['driver' => 'gd']];"
            );
        }

        /** ThinkPHP 服务应从应用根目录 config/poster.php 合并项目配置，并保留未覆盖的包默认值 */
        public function testThinkPhpServicesLoadProjectConfigFromAppRoot(): void
        {
            $this->writeProjectConfig();
            $app = new ThinkAppStub($this->appDir . '/');
            (new CaptchaService($app))->register();
            (new PosterService($app))->register();

            $this->assertInstanceOf(CaptchaManager::class, $app->make('poster.captcha'));
            $this->assertSame(777, PosterConfig::get('captcha.ttl'));
            $this->assertInstanceOf(PosterBuilder::class, $app->make('poster.builder'));
            $this->assertSame(432, PosterConfig::get('poster.default_width'));
            $this->assertSame(66, PosterConfig::get('poster.jpeg_quality'));
            $this->assertSame(1334, PosterConfig::get('poster.default_height'), '未覆盖的配置应保留包默认值');
            $this->assertSame('gd', PosterConfig::get('image.driver'));
        }

        /** 项目未放 config/poster.php 时回落包默认配置 */
        public function testThinkPhpServicesFallBackToPackageDefaults(): void
        {
            $app = new ThinkAppStub($this->appDir);
            (new CaptchaService($app))->register();
            (new PosterService($app))->register();

            $this->assertInstanceOf(CaptchaManager::class, $app->make('poster.captcha'));
            $this->assertSame(300, PosterConfig::get('captcha.ttl'));
            $this->assertInstanceOf(PosterBuilder::class, $app->make('poster.builder'));
            $this->assertSame(750, PosterConfig::get('poster.default_width'));
        }

        /** Webman 两个插件 start() 都应加载并合并 base_path()/config/poster.php */
        public function testWebmanPluginsLoadProjectConfig(): void
        {
            if (!defined('POSTER_TEST_BASE_PATH_STUB')) {
                $this->markTestSkipped('已存在真实 base_path()，无法注入测试项目路径');
            }
            $this->writeProjectConfig();
            $GLOBALS['poster_test_base_path'] = $this->appDir;

            CaptchaPlugin::start(null);
            $this->assertSame(777, PosterConfig::get('captcha.ttl'));
            $this->assertSame(432, PosterConfig::get('poster.default_width'));
            $this->assertInstanceOf(CaptchaManager::class, CaptchaPlugin::captcha());

            PosterConfig::reset();
            PosterPlugin::start(null);
            $this->assertSame(777, PosterConfig::get('captcha.ttl'));
            $this->assertSame(432, PosterConfig::get('poster.default_width'));
            $this->assertInstanceOf(PosterBuilder::class, PosterPlugin::builder());
        }
    }

    /** think\App 的最小替身：只实现服务用到的 bind/getRootPath 与测试取实例的 make */
    class ThinkAppStub
    {
        public array $bindings = [];

        public function __construct(private string $root)
        {
        }

        public function bind(string $id, callable $concrete): void
        {
            $this->bindings[$id] = $concrete;
        }

        public function make(string $id)
        {
            return ($this->bindings[$id])();
        }

        public function getRootPath(): string
        {
            return $this->root;
        }
    }
}

namespace think {

    if (!class_exists(Service::class)) {
        class Service
        {
            protected $app;

            public function __construct($app = null)
            {
                $this->app = $app;
            }
        }
    }
}

namespace Webman {

    if (!interface_exists(Bootstrap::class)) {
        interface Bootstrap
        {
            public static function start($worker): void;
        }
    }
}

namespace {

    if (!function_exists('base_path')) {
        function base_path(string $path = ''): string
        {
            $base = $GLOBALS['poster_test_base_path'] ?? sys_get_temp_dir();
            return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
        }

        define('POSTER_TEST_BASE_PATH_STUB', true);
    }
}
