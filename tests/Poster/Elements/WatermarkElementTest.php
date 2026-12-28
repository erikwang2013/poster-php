<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Tests\Poster\Elements;

use Erikwang2013\Poster\Drivers\ImageDriverInterface;
use Erikwang2013\Poster\Poster\Elements\WatermarkElement;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class WatermarkElementTest extends TestCase
{
    /** 验证空文本直接返回、零调用 */
    public function testEmptyTextRendersNothing(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->never())->method('text');
        (new WatermarkElement())->render($canvas);
    }

    /** 验证画布尺寸为空时直接返回、零调用 */
    public function testEmptyCanvasSizeRendersNothing(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('getSize')->willReturn([]);
        $canvas->expects($this->never())->method('text');
        (new WatermarkElement(['text' => 'wm']))->render($canvas);
    }

    /** 验证按默认间距 150x100 在 300x200 画布上平铺 2x2 共 4 次且角度 -30 生效 */
    public function testTilesAcrossCanvasWithAngle(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('getSize')->willReturn(['width' => 300, 'height' => 200]);
        $canvas->expects($this->exactly(4))->method('text')->with(
            'wm', $this->anything(), $this->anything(),
            $this->callback(fn(array $o) => $o['angle'] === -30.0)
        );
        (new WatermarkElement(['text' => 'wm']))->render($canvas);
    }

    /** 验证 spacing 简写同时作用于两个方向且坐标按步进取值 */
    public function testSpacingShorthandAndCoordinates(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('getSize')->willReturn(['width' => 400, 'height' => 300]);
        $positions = [];
        $idx = 0;
        $canvas->expects($this->exactly(4))->method('text')->with(
            'wm',
            $this->callback(function ($x) use (&$positions, &$idx) {
                $positions[$idx][0] = $x;
                return true;
            }),
            $this->callback(function ($y) use (&$positions, &$idx) {
                $positions[$idx][1] = $y;
                $idx++;
                return true;
            }),
            $this->anything()
        )->willReturnSelf();
        (new WatermarkElement(['text' => 'wm', 'spacing' => 200]))->render($canvas);
        $this->assertSame([[0, 0], [0, 200], [200, 0], [200, 200]], $positions);
    }

    /** 验证单独 spacing_x/spacing_y 优先于 spacing 简写 */
    public function testPerAxisSpacingOverridesShorthand(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('getSize')->willReturn(['width' => 300, 'height' => 100]);
        $canvas->expects($this->exactly(2))->method('text'); // 300/150=2, 100/100=1 → 2 个
        (new WatermarkElement(['text' => 'wm', 'spacing' => 200, 'spacing_x' => 150, 'spacing_y' => 100]))
            ->render($canvas);
    }

    /** 验证 spacing <= 0 明确报错：步进 0 会让 for 循环永不退出（旧实现直接挂死进程，模板 JSON 也能触发） */
    public function testNonPositiveSpacingThrows(): void
    {
        foreach ([0, -50, '0'] as $spacing) {
            $canvas = $this->createMock(ImageDriverInterface::class);
            $canvas->expects($this->once())->method('getSize')->willReturn(['width' => 20, 'height' => 10]);
            $canvas->expects($this->never())->method('text');
            try {
                (new WatermarkElement(['text' => 'wm', 'spacing' => $spacing]))->render($canvas);
                $this->fail('spacing=' . var_export($spacing, true) . ' 应抛出 InvalidArgumentException');
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('greater than 0', $e->getMessage());
            }
        }
    }

    /** 验证 spacing_x/spacing_y 为 0 或负数时同样报错（模板 JSON 也能触发） */
    public function testNonPositivePerAxisSpacingThrows(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('getSize')->willReturn(['width' => 20, 'height' => 10]);
        $canvas->expects($this->never())->method('text');
        $this->expectException(InvalidArgumentException::class);
        (new WatermarkElement(['text' => 'wm', 'spacing_x' => -5, 'spacing_y' => 0]))->render($canvas);
    }

    /** 验证间距过小导致瓦片数爆炸时被拦下：750×1334 配 spacing=1 是 100 万次绘制，可远程打满 CPU */
    public function testExcessiveTileCountThrows(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('getSize')->willReturn(['width' => 750, 'height' => 1334]);
        $canvas->expects($this->never())->method('text');
        try {
            (new WatermarkElement(['text' => 'wm', 'spacing' => 1]))->render($canvas);
            $this->fail('瓦片数超过上限应抛出 InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('too small', $e->getMessage());
        }
    }

    /** 回归：text 为 '0' 不应被 empty() 跳过；非标量 text 不渲染 */
    public function testZeroTextRendersAndNonScalarTextIsIgnored(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('getSize')->willReturn(['width' => 300, 'height' => 200]);
        $canvas->expects($this->exactly(4))->method('text')->with('0', $this->anything(), $this->anything(), $this->anything());
        (new WatermarkElement(['text' => '0']))->render($canvas);

        $canvas2 = $this->createMock(ImageDriverInterface::class);
        $canvas2->expects($this->never())->method('text');
        (new WatermarkElement(['text' => ['bad']]))->render($canvas2);
    }

    /** 验证 resolve() 替换 text 占位符 */
    public function testResolveReplacesTextPlaceholder(): void
    {
        $el = new WatermarkElement(['text' => '© {{year}}']);
        $el->resolve(['year' => 2026]);
        $this->assertSame('© 2026', $el->toArray()['text']);
    }
}
