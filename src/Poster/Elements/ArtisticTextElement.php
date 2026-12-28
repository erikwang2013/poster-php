<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Poster\Elements;

use Erikwang2013\Poster\Drivers\GdDriver;
use Erikwang2013\Poster\Drivers\ImageDriverInterface;
use InvalidArgumentException;

class ArtisticTextElement extends AbstractElement
{
    protected array $resolveKeys = ['text', 'content'];

    public function render(ImageDriverInterface $canvas): void
    {
        $text  = $this->options['text'] ?? $this->options['content'] ?? '';
        $text  = is_scalar($text) ? (string) $text : '';
        $x     = intval($this->options['x'] ?? 0);
        $y     = intval($this->options['y'] ?? 0);
        // 与驱动同一上限：gradient 分支直接用 imagettfbbox/画布，不经过驱动字号钳制
        $size  = max(1, min(2000, intval($this->options['size'] ?? 48)));
        $font  = $this->font();
        $style = $this->options['style'] ?? 'stroke';

        $angle    = intval($this->options['angle'] ?? 0);
        $color    = $this->options['color'] ?? '#333333';
        $maxWidth = intval($this->options['maxWidth'] ?? 0);
        $align    = $this->options['align'] ?? 'left';

        $baseOpts = [
            'font'   => $font,
            'angle'  => $angle,
            'align'  => $align,
            'maxWidth' => $maxWidth,
        ];

        switch ($style) {
            case 'stroke':
                // Text outline/stroke effect
                $strokeColor = $this->options['strokeColor'] ?? '#000000';
                // 每层描边是 (2w+1)² 次文本绘制，未钳制的模板值可打满 CPU
                $strokeWidth = max(0, min(10, intval($this->options['strokeWidth'] ?? 1)));
                for ($ox = -$strokeWidth; $ox <= $strokeWidth; $ox++) {
                    for ($oy = -$strokeWidth; $oy <= $strokeWidth; $oy++) {
                        if ($ox === 0 && $oy === 0) continue;
                        $canvas->text($text, $x + $ox, $y + $oy, $baseOpts + [
                            'size' => $size, 'color' => $strokeColor,
                        ]);
                    }
                }
                $canvas->text($text, $x, $y, $baseOpts + ['size' => $size, 'color' => $color]);
                break;

            case 'shadow':
                // Drop shadow effect
                $shadowColor   = $this->options['shadowColor'] ?? '#00000033';
                $shadowOffsetX = intval($this->options['shadowOffsetX'] ?? 3);
                $shadowOffsetY = intval($this->options['shadowOffsetY'] ?? 3);
                $canvas->text($text, $x + $shadowOffsetX, $y + $shadowOffsetY, $baseOpts + [
                    'size' => $size, 'color' => $shadowColor,
                ]);
                $canvas->text($text, $x, $y, $baseOpts + ['size' => $size, 'color' => $color]);
                break;

            case 'gradient':
                // True vertical gradient via per-pixel coloring on a temp mask
                $color2 = $this->options['color2'] ?? '#FF6B6B';
                [$r1, $g1, $b1] = GdDriver::hexToRgb($color);
                [$r2, $g2, $b2] = GdDriver::hexToRgb($color2);

                if ($font === null || !is_file($font)) {
                    $canvas->text($text, $x, $y, $baseOpts + ['size' => $size, 'color' => $color]);
                    break;
                }

                $bbox = imagettfbbox($size, 0, $font, $text);
                if ($bbox === false) {
                    $canvas->text($text, $x, $y, $baseOpts + ['size' => $size, 'color' => $color]);
                    break;
                }

                $tw = intval($bbox[2] - $bbox[0] + 8);
                $th = intval(abs($bbox[7] - $bbox[1]) + 8);
                // shortcut: 掩膜上限 4M 像素且不超过驱动预算的 1/4，若确有超大渐变标题需求再调高
                $maxMaskPixels = min(4000000, intdiv(GdDriver::maxPixels(), 4));
                if ($tw <= 0 || $th <= 0 || $tw * $th > $maxMaskPixels) {
                    throw new InvalidArgumentException(
                        "Gradient text mask too large: {$tw}x{$th} (max {$maxMaskPixels} pixels)"
                    );
                }
                $ox = -$bbox[0] + 4;
                $oy = abs($bbox[7]) + 4;

                // Render white text mask on transparent bg
                $mask = imagecreatetruecolor($tw, $th);
                imagesavealpha($mask, true);
                $tbg = imagecolorallocatealpha($mask, 0, 0, 0, 127);
                imagefill($mask, 0, 0, $tbg);
                $white = imagecolorallocate($mask, 255, 255, 255);
                imagettftext($mask, $size, 0, intval($ox), intval($oy), $white, $font, $text);

                // Color each pixel by Y-position gradient
                for ($py = 0; $py < $th; $py++) {
                    $ratio = $py / max(1, $th - 1);
                    $cr = intval($r1 + ($r2 - $r1) * $ratio);
                    $cg = intval($g1 + ($g2 - $g1) * $ratio);
                    $cb = intval($b1 + ($b2 - $b1) * $ratio);
                    for ($px = 0; $px < $tw; $px++) {
                        $pix = imagecolorat($mask, $px, $py);
                        $a = ($pix >> 24) & 0x7F;
                        if ($a < 64) {
                            $col = imagecolorallocatealpha($mask, $cr, $cg, $cb, $a);
                            imagesetpixel($mask, $px, $py, $col);
                        }
                    }
                }

                // Composite gradient text onto canvas
                $temp = new GdDriver();
                $temp->setGdResource($mask);
                $canvas->image($temp, $x + $bbox[0] - 4, $y + $bbox[7] - 4);
                $temp->destroy();
                break;

            case 'neon':
                // Neon glow effect (multiple blurred layers)
                $glowColor = $this->options['glowColor'] ?? $color;
                [$gr, $gg, $gb] = GdDriver::hexToRgb($glowColor);
                $glowRgb = sprintf('#%02X%02X%02X', $gr, $gg, $gb);
                for ($i = 3; $i >= 1; $i--) {
                    $alpha = dechex(20 * $i);
                    $canvas->text($text, $x, $y, $baseOpts + [
                        'size' => $size + $i * 2, 'color' => $glowRgb . $alpha,
                    ]);
                }
                $canvas->text($text, $x, $y, $baseOpts + ['size' => $size, 'color' => '#FFFFFF']);
                break;

            default:
                $canvas->text($text, $x, $y, $baseOpts + ['size' => $size, 'color' => $color]);
        }
    }

}
