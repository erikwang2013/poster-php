<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Tests\Poster\Elements;

use Erikwang2013\Poster\Drivers\GdDriver;
use Erikwang2013\Poster\Drivers\ImageDriverInterface;
use Erikwang2013\Poster\Poster\Elements\ArtisticTextElement;
use PHPUnit\Framework\TestCase;

class ArtisticTextElementTest extends TestCase
{
    private const FONT = __DIR__ . '/../../../src/fonts/wqy-microhei.ttc';

    /** 验证 stroke 样式：strokeWidth=1 时画 8 次描边 + 1 次主体共 9 次 text */
    public function testStrokeStyleDrawsOutlineAndCenter(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->exactly(9))->method('text');
        (new ArtisticTextElement(['text' => 'STROKE', 'style' => 'stroke', 'strokeWidth' => 1]))
            ->render($canvas);
    }

    /** strokeWidth 必须有上限：模板可传入的值会放大成 (2w+1)² 次文本绘制 */
    public function testStrokeWidthIsClamped(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->exactly(441))->method('text'); // 钳到 10：(2*10+1)²
        (new ArtisticTextElement(['text' => 'STROKE', 'style' => 'stroke', 'strokeWidth' => 1000]))
            ->render($canvas);
    }

    /** 验证默认样式即 stroke（未显式传 style 时行为一致） */
    public function testDefaultStyleIsStroke(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->exactly(9))->method('text');
        (new ArtisticTextElement(['text' => 'X']))->render($canvas);
    }

    /** 验证 shadow 样式：1 次阴影 + 1 次主体 */
    public function testShadowStyleDrawsShadowAndMain(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->exactly(2))->method('text');
        (new ArtisticTextElement(['text' => 'X', 'style' => 'shadow']))->render($canvas);
    }

    /** 验证 neon 样式：3 层光晕 + 1 次白色主体 */
    public function testNeonStyleDrawsGlowLayers(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->exactly(4))->method('text');
        (new ArtisticTextElement(['text' => 'X', 'style' => 'neon']))->render($canvas);
    }

    /** 验证 gradient 样式不可用字体（显式 font=null）时回退为单次普通 text */
    public function testGradientWithoutFontFallsBackToPlainText(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('text');
        (new ArtisticTextElement(['text' => 'X', 'style' => 'gradient', 'font' => null]))->render($canvas);
    }

    /** 验证 gradient 样式带真实字体时走位图遮罩合成（image 一次、text 不调用） */
    public function testGradientWithRealFontCompositesMask(): void
    {
        if (!is_file(self::FONT)) {
            $this->markTestSkipped('缺少测试字体文件');
        }
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->never())->method('text');
        $canvas->expects($this->once())->method('image');
        (new ArtisticTextElement([
            'text' => 'GRAD', 'style' => 'gradient', 'font' => self::FONT,
            'color' => '#FF0000', 'color2' => '#0000FF',
        ]))->render($canvas);
    }

    /** 验证 gradient 支持无 # / 3 位短色，且与完整 #RRGGBB 渲染结果逐字节一致 */
    public function testGradientAcceptsShortHexColors(): void
    {
        if (!is_file(self::FONT)) {
            $this->markTestSkipped('缺少测试字体文件');
        }
        $render = function (string $c1, string $c2): string {
            $canvas = (new GdDriver())->create(200, 100);
            (new ArtisticTextElement([
                'text' => 'GRAD', 'style' => 'gradient', 'font' => self::FONT,
                'color' => $c1, 'color2' => $c2, 'x' => 10, 'y' => 60, 'size' => 30,
            ]))->render($canvas);
            $png = $canvas->output('png');
            $canvas->destroy();
            return $png;
        };
        $this->assertSame($render('#FF0000', '#0000FF'), $render('f00', '00f'));
    }

    /** 验证 gradient 非法颜色抛 InvalidArgumentException（旧实现 hexdec(substr()) 静默算错色） */
    public function testGradientRejectsInvalidColor(): void
    {
        if (!is_file(self::FONT)) {
            $this->markTestSkipped('缺少测试字体文件');
        }
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid color');
        (new ArtisticTextElement([
            'text' => 'GRAD', 'style' => 'gradient', 'font' => self::FONT,
            'color' => '#12345', 'color2' => '#0000FF',
        ]))->render($this->createMock(ImageDriverInterface::class));
    }

    /** 验证 gradient 遮罩超限直接拒绝（旧实现 imagecreatetruecolor 无上限可打爆内存） */
    public function testGradientMaskOverLimitThrows(): void
    {
        if (!is_file(self::FONT)) {
            $this->markTestSkipped('缺少测试字体文件');
        }
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Gradient text mask too large');
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->never())->method('image');
        (new ArtisticTextElement([
            'text' => str_repeat('W', 5), 'style' => 'gradient', 'font' => self::FONT,
            'size' => 1000, 'color' => '#FF0000', 'color2' => '#0000FF',
        ]))->render($canvas);
    }

    /** 验证 neon 光晕支持短色与 8 位颜色，输出合法 8 位十六进制（6 位 RGB + 2 位 alpha） */
    public function testNeonGlowColorAcceptsShortAndAlphaHex(): void
    {
        foreach (['f00', '#00FF0080'] as $glow) {
            $colors = [];
            $canvas = $this->createMock(ImageDriverInterface::class);
            $canvas->expects($this->exactly(4))->method('text')->willReturnCallback(
                function (...$args) use (&$colors, $canvas) {
                    $colors[] = $args[3]['color'];
                    return $canvas;
                }
            );
            (new ArtisticTextElement([
                'text' => 'X', 'style' => 'neon', 'glowColor' => $glow,
            ]))->render($canvas);
            $this->assertCount(4, $colors);
            $prefix = $glow === 'f00' ? '#FF0000' : '#00FF00';
            foreach (array_slice($colors, 0, 3) as $color) {
                $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{8}$/', $color, $glow);
                $this->assertStringStartsWith($prefix, $color, $glow);
            }
            $this->assertSame('#FFFFFF', $colors[3]);
        }
    }

    /** 验证未知样式走默认分支只画一次 text */
    public function testUnknownStyleDrawsOnce(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('text');
        (new ArtisticTextElement(['text' => 'X', 'style' => 'weird']))->render($canvas);
    }

    /** 验证 resolve() 替换 text 键占位符 */
    public function testResolveReplacesPlaceholders(): void
    {
        $el = new ArtisticTextElement(['text' => '{{w}}!', 'style' => 'neon']);
        $el->resolve(['w' => 'Hey']);
        $this->assertSame('Hey!', $el->toArray()['text']);
    }
}
