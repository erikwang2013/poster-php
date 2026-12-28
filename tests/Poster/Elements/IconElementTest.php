<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Tests\Poster\Elements;

use Erikwang2013\Poster\Drivers\ImageDriverInterface;
use Erikwang2013\Poster\Poster\Elements\IconElement;
use PHPUnit\Framework\TestCase;

class IconElementTest extends TestCase
{
    private const FONT = __DIR__ . '/../../../src/fonts/wqy-microhei.ttc';

    /** 验证 icon 与 codepoint 均为空时不渲染 */
    public function testEmptyIconRendersNothing(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->never())->method('text');
        (new IconElement())->render($canvas);
    }

    /** 验证未知 icon 无 codepoint 时直接返回、不渲染 */
    public function testUnknownIconRendersNothing(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->never())->method('text');
        (new IconElement(['icon' => 'nope-icon']))->render($canvas);
    }

    /** 验证已知 icon 但无图标字体时回退渲染 "[icon]" 占位文本 */
    public function testKnownIconWithoutFontRendersPlaceholder(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('text')->with('[heart]', 0, 0, $this->anything());
        (new IconElement(['icon' => 'heart']))->render($canvas);
    }

    /** 验证已知 icon 且字体文件存在时渲染真实字形字符 */
    public function testKnownIconWithFontRendersGlyph(): void
    {
        if (!is_file(self::FONT)) {
            $this->markTestSkipped('缺少测试字体文件');
        }
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->once())->method('text')->with(
            mb_chr(0xF004, 'UTF-8'), 0, 0,
            $this->callback(fn(array $o) => $o['font'] === self::FONT)
        );
        (new IconElement(['icon' => 'heart', 'font' => self::FONT]))->render($canvas);
    }

    /** 验证 codepoint 优先于 icon：支持 \u{XXXX}、U+XXXX 与裸十六进制格式 */
    public function testCodepointOverridesIcon(): void
    {
        if (!is_file(self::FONT)) {
            $this->markTestSkipped('缺少测试字体文件');
        }
        foreach (['\\u{F005}', 'U+F005', 'F005'] as $cp) {
            $canvas = $this->createMock(ImageDriverInterface::class);
            $canvas->expects($this->once())->method('text')->with(
                mb_chr(0xF005, 'UTF-8'), 0, 0, $this->anything()
            );
            (new IconElement(['icon' => 'heart', 'codepoint' => $cp, 'font' => self::FONT]))
                ->render($canvas);
        }
    }

    /** 回归：超长十六进制 codepoint（hexdec 溢出为 float）不触发 mb_chr TypeError，直接不渲染 */
    public function testOverflowCodepointRendersNothing(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->never())->method('text');
        (new IconElement(['codepoint' => str_repeat('F', 30)]))->render($canvas);
    }

    /** 回归：非标量 icon/codepoint/color 与非字符串 font 不抛 TypeError */
    public function testMalformedOptionsDoNotTypeError(): void
    {
        $canvas = $this->createMock(ImageDriverInterface::class);
        $canvas->expects($this->never())->method('text');
        (new IconElement(['icon' => ['heart'], 'codepoint' => ['F004']]))->render($canvas);

        $canvas2 = $this->createMock(ImageDriverInterface::class);
        $canvas2->expects($this->once())->method('text')->with(
            '[heart]', 0, 0,
            $this->callback(fn(array $o) => $o['color'] === '#333333' && !isset($o['font']))
        );
        (new IconElement(['icon' => 'heart', 'font' => ['bad'], 'color' => ['bad']]))->render($canvas2);
    }

    /** 验证 resolve() 替换 icon / codepoint / color 占位符 */
    public function testResolveReplacesIconPlaceholders(): void
    {
        $el = new IconElement(['icon' => '{{ic}}', 'codepoint' => '{{cp}}', 'color' => '{{clr}}']);
        $el->resolve(['ic' => 'star', 'cp' => 'U+F005', 'clr' => '#E74C3C']);
        $arr = $el->toArray();
        $this->assertSame('star', $arr['icon']);
        $this->assertSame('U+F005', $arr['codepoint']);
        $this->assertSame('#E74C3C', $arr['color']);
    }
}
