# poster-php

<p align="center">
  <img src="assets/pet.svg" width="200" alt="poster-php mascot Posty" />
</p>

PHP image captcha & poster generation toolkit — framework-agnostic core with Laravel / ThinkPHP / Webman / Hyperf / Yii2 / Yii3 adapters.

[中文文档](README.md) | [Architecture Diagrams](docs/architecture.md) | [All languages](docs/i18n/README.md)

[中文](README.md) | English | [日本語](docs/i18n/ja/README.md) | [한국어](docs/i18n/ko/README.md) | [Русский](docs/i18n/ru/README.md) | [Deutsch](docs/i18n/de/README.md) | [Français](docs/i18n/fr/README.md) | [Español](docs/i18n/es/README.md) | [Português](docs/i18n/pt/README.md) | [हिन्दी](docs/i18n/hi/README.md) | [العربية](docs/i18n/ar/README.md) | [বাংলা](docs/i18n/bn/README.md) | [Bahasa Indonesia](docs/i18n/id/README.md)

## Overview

poster-php is a PHP image toolkit that does two things, and does them well:

| Capability | Description |
|------------|-------------|
| **Captcha** | Click / rotate / slider human verification plus a random mode — images and answers generated in pure PHP, no third-party service |
| **Poster generation** | Fluent Builder API with 14 element types covering text, images, QR codes, tables, charts and calendars |
| **Framework-agnostic** | Core requires only PHP 8.0–8.6 + GD; use it as a plain Composer package |
| **Batteries included** | 3 global helper functions + 6 framework adapters (Laravel / ThinkPHP / Webman / Hyperf / Yii2 / Yii3) |
| **Swappable** | Image drivers (GD / ImageMagick) and storage backends (File / Session / Redis) are interface implementations |

> Project mascot **Posty** — a poster body carrying a QR card and a slider puzzle, matching the two sides of the package: rendering and verification. It ships with the package ([`assets/pet.svg`](assets/pet.svg) / `assets/pet.png`): draw it with `->addPet()`, or set it as the placeholder for missing images.

## Project Structure

```
poster-php/
├── src/                        # core: 69 PHP files / ~6799 lines
│   ├── Captcha/                # captcha module: interface + abstract base + 3 impls + factory + manager
│   ├── Poster/                 # poster module
│   │   ├── PosterBuilder.php   # fluent builder, 14 addXxx() methods
│   │   ├── PosterTemplate.php  # JSON template → {{variable}} substitution
│   │   └── Elements/           # 14 element renderers + ElementInterface + abstract base
│   ├── Drivers/                # image drivers: ImageDriverInterface / GdDriver / ImagickDriver
│   ├── Storage/                # captcha storage: File / Session / Redis
│   ├── Qrcode/                 # pure PHP QR code generator (Model 2, v1-40, no extension needed)
│   ├── Adapters/               # framework adapters: Laravel / ThinkPHP / Webman / Hyperf / Yii2 / Yii3
│   ├── PosterConfig.php        # config loading (defaults + framework config merge)
│   └── Installer.php           # copies config file on composer install
├── config/
│   └── poster.php              # default config (captcha / image driver)
├── assets/
│   ├── backgrounds/            # 6 bundled captcha backgrounds (400×250 PNG)
│   ├── pet.svg                 # project mascot Posty (vector source)
│   └── pet.png                 # rasterized from pet.svg: used by addPet() and the placeholder
├── helpers.php                 # global functions: captcha_create / captcha_verify / poster_create
├── native.php                  # native PHP entry: require it, no Composer needed
├── tests/                      # PHPUnit tests, 57 files mirroring the src/ layout
├── examples/                   # runnable example scripts
├── docs/                       # architecture docs, design & lifecycle diagrams (SVG)
└── composer.json               # PSR-4: Erikwang2013\Poster\ → src/
```

## Architecture & Design

### System Architecture

Layered dependencies: each layer only calls the interfaces below it, so swapping a driver or storage backend requires no changes to business code.

![poster-php system architecture](docs/i18n/en/architecture.svg)

### Functional Design

Feature breakdown of both modules: the four captcha interactions with their security properties, and the 14 poster elements with the template system.

![poster-php functional design](docs/i18n/en/feature-design.svg)

### Lifecycle

Full chain of one captcha verification (create → generate → store → deliver → verify → pass / fail / expire) and one poster generation (init → background → elements → template → render → output).

![poster-php lifecycle](docs/i18n/en/lifecycle.svg)

## Features

### Captcha (3 types + random)

| Type | Description |
|------|-------------|
| Click `click` | User clicks target characters on image in order |
| Rotate `rotate` | User drags slider to rotate image back to correct orientation |
| Slider `slider` | User drags puzzle piece into the gap |
| Random `random` | Randomly picks one of the three captcha types |

### Poster Generation

Fluent Builder API, 14 element types:

| Element | Method | Description |
|---------|--------|-------------|
| Text | `addText()` | Auto line-wrap, alignment, multi-line |
| Image | `addImage()` | Resize, crop modes, border-radius, shadow |
| Avatar | `addAvatar()` | Circle crop, border |
| QR Code | `addQrcode()` | Pure PHP generation, center logo, label |
| Shape | `addShape()` | Rectangle/circle/rounded-rect, fill/stroke |
| Line | `addLine()` | Color, width |
| Watermark | `addWatermark()` | Tiled text, configurable angle & spacing |
| Table | `addTable()` | Header row, zebra stripes, column widths |
| Chart | `addChart()` | Bar / line / pie charts |
| Calendar | `addCalendar()` | Monthly calendar, date highlights, labels |
| Artistic Text | `addArtisticText()` | Stroke / shadow / gradient / neon effects |
| Emoji | `addEmoji()` | Color emoji rendering |
| Icon | `addIcon()` | FontAwesome icon rendering |
| Emoticon | `addEmoticon()` | Kaomoji / custom emoticons |

## Installation

```bash
composer require erikwang2013/poster-php
```

Requirements: PHP 8.0–8.6 (composer >= 8.0), GD extension. All 593 PHPUnit tests pass on PHP 8.5.6 and 8.6.1.

Optional extensions:
- `ext-imagick`: ImageMagick driver (better performance)
- `ext-redis`: Redis captcha storage (distributed deployments)

### Without Composer (native PHP)

Drop the whole `poster-php/` directory into your project and require `native.php`: it registers a PSR-4 autoloader and loads the global helpers, so no Composer and no framework are needed.

```php
require '/path/to/poster-php/native.php';   // autoloader + global helpers

$result  = captcha_create('click');
$builder = poster_create(750, 1334);
```

`native.php` is safe to include more than once and coexists with Composer or any other autoloader (prefer `vendor/autoload.php` when both are present).

## Usage

### Captcha

#### Click Captcha

```php
$result = captcha_create('click', [
    'difficulty' => 'medium',    // 'easy'(2 targets) | 'medium'(3) | 'hard'(4)
    'background' => null,        // custom background path, null=procedural gradient (random style)
]);
// Returns: ['key' => '...', 'image' => 'data:image/png;base64,...',
//           'extra' => ['texts' => [['order' => 1, 'text' => '树'], ...]]]   // targets' coords stay server-side

$pass = captcha_verify($result['key'], 'click', [[120, 80], [200, 150], [310, 95]]);
// tolerance: ±18px

// Full API via CaptchaManager
use Erikwang2013\Poster\Captcha\CaptchaManager;
use Erikwang2013\Poster\Drivers\DriverFactory;
use Erikwang2013\Poster\Storage\FileStorage;

$manager = new CaptchaManager(DriverFactory::create(), new FileStorage());
$captcha = $manager->create('click')
    ->setDifficulty('hard')        // easy=2 targets | medium=3 | hard=4
    ->setTargetType('text')        // 'text' characters | 'icon' icons
    ->setWords(['cat', 'dog', 'bird', 'fish']) // custom word pool (optional)
    ->setBackground('/path/to/bg.jpg');
$result = $captcha->generate();

$pass = $manager->verify($result['key'], ['type' => 'click', 'data' => [[120,80],[200,150],[310,95],[180,60]]]);
```

#### Rotate Captcha

```php
$result = captcha_create('rotate');
$pass = captcha_verify($result['key'], 'rotate', 185); // ±5° tolerance

// Custom size & angle range
$captcha = $manager->create('rotate')
    ->setSize(200)                 // circle diameter 60-400 (default 200)
    ->setAngleRange(45, 315)
    ->generate();
```

#### Slider Captcha

```php
$result = captcha_create('slider');
// $result['extra'] = ['puzzle' => '...', 'puzzle_w' => 50, 'puzzle_h' => 50]

$pass = captcha_verify($result['key'], 'slider', 173); // ±4px tolerance
```

Puzzle shape (`shape`) supports two values, `square` by default:

| `shape` | Effect |
|---------|--------|
| `square` (default) | Rectangular gap, identical to previous versions |
| `jigsaw` | Tab/notch piece: each of the four sides randomly bulges out or dips in (16 combinations); the gap and the piece share one outline |

![Jigsaw slider example](docs/jigsaw-slider.png)

```php
// Three ways to configure: captcha.slider_shape in config/poster.php, captcha_create('slider', ['shape' => ...]), or setShape('jigsaw')
$result = captcha_create('slider', ['shape' => 'jigsaw']);
// The piece PNG is the padded bounding box (50x50 body -> 70x70; overhang radius = short side / 5, 8px on hard), transparent outside the outline;
// the server-stored answer x/y is the PNG top-left corner: place the whole PNG at (x, y) to line up with the gap;
// extra.puzzle_w/h stay the body size; the ±4px tolerance and trajectory checks are identical to square.
```

#### Random Captcha

Randomly picks one of click / rotate / slider to increase cracking difficulty.

```php
// Generate random captcha type
$result = captcha_create('random');
// $result['type'] = 'click' | 'rotate' | 'slider'

// Frontend reads $result['type'] to render the matching component
switch ($result['type']) {
    case 'click':  /* render click targets */  break;
    case 'rotate': /* render rotation slider */ break;
    case 'slider': /* render puzzle piece */    break;
}

// Verify with the actual type from the result
$pass = captcha_verify($result['key'], $result['type'], $userData);

// Or via CaptchaManager
$captcha = $manager->create('random')->generate();
$pass = $manager->verify($captcha['key'], ['type' => $captcha['type'], 'data' => $userData]);
```

#### Security

| Feature | Description |
|---------|-------------|
| One-time use | Key deleted after successful verification or max attempts |
| Brute-force protection | Max 3 attempts per key (configurable) |
| TTL | 300 seconds default (configurable) |
| Randomization | Background colors, noise, target positions — and each click target gets its own hue and rotation |
| Rate limiting | Cross-key sliding window (30 verifications per 60s by default) — closes the "grab a fresh key per guess" brute force |
| Trajectory | Optional (off by default): validates point count / duration / linearity so a script POSTing the answer is rejected |
| Minimum canvas | Too-small backgrounds raise an error instead of degrading (click needs >= 120x120, slider must fit a 4x2 puzzle grid) |
| Visual Polish | Procedural gradient backgrounds with 3 styles (minimal/vibrant/natural), configurable default image directory |

#### Interaction Trajectory (optional)

Off by default (avoids false positives on touch screens and assistive devices). When enabled, `slider` / `rotate` require the frontend to submit the drag trail:

```php
// config/poster.php
'captcha' => [
    'trajectory' => [
        'enabled'      => true,
        'min_points'   => 4,
        'min_duration' => 300,    // ms
        'max_duration' => 5000,   // ms
        'max_linearity' => 0.99,  // a scripted drag is a straight line
    ],
],

// Legacy call still works (plain number)
captcha_verify($key, 'slider', 173);
// With trajectory verification enabled, submit the trail
captcha_verify($key, 'slider', ['x' => 173, 'trail' => [[12, 3, 0], [40, 9, 22]], 'duration' => 1200]);
```

#### Background Image Configuration

Captcha backgrounds support three-tier priority:

1. **Single image** — via `setBackground('/path/to/bg.jpg')`
2. **Image directory** — set `captcha.background_dir`, defaults to `assets/backgrounds/` (6 built-in gradient backgrounds)
3. **Procedural generation** — set `background_dir` to `null`, three random styles

```php
// Option 1: specify a single background image
$captcha = $manager->create('click')->setBackground('/path/to/bg.jpg');

// Option 2: replace with your own backgrounds (config/poster.php)
'captcha' => [
    // Put your own images in this directory, randomly selected
    'background_dir' => '/path/to/my-backgrounds',
    // Set to null for procedural gradient backgrounds
    // 'background_dir' => null,
],

// Option 3: do nothing, built-in defaults used automatically (assets/backgrounds/)
```

**Built-in backgrounds**: `assets/backgrounds/` contains 6 pre-generated 400×250 PNG gradients: blue-purple, sunset, fresh-green, dark-elegant, pink-pastel, ocean-blue.

Three procedural styles:

| Style | Description |
|------|-------------|
| `minimal` | Soft gradient + large low-opacity circles + geometric lines + sparse dots |
| `vibrant` | Bright gradient + varied colorful circles + medium-density noise |
| `natural` | Warm gradient + irregular blocks simulating paper texture + dense micro-dots |

### Poster

#### Basic Usage

```php
// Via helper
$builder = poster_create(750, 1334);
// Or directly
$builder = new PosterBuilder(DriverFactory::create());
$builder->width(750)->height(1334);

// Background
$builder->background('#FFFFFF');                            // solid color
$builder->background('/path/to/bg.jpg');                    // image (auto-resized)
$builder->backgroundGradient('#FF6B6B', '#FF8E53', 'vertical'); // gradient

// Output
$builder->save('/output/poster.jpg', 90);  // format inferred from the extension: jpg/jpeg/png/webp/gif
                                           // omit quality → JPEG uses poster.jpeg_quality, PNG uses poster.png_compression
$dataUrl = $builder->output('png', 90);    // base64 data URL
```

#### All Elements Quick Reference

```php
// Text — auto-wrap, alignment
$builder->addText('Hello', ['x'=>80,'y'=>120,'size'=>48,'color'=>'#333','align'=>'center','maxWidth'=>600]);

// Image — resize, rounded corners, shadow
$builder->addImage('product.jpg', ['x'=>75,'y'=>280,'width'=>600,'height'=>600,'radius'=>12,'shadow'=>['color'=>'#00000033','offsetX'=>4,'offsetY'=>4,'blur'=>10]]);

// Avatar — circular crop, border
$builder->addAvatar('avatar.jpg', ['x'=>80,'y'=>60,'size'=>120,'border'=>'#FF6B6B']);

// QR Code — pure PHP, optional center logo + label
$builder->addQrcode('https://example.com', ['x'=>275,'y'=>1050,'size'=>200,'level'=>'H','logo'=>'icon.png','label'=>'Scan me']);

// Shape — rectangle / circle, filled / stroked, rounded corners
$builder->addShape('rect', ['x'=>0,'y'=>0,'width'=>750,'height'=>60,'color'=>'#FF6B6B','filled'=>true,'radius'=>8]);
$builder->addShape('circle', ['x'=>100,'y'=>100,'width'=>80,'height'=>80,'color'=>'#4ECDC4']);

// Line
$builder->addLine(['x1'=>75,'y1'=>800,'x2'=>675,'y2'=>800,'color'=>'#EEE','width'=>1]);

// Watermark — tiled, angled
$builder->addWatermark('CONFIDENTIAL', ['size'=>24,'color'=>'#00000020','angle'=>30,'spacing'=>200]);

// Table — header, zebra stripes
$builder->addTable(['x'=>50,'y'=>800,'width'=>650,'columns'=>[150,350,150],'header'=>['No.','Item','Price'],'rows'=>[['1','Product A','¥99'],['2','Product B','¥199']],'headerBg'=>'#333','rowBg'=>['#FFF','#F5F5F5']]);

// Chart — bar / line / pie
$builder->addChart('bar', [['label'=>'A','value'=>30],['label'=>'B','value'=>60]], ['x'=>50,'y'=>100,'width'=>650,'height'=>400,'colors'=>['#FF6B6B','#4ECDC4']]);
$builder->addChart('line', [['label'=>'Mon','value'=>10],['label'=>'Tue','value'=>35]], ['x'=>50,'y'=>100,'width'=>650,'height'=>400,'colors'=>['#FF6B6B']]);
$builder->addChart('pie', [['label'=>'A','value'=>45],['label'=>'B','value'=>25]], ['x'=>75,'y'=>100,'width'=>600,'height'=>600,'colors'=>['#FF6B6B','#4ECDC4','#45B7D1']]);

// Calendar — month view with highlights
$builder->addCalendar(['x'=>50,'y'=>200,'year'=>2026,'month'=>5,'cellSize'=>60,'highlights'=>['2026-05-16'=>['bg'=>'#FFEAA7','text'=>'Today']]]);

// Artistic Text — stroke / shadow / gradient / neon
$builder->addArtisticText('SALE', 'stroke', ['x'=>80,'y'=>120,'size'=>72,'color'=>'#FF6B6B','strokeColor'=>'#000','strokeWidth'=>3]);
$builder->addArtisticText('NEW', 'shadow', ['x'=>80,'y'=>120,'size'=>48,'color'=>'#333','shadowColor'=>'#00000033']);
$builder->addArtisticText('VIP', 'gradient', ['x'=>80,'y'=>120,'size'=>60,'color'=>'#FF6B6B','color2'=>'#FF8E53']);
$builder->addArtisticText('HOT', 'neon', ['x'=>80,'y'=>120,'size'=>56,'color'=>'#FF1493']);

// Emoji — auto-detects system emoji font
$builder->addEmoji('😀', ['x'=>100,'y'=>100,'size'=>64]);
$builder->addEmoji('🎉', ['x'=>180,'y'=>100,'size'=>64]);
// or by codepoint: 'codepoint'=>'U+1F600'
// Note: rendering depends on the font. `NotoColorEmoji.ttf` (common on Linux) is a CBDT
// bitmap color font that GD's FreeType backend cannot load (`imagettftext()` fails), so the
// emoji is simply not drawn — use an emoji font FreeType can load instead.

// Icon — requires FontAwesome TTF font file
$builder->addIcon('heart', ['x'=>20,'y'=>40,'size'=>32,'color'=>'#E74C3C','font'=>'/path/to/fa-solid-900.ttf']);
// Built-in icon names: heart, star, user, clock, home, cog, check, times, search, etc.

// Emoticon — kaomoji expressions
$builder->addEmoticon('happy', ['x'=>20,'y'=>40,'size'=>24]);  // (｡•̀ᴗ-)✧
$builder->addEmoticon('cry', ['x'=>20,'y'=>80,'size'=>24]);    // (╥﹏╥)
// Expressions: happy, love, cry, angry, surprised, cool, sleepy, wave, think, shrug, tableflip, lenny
```

#### Project Mascot `addPet()`

The bundled mascot Posty (`assets/pet.png`, rasterized from `assets/pet.svg`) can be drawn straight onto a poster — shorthand for `addImage(PosterBuilder::petPath(), $options)`:

```php
$builder->addPet([
    'x'      => 555,
    'y'      => 140,
    'width'  => 150,
    'height' => 130,   // scaled to the given box; keep the 600:520 ratio
    'radius' => 0,     // accepts every addImage() option
]);

// Or grab the path yourself (e.g. as a QR code center logo)
$logo = PosterBuilder::petPath();
```

**Placeholder for missing images**: `addImage()` / `addAvatar()` skip a non-existent file by default. Point `poster.placeholder` at the mascot and Posty is drawn wherever an image is missing, so broken paths are obvious at a glance:

```php
// config/poster.php
'poster' => [
    'placeholder' => dirname(__DIR__) . '/assets/pet.png',
],
```

### Template System

```php
$template = PosterTemplate::fromConfig([
    'width'  => 750, 'height' => 1334,
    'elements' => [
        ['type' => 'text',   'text' => '{{title}}', 'x' => 80, 'y' => 100, 'size' => 48],
        ['type' => 'image',  'src'  => '{{cover}}',  'x' => 75, 'y' => 350, 'width' => 600, 'height' => 600],
        ['type' => 'qrcode', 'content' => '{{url}}',  'x' => 275, 'y' => 1050, 'size' => 200],
    ],
]);

$builder->useTemplate($template)->with([
    'title' => 'New Arrival', 'cover' => 'product.jpg', 'url' => 'https://example.com/123',
])->save('poster.jpg');
```

`useTemplate()` **replaces** elements previously added via `addXxx()` (unchanged semantics). To layer hand-written elements on top of a template:

```php
$builder->replaceElements(false)->useTemplate($template)->with($vars)->addPet(['x' => 20, 'y' => 20, 'width' => 80]);

// Round-trip: export the current builder back into template structure
$template2 = PosterTemplate::fromConfig($builder->toArray());

// New element types only need registering once in ElementRegistry
$builder->add('text', ['text' => 'hello', 'x' => 10, 'y' => 30, 'size' => 20]);
```

> Note: `AbstractElement::toArray()` now returns "short type name + flattened options" (it used to be `['type' => FQCN, 'options' => [...]]`) so it round-trips with the template structure.
>
> Capacity: payloads beyond a version's limit (about 1273 bytes at level H) now throw `InvalidArgumentException` instead of silently emitting an unscannable code.

## Framework Integration

### Laravel

```php
use Erikwang2013\Poster\Adapters\Laravel\Facades\Captcha;
use Erikwang2013\Poster\Adapters\Laravel\Facades\Poster;

$result = Captcha::create('click')->generate();
Poster::width(750)->height(1334)->background('#FFF')->save('poster.jpg');

// With captcha.route.enabled = true the adapter registers GET /captcha/{key} → PNG
// (Content-Type: image/png, Cache-Control: no-store). $result['url'] is ready for <img src>,
// $result['image'] keeps the data URI for backwards compatibility.
$request->validate([
    'captcha_key'  => 'required|string',
    'captcha_code' => 'required|captcha:captcha_key',
]);
```

### ThinkPHP

Register in `app/service.php` (ThinkPHP 8 also auto-discovers via `extra.think.services` after `php think service:discover`):
```php
// app/service.php
return [
    app\AppService::class,
    Erikwang2013\Poster\Adapters\ThinkPHP\CaptchaService::class,
    Erikwang2013\Poster\Adapters\ThinkPHP\PosterService::class,
];
```

Container bindings: `poster.captcha` / `poster.builder` (facades: `Erikwang2013\Poster\Adapters\ThinkPHP\Facades\Captcha` / `Poster`).

### Webman

Register in `config/bootstrap.php`:
```php
return [
    Erikwang2013\Poster\Adapters\Webman\CaptchaPlugin::class,
    Erikwang2013\Poster\Adapters\Webman\PosterPlugin::class,
];
```

### Hyperf

Auto-registered via ConfigProvider.

### Yii2

`config/web.php`:
```php
'components' => [
    'poster' => ['class' => Erikwang2013\Poster\Adapters\Yii2\PosterComponent::class],
],
```

```php
Yii::$app->poster->captcha->create('click')->generate();   // via getCaptcha() magic getter
Yii::$app->poster->builder->width(750)->save('poster.jpg');
```

Optional: add `Erikwang2013\Poster\Adapters\Yii2\Bootstrap::class` to `'bootstrap'` to make `CaptchaManager` constructor-injectable in controllers.

> `builder` returns a new instance on every access (it is stateful — `width()`/`add()` accumulate); `captcha` is stateless. Config is read from your app's `config/poster.php`, located through the `@app` alias rather than cwd — under php-fpm cwd is often `web/`, which would make the config silently fall back to package defaults.

### Yii3

After `composer require`, `yiisoft/config` wires it up automatically (`extra.config-plugin` is declared, no manual setup):

```php
use Erikwang2013\Poster\Adapters\Yii3\PosterBuilderFactory;
use Erikwang2013\Poster\Adapters\Yii3\CaptchaManagerFactory;

final class PosterController
{
    public function __construct(private PosterBuilderFactory $builders) {}

    public function action(): void
    {
        ($this->builders)()->width(750)->background('#FFF')->save('/tmp/poster.jpg');
    }
}
```

Override defaults from your app's `config/params.php`:

```php
return [
    'erikwang2013/poster-php' => [
        'image'   => ['driver' => 'imagick'],
        'captcha' => ['storage' => 'cache', 'ttl' => 600],
    ],
];
```

> Only stateless things go into the container: `StorageInterface` and the two factories. The image drivers, `CaptchaManager` and `PosterBuilder` deliberately do not — `yiisoft/di` manages shared instances only, and these hold the current canvas (`GdDriver::$resource`, `ImagickDriver::$imagick`). Sharing them leaks state across requests under RoadRunner / Swoole.

## Configuration

After `composer require`, `config/poster.php` is auto-copied to your project's `config/` directory (skipped if already exists). Compatible with Laravel / ThinkPHP / Webman / Yii2 (`config/poster.php`) and Hyperf (`config/autoload/poster.php`). Yii3 overrides via the `erikwang2013/poster-php` namespace in `config/params.php`, see above.

Key config options:

| Option | Default | Description |
|--------|---------|-------------|
| `captcha.default_type` | `random` | Default captcha type: `click` / `rotate` / `slider` / `random` |
| `captcha.default_difficulty` | `medium` | Default difficulty: `easy` / `medium` / `hard` |
| `captcha.slider_shape` | `square` | Slider puzzle shape: `square` / `jigsaw` (random tabs & notches) |
| `captcha.click_words` | `[合,家,欢,...]` | Click captcha word pool, customizable |
| `captcha.background_dir` | `assets/backgrounds/` | Background image directory, `null` for procedural |
| `captcha.ttl` | `300` | Key TTL in seconds |
| `captcha.max_attempts` | `3` | Max verification attempts |
| `captcha.tolerance` | `{click:18,rotate:5,slider:4}` | Per-type tolerance |
| `image.driver` | `auto` | Image driver: `auto` / `gd` / `imagick` |
| `poster.placeholder` | `null` | Placeholder path for missing images; `null` skips them, point it at the mascot to draw Posty instead |
| `captcha.rate_limit` | `{max:30,window:60}` | Per-session (or per-IP) window; identity defaults to session_id, falling back to the client IP |
| `captcha.trajectory` | `{enabled:false,…}` | Interaction trajectory checks (off by default) |
| `captcha.cache.pool` | `null` | PSR-16 pool object for `storage=cache` (or `StorageFactory::setPsr16Pool()` at runtime) |
| `captcha.route` | `{enabled:false,path:'/captcha/{key}'}` | Laravel adapter: registers `GET {path}` returning PNG directly |

## Support Open Source

If you find this project useful, your support is greatly appreciated!

| WeChat | Alipay |
|:---:|:---:|
| <img src="./docs/weixinpay.png" width="130" height="130" alt="WeChat Pay"> | <img src="./docs/alipay.png" width="130" height="130" alt="Alipay"> |

---

## License

MIT License — Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
