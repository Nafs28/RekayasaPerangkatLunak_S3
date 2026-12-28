<?php

namespace App\Support;

/**
 * Deterministic visual QR-style SVG matrix generator for Sandbox QRIS preview without external CDNs.
 */
class QrSvgGenerator
{
    public static function toSvgDataUri(string $payload, int $size = 216): string
    {
        $gridSize = 21;
        $hashBytes = hash('sha256', $payload, true);
        $hashHex = bin2hex($hashBytes);

        $cells = [];
        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                if (self::isFinderPattern($r, $c, $gridSize)) {
                    $cells[$r][$c] = self::finderModule($r, $c, $gridSize);
                } elseif ($r === 6 || $c === 6) {
                    $cells[$r][$c] = (($r + $c) % 2 === 0);
                } else {
                    $idx = ($r * $gridSize + $c) % strlen($hashHex);
                    $val = hexdec($hashHex[$idx]);
                    $cells[$r][$c] = (($val + $r * 3 + $c * 5) % 2 === 0);
                }
            }
        }

        $cellSize = 8;
        $pad = 16;
        $viewBox = $gridSize * $cellSize + $pad * 2;
        $rects = '';

        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                if ($cells[$r][$c]) {
                    $x = $pad + $c * $cellSize;
                    $y = $pad + $r * $cellSize;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$cellSize}\" height=\"{$cellSize}\" fill=\"#103d2c\"/>";
                }
            }
        }

        $svg = "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$size}\" height=\"{$size}\" viewBox=\"0 0 {$viewBox} {$viewBox}\">"
            ."<rect width=\"{$viewBox}\" height=\"{$viewBox}\" rx=\"12\" fill=\"#ffffff\"/>"
            .$rects
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private static function isFinderPattern(int $r, int $c, int $n): bool
    {
        return ($r < 7 && $c < 7)
            || ($r < 7 && $c >= $n - 7)
            || ($r >= $n - 7 && $c < 7);
    }

    private static function finderModule(int $r, int $c, int $n): bool
    {
        $lr = $r >= $n - 7 ? $r - ($n - 7) : $r;
        $lc = $c >= $n - 7 ? $c - ($n - 7) : $c;

        if ($lr === 0 || $lr === 6 || $lc === 0 || $lc === 6) {
            return true;
        }
        if ($lr >= 2 && $lr <= 4 && $lc >= 2 && $lc <= 4) {
            return true;
        }

        return false;
    }
}
