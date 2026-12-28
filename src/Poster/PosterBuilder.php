<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Poster;

use Erikwang2013\Poster\Drivers\DriverFactory;
use Erikwang2013\Poster\Drivers\GdDriver;
use Erikwang2013\Poster\Drivers\ImageDriverInterface;
use Erikwang2013\Poster\PosterConfig;
use Erikwang2013\Poster\Poster\Elements\{
    TextElement, ImageElement, QrcodeElement, AvatarElement,
    ShapeElement, LineElement, WatermarkElement, TableElement,
    ChartElement, CalendarElement, ArtisticTextElement,
    EmojiElement, IconElement, EmoticonElement, ElementRegistry
};

class PosterBuilder
{
    /** save() 支持按扩展名推断的输出格式，未知扩展名回落 jpg */
    private const SAVE_FORMATS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    private ImageDriverInterface $canvas;
    private int $width;
    private int $height;
    private array $elements = [];
    private ?PosterTemplate $template = null;
    private array $templateVars = [];
    /** 模板元素是否整体替换手写元素（默认 true = 历史行为，见 replaceElements()） */
    private bool $replaceElements = true;
    private ?string $pendingBgColor = null;
    private ?string $pendingBgImage = null;
    private ?array $pendingGradient = null;
    private bool $rendered = false;

    public function __construct(?ImageDriverInterface $driver = null)
    {
        $this->canvas = $driver ?? DriverFactory::create();
    }

    public function width(int $w): static { $this->width = $w; return $this; }
    public function height(int $h): static { $this->height = $h; return $this; }

    public function background(string $colorOrPath): static
    {
        if (preg_match('/^#?(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $colorOrPath)) {
            $this->pendingBgColor = $colorOrPath;
        } elseif (is_file($colorOrPath)) {
            $this->pendingBgImage = $colorOrPath;
        }
        return $this;
    }

    public function backgroundGradient(string $color1, string $color2, string $direction = 'vertical'): static
    {
        $this->pendingGradient = [$color1, $color2, $direction];
        return $this;
    }

    public function addText(string $text, array $options = []): static { $this->elements[] = new TextElement(array_merge($options, ['text'=>$text])); return $this; }
    public function addImage(string $src, array $options = []): static { $this->elements[] = new ImageElement(array_merge($options, ['src'=>$src])); return $this; }
    /** 添加项目宠物 Posty（assets/pet.png），等价于 addImage(self::petPath(), $options) */
    public function addPet(array $options = []): static { return $this->addImage(self::petPath(), $options); }
    /** 项目宠物 Posty 图片路径 / Bundled mascot image path */
    public static function petPath(): string { return dirname(__DIR__, 2) . '/assets/pet.png'; }
    public function addQrcode(string $content, array $options = []): static { $this->elements[] = new QrcodeElement(array_merge($options, ['content'=>$content])); return $this; }
    public function addAvatar(string $src, array $options = []): static { $this->elements[] = new AvatarElement(array_merge($options, ['src'=>$src])); return $this; }
    public function addShape(string $shape, array $options = []): static { $this->elements[] = new ShapeElement(array_merge($options, ['shape'=>$shape])); return $this; }
    public function addLine(array $options = []): static { $this->elements[] = new LineElement($options); return $this; }
    public function addWatermark(string $text, array $options = []): static { $this->elements[] = new WatermarkElement(array_merge($options, ['text'=>$text])); return $this; }
    public function addTable(array $options = []): static { $this->elements[] = new TableElement($options); return $this; }
    public function addChart(string $type, array $data, array $options = []): static { $this->elements[] = new ChartElement(array_merge($options, ['type'=>$type, 'data'=>$data])); return $this; }
    public function addCalendar(array $options = []): static { $this->elements[] = new CalendarElement($options); return $this; }
    public function addArtisticText(string $text, string $style, array $options = []): static { $this->elements[] = new ArtisticTextElement(array_merge($options, ['text'=>$text, 'style'=>$style])); return $this; }
    public function addEmoji(string $emoji, array $options = []): static { $this->elements[] = new EmojiElement(array_merge($options, ['emoji'=>$emoji])); return $this; }
    public function addIcon(string $icon, array $options = []): static { $this->elements[] = new IconElement(array_merge($options, ['icon'=>$icon])); return $this; }
    public function addEmoticon(string $expression, array $options = []): static { $this->elements[] = new EmoticonElement(array_merge($options, ['expression'=>$expression])); return $this; }
    /** 按类型名追加元素（类型见 ElementRegistry::types()），未知类型抛 InvalidArgumentException */
    public function add(string $type, array $options = []): static { $this->elements[] = ElementRegistry::create($type, $options); return $this; }

    /**
     * 使用模板。注意渲染时模板元素会**整体替换** $this->elements，
     * 此前 addXxx() 手写的元素不再绘制；需要两者共存请用 replaceElements(false)。
     */
    public function useTemplate(PosterTemplate $template): static { $this->template = $template; return $this; }

    /**
     * 模板元素与手写元素的关系：
     * true（默认，历史行为）= 模板整体替换手写元素；false = 追加，先手写元素后模板元素。
     */
    public function replaceElements(bool $replace = true): static { $this->replaceElements = $replace; return $this; }

    public function with(array $variables): static { $this->templateVars = $variables; return $this; }

    /**
     * 导出为模板结构：PosterTemplate::fromConfig($builder->toArray()) 可还原等价模板。
     * （元素以短类型名 + 拍平选项输出，见 AbstractElement::toArray()）
     */
    public function toArray(): array
    {
        $width  = $this->width ?? (int) PosterConfig::get('poster.default_width', 750);
        $height = $this->height ?? (int) PosterConfig::get('poster.default_height', 1334);
        $elements = $this->elements;

        if ($this->template !== null) {
            // 已渲染：$this->elements 就是最终结果；未渲染：按替换/追加语义现算一份
            if (!$this->rendered) {
                $elements = $this->template->build($this->templateVars, $this->replaceElements ? [] : $elements);
            }
            if (!isset($this->width))  $width  = $this->template->getWidth();
            if (!isset($this->height)) $height = $this->template->getHeight();
        }

        return [
            'width'    => $width,
            'height'   => $height,
            'elements' => array_map(static fn ($e) => $e->toArray(), $elements),
        ];
    }

    /**
     * 保存到文件：格式按扩展名推断（jpg/jpeg/png/webp/gif，未知扩展名回落 jpg）。
     * $quality 为 null 时 PNG 交给驱动读 poster.png_compression，其余读 poster.jpeg_quality。
     */
    public function save(string $path, ?int $quality = null): bool
    {
        $this->render();
        $format = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($format, self::SAVE_FORMATS, true)) {
            $format = 'jpg';
        }
        if ($quality === null && $format !== 'png') {
            $quality = (int) PosterConfig::get('poster.jpeg_quality', 90);
        }
        return $quality === null
            ? $this->canvas->save($path, $format)
            : $this->canvas->save($path, $format, $quality);
    }
    /**
     * 输出 data URL：$quality 为 null 时 PNG 交给驱动读 poster.png_compression，其余读 poster.jpeg_quality。
     */
    public function output(string $format = 'jpg', ?int $quality = null): string
    {
        $this->render();
        $format = strtolower($format);
        if ($quality === null && $format !== 'png') {
            $quality = (int) PosterConfig::get('poster.jpeg_quality', 90);
        }
        return $quality === null
            ? $this->canvas->output($format)
            : $this->canvas->output($format, $quality);
    }

    private function render(): void
    {
        if ($this->rendered) {
            return;
        }
        if ($this->template !== null) {
            $this->elements = $this->template->build(
                $this->templateVars,
                $this->replaceElements ? [] : $this->elements
            );
            $this->width = $this->template->getWidth();
            $this->height = $this->template->getHeight();
        }
        if (!isset($this->width)) $this->width = PosterConfig::get('poster.default_width', 750);
        if (!isset($this->height)) $this->height = PosterConfig::get('poster.default_height', 1334);

        // Deferred canvas creation with resolved dimensions
        if ($this->pendingGradient !== null) {
            $this->canvas->create($this->width, $this->height);
            [$c1, $c2, $dir] = $this->pendingGradient;
            [$r1, $g1, $b1] = GdDriver::hexToRgb($c1);
            [$r2, $g2, $b2] = GdDriver::hexToRgb($c2);
            $steps = $dir === 'vertical' ? $this->height : $this->width;
            $band = 8;
            for ($i = 0; $i < $steps; $i += $band) {
                // 取色带中点比例，8px 一档近似线性渐变，避免逐像素 line()
                $ratio = ($i + $band / 2) / max($steps - 1, 1);
                $color = sprintf('#%02X%02X%02X', intval($r1 + ($r2-$r1)*$ratio), intval($g1 + ($g2-$g1)*$ratio), intval($b1 + ($b2-$b1)*$ratio));
                $height = min($band, $steps - $i);
                if ($dir === 'vertical') $this->canvas->rectangle(0, $i, $this->width, $height, ['color'=>$color, 'filled'=>true]);
                else $this->canvas->rectangle($i, 0, $height, $this->height, ['color'=>$color, 'filled'=>true]);
            }
        } elseif ($this->pendingBgImage !== null) {
            $this->canvas->create($this->width, $this->height);
            $bg = DriverFactory::create()->load($this->pendingBgImage);
            $bg->resize($this->width, $this->height);
            $this->canvas->image($bg, 0, 0);
            $bg->destroy();
        } else {
            $this->canvas->create($this->width, $this->height);
            $color = $this->pendingBgColor ?? '#FFFFFF';
            $this->canvas->rectangle(0, 0, $this->width, $this->height, ['color' => $color, 'filled' => true]);
        }

        foreach ($this->elements as $element) {
            if (method_exists($element, 'resolve')) $element->resolve($this->templateVars);
            $element->render($this->canvas);
        }
        $this->rendered = true;
    }

    public function destroy(): void { $this->canvas->destroy(); }
}
