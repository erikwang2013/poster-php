<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Captcha;

class RotateCaptcha extends AbstractCaptcha
{
    private int $captchaSize = 200;
    private float $minAngle = 30;
    private float $maxAngle = 330;
    private float $actualAngle = 0;

    public function setSize(int $size): static
    {
        $this->captchaSize = max(60, min(400, $size));
        return $this;
    }

    public function setAngleRange(float $min, float $max): static
    {
        $this->minAngle = max(1, $min);
        $this->maxAngle = min(359, $max);
        return $this;
    }

    protected function getType(): string
    {
        return 'rotate';
    }

    public function generate(): array
    {
        $this->generateKey();

        $size = $this->captchaSize;

        $this->width = $size;
        $this->height = $size;
        $bg = $this->createBackground();
        // 自定义背景可能小于/不是 size×size；先铺满方形再旋转裁剪，否则旋转后裁切区会出现透明缺口
        $bgSize = $bg->getSize();
        if ($bgSize['width'] !== $size || $bgSize['height'] !== $size) {
            $bg->resize($size, $size);
        }
        $this->width = $size;
        $this->height = $size;
        $res = $bg->getResource();
        if ($res instanceof \GdImage) {
            imagefilter($res, IMG_FILTER_CONTRAST, 12);
        }

        // 按难度调节角度范围；setAngleRange 的上下限优先，并钳制 min<=max
        [$rangeMin, $rangeMax] = match ($this->difficulty) {
            'easy' => [10, 90],
            'hard' => [90, 330],
            default => [30, 200],
        };
        $lo = max(intval($this->minAngle), $rangeMin);
        $hi = max($lo, min(intval($this->maxAngle), $rangeMax));
        $this->actualAngle = random_int($lo, $hi);
        $bg->rotate($this->actualAngle, 'transparent');

        $rotated = $bg->getSize();
        $cx = intval(($rotated['width'] - $size) / 2);
        $cy = intval(($rotated['height'] - $size) / 2);
        $bg->crop($cx, $cy, $size, $size);

        $bg->circle($size);

        $this->store([
            'angle'     => $this->actualAngle,
            'orig_size' => ['width' => $size, 'height' => $size],
        ]);

        $image = $bg->output('png');
        $bg->destroy();

        return [
            'key'   => $this->key,
            'type'  => 'rotate',
            'image' => $image,
            'extra' => [],
        ];
    }
}
