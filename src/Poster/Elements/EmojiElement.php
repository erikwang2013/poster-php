<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Poster\Elements;

use Erikwang2013\Poster\Drivers\ImageDriverInterface;

class EmojiElement extends AbstractElement
{
    protected array $resolveKeys = ['emoji'];

    // Common emoji font paths by OS
    private const EMOJI_FONT_PATHS = [
        '/System/Library/Fonts/Apple Color Emoji.ttc',       // macOS
        '/usr/share/fonts/truetype/noto/NotoColorEmoji.ttf', // Linux
        'C:\Windows\Fonts\seguiemj.ttf',                      // Windows
    ];

    public function render(ImageDriverInterface $canvas): void
    {
        $emoji  = $this->options['emoji'] ?? '';
        $emoji  = is_scalar($emoji) ? (string) $emoji : '';
        $codepoint = $this->options['codepoint'] ?? null;
        if (!is_string($codepoint) && !is_int($codepoint)) {
            $codepoint = null;
        }
        $x      = intval($this->options['x'] ?? 0);
        $y      = intval($this->options['y'] ?? 0);
        $size   = intval($this->options['size'] ?? 64);
        $font   = $this->options['font'] ?? null;
        if (!is_string($font)) $font = null;

        // Resolve emoji character
        $char = $emoji;
        if ($char === '' && $codepoint !== null) {
            $char = $this->codepointToChar($codepoint);
        }
        if ($char === '') return;

        // Find emoji font
        $emojiFont = $font;
        if ($emojiFont === null || $emojiFont === '' || !is_file($emojiFont)) {
            $emojiFont = $this->findEmojiFont();
        }
        $color = $this->options['color'] ?? '#000000';
        if (!is_string($color)) $color = '#000000';
        if ($emojiFont === null) {
            // Fallback: render as plain text
            $canvas->text($char, $x, $y, [
                'size' => $size, 'color' => '#000000',
            ]);
            return;
        }

        // 系统里最先命中的 emoji 字体可能本身不可渲染（如 NotoColorEmoji 这类 CBDT 位图字体，
        // GD 的 FreeType 通道与 ImageMagick 都会失败）。此时退回普通字体，不让装饰元素炸掉整张海报。
        try {
            $canvas->text($char, $x, $y, [
                'size'  => $size,
                'color' => $color,
                'font'  => $emojiFont,
            ]);
        } catch (\Throwable $e) {
            $canvas->text($char, $x, $y, [
                'size' => $size, 'color' => $color,
            ]);
        }
    }

    private static ?string $emojiFont = null;
    private static bool $emojiFontChecked = false;

    private function findEmojiFont(): ?string
    {
        if (self::$emojiFontChecked) {
            return self::$emojiFont;
        }
        self::$emojiFontChecked = true;
        foreach (self::EMOJI_FONT_PATHS as $path) {
            if (is_file($path)) {
                return self::$emojiFont = $path;
            }
        }
        return null;
    }

    private function codepointToChar(string|int $codepoint): string
    {
        if (is_int($codepoint)) {
            return mb_chr($codepoint, 'UTF-8') ?: '';
        }
        // Support formats: "U+1F600", "1F600", "0x1F600"
        $hex = str_replace(['U+', 'u+', '0x', '0X'], '', trim($codepoint));
        // 合法码点最多 6 位十六进制；超长串在 PHP 8.6 hexdec 会触发精度 notice
        if (!ctype_xdigit($hex) || strlen(ltrim($hex, '0')) > 6) {
            return '';
        }
        return mb_chr(hexdec($hex), 'UTF-8') ?: '';
    }
}
