<?php
/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 * This source file is subject to the MIT license that is bundled with this package.
 */

namespace Erikwang2013\Poster\Poster\Elements;

use Erikwang2013\Poster\Drivers\ImageDriverInterface;
use InvalidArgumentException;

class TableElement extends AbstractElement
{
    /** rows 为二维数组，递归替换到每个单元格 */
    protected array $resolveKeys = ['header', 'headers', 'rows'];

    public function render(ImageDriverInterface $canvas): void
    {
        // 选项键同时接受文档中的 camelCase（header / columns / headerBg …）
        // 与历史 snake_case（headers / col_widths / header_bg …）
        $headers = $this->options['header'] ?? $this->options['headers'] ?? [];
        $rows = $this->options['rows'] ?? [];
        if (!is_array($headers) || !is_array($rows)) {
            throw new InvalidArgumentException('TableElement header and rows must be arrays');
        }
        if ($headers === [] || $rows === []) return;
        // 行/列上限：模板数据可远程提供，避免一次渲染绘制无上限的单元格
        if (count($headers) > 100 || count($rows) > 1000) {
            throw new InvalidArgumentException(sprintf(
                'Table too large: %d columns x %d rows (max 100 x 1000)',
                count($headers),
                count($rows)
            ));
        }

        // 模板选项可来自远程 JSON：非数组的 columns / rowBg / alignments 与标量行直接报错，不落进 GD/array_sum
        $colWidths = $this->options['columns'] ?? $this->options['col_widths'] ?? [];
        if (!is_array($colWidths)) {
            throw new InvalidArgumentException('TableElement columns must be an array');
        }
        $alignments = $this->options['alignments'] ?? [];
        if (!is_array($alignments)) {
            throw new InvalidArgumentException('TableElement alignments must be an array');
        }
        $rowBg = $this->options['rowBg'] ?? [];   // 文档写法：['#FFFFFF', '#F5F5F5'] 对应第一行 / 第二行
        if (!is_array($rowBg)) {
            throw new InvalidArgumentException('TableElement rowBg must be an array');
        }
        foreach ($rows as $ri => $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException("TableElement row {$ri} must be an array");
            }
        }

        $x = intval($this->options['x'] ?? 0);
        $y = intval($this->options['y'] ?? 0);
        $headerHeight = intval($this->options['headerHeight'] ?? $this->options['header_height'] ?? 40);
        $rowHeight = intval($this->options['rowHeight'] ?? $this->options['row_height'] ?? 35);
        $pad = intval($this->options['cellPadding'] ?? $this->options['cell_padding'] ?? 10);
        $headerBg = $this->options['headerBg'] ?? $this->options['header_bg'] ?? '#F5F5F5';
        $evenBg = $rowBg[0] ?? $this->options['even_bg'] ?? '#FAFAFA';
        $oddBg = $rowBg[1] ?? $this->options['odd_bg'] ?? '#FFFFFF';
        $fontSize = intval($this->options['fontSize'] ?? $this->options['font_size'] ?? 14);
        $font = $this->font();
        $headerColor = $this->options['headerColor'] ?? $this->options['header_color'] ?? '#333333';
        $rowColor = $this->options['rowColor'] ?? $this->options['row_color'] ?? '#666666';
        $borderColor = $this->options['borderColor'] ?? $this->options['border_color'] ?? '#EEEEEE';

        $width = $this->options['width'] ?? 600;
        if (!is_numeric($width) || intval($width) <= 0) {
            throw new InvalidArgumentException('TableElement width must be a positive number');
        }
        $colWidths = array_map('intval', array_values($colWidths));
        $defaultColW = intval(intval($width) / count($headers));
        if ($colWidths === []) {
            $colWidths = array_fill(0, count($headers), $defaultColW);
        } elseif (count($colWidths) < count($headers)) {
            $colWidths = array_pad($colWidths, count($headers), $defaultColW);
        }

        $totalWidth = array_sum($colWidths);

        // Calculate column X positions
        $colXs = [$x];
        foreach ($colWidths as $i => $w) {
            $colXs[$i + 1] = $colXs[$i] + $w;
        }

        // Draw header background
        $canvas->rectangle($x, $y, $totalWidth, $headerHeight, ['color' => $headerBg, 'filled' => true]);

        // Draw header text
        foreach ($headers as $i => $header) {
            $align = $alignments[$i] ?? 'left';
            $cx = match ($align) {
                'center' => $colXs[$i] + intval($colWidths[$i] / 2),
                'right'  => $colXs[$i] + $colWidths[$i] - $pad,
                default  => $colXs[$i] + $pad,
            };
            $headerText = is_scalar($header) || $header instanceof \Stringable ? (string)$header : '';
            $canvas->text($headerText, $cx, $this->baseline($y, $headerHeight, $fontSize), [
                'size' => $fontSize, 'color' => $headerColor, 'font' => $font, 'align' => $align,
            ]);
        }

        // Draw rows with zebra stripes
        $currentY = $y + $headerHeight;
        foreach ($rows as $ri => $row) {
            $bg = $ri % 2 === 0 ? $evenBg : $oddBg;
            $canvas->rectangle($x, $currentY, $totalWidth, $rowHeight, ['color' => $bg, 'filled' => true]);

            foreach ($row as $ci => $cell) {
                if (!isset($colWidths[$ci])) continue;
                $align = $alignments[$ci] ?? 'left';
                $cx = match ($align) {
                    'center' => $colXs[$ci] + intval($colWidths[$ci] / 2),
                    'right'  => $colXs[$ci] + $colWidths[$ci] - $pad,
                    default  => $colXs[$ci] + $pad,
                };
                $cellText = is_scalar($cell) || $cell instanceof \Stringable ? (string)$cell : '';
                $canvas->text($cellText, $cx, $this->baseline($currentY, $rowHeight, $fontSize), [
                    'size' => $fontSize, 'color' => $rowColor, 'font' => $font, 'align' => $align,
                ]);
            }

            // Draw row bottom border
            $canvas->line($x, $currentY + $rowHeight - 1, $x + $totalWidth - 1, $currentY + $rowHeight - 1, ['color' => $borderColor]);

            $currentY += $rowHeight;
        }
    }

    /** 文本基线：imagettftext 按基线绘制，需下移半个字高才是视觉居中 */
    private function baseline(int $top, int $height, int $fontSize): int
    {
        return $top + intval(($height + $fontSize * 0.72) / 2);
    }
}
