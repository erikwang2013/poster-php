<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Poster\Elements;

use Erikwang2013\Poster\Drivers\ImageDriverInterface;

class ImageElement extends AbstractElement
{
    protected array $resolveKeys = ['src'];

    public function render(ImageDriverInterface $canvas): void
    {
        $src = $this->options['src'] ?? '';
        if (!is_string($src)) return;
        $img = $this->loadImage($src);
        if ($img === null) return;

        // 尺寸兜底：<=0 的 width/height 会让 imagecopyresampled 静默什么都不画
        $options = $this->options;
        foreach (['width', 'height'] as $key) {
            if (array_key_exists($key, $options)) {
                $options[$key] = $this->positive(intval($options[$key]), $key);
            }
        }

        $canvas->image($img, intval($this->options['x'] ?? 0), intval($this->options['y'] ?? 0), $options);
        $img->destroy();
    }

}
