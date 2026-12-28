<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Poster\Elements;

use Erikwang2013\Poster\Drivers\ImageDriverInterface;

class EmoticonElement extends AbstractElement
{
    protected array $resolveKeys = ['text', 'expression'];

    // Common kaomoji / emoticons
    private const KAOMOJI = [
        'happy'    => '(｡•̀ᴗ-)✧',
        'love'     => '(♡°▽°♡)',
        'cry'      => '(╥﹏╥)',
        'angry'    => '(╬ Ò﹏Ó)',
        'surprised' => '(⊙_⊙)',
        'cool'     => '(⌐■_■)',
        'sleepy'   => '(－_－) zzZ',
        'wave'     => '(・∀・)ノ',
        'think'    => '(ー_ーゞ',
        'shrug'    => '¯\_(ツ)_/¯',
        'tableflip' => '(╯°□°）╯︵ ┻━┻',
        'lenny'    => '( ͡° ͜ʖ ͡°)',
    ];

    public function render(ImageDriverInterface $canvas): void
    {
        $expression = $this->options['expression'] ?? '';
        $expression = is_string($expression) ? $expression : '';
        $text  = $this->options['text'] ?? '';
        $text  = is_scalar($text) ? (string) $text : '';
        $x     = intval($this->options['x'] ?? 0);
        $y     = intval($this->options['y'] ?? 0);
        $size  = intval($this->options['size'] ?? 24);
        $color = $this->options['color'] ?? '#333333';
        if (!is_string($color)) $color = '#333333';
        $font  = $this->options['font'] ?? null;

        // Resolve content
        $content = $text;
        if ($content === '' && $expression !== '' && isset(self::KAOMOJI[$expression])) {
            $content = self::KAOMOJI[$expression];
        }
        if ($content === '') return;

        $opts = [
            'size'  => $size,
            'color' => $color,
        ];
        if (is_string($font) && $font !== '' && is_file($font)) {
            $opts['font'] = $font;
        }

        $canvas->text($content, $x, $y, $opts);
    }

    /**
     * Get available kaomoji expressions.
     */
    public static function expressions(): array
    {
        return array_keys(self::KAOMOJI);
    }
}
