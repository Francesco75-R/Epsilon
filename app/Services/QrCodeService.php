<?php

namespace App\Services;

/**
 * Générateur autonome ISO/IEC 18004 de QR Code (Mode Byte, Niveau L, Versions 1 à 4)
 * Produit du SVG natif et du PNG base64 (via GD) 100 % scannable par html5-qrcode et caméras mobiles.
 */
class QrCodeService
{
    /**
     * Paramètres des versions 1 à 4 en niveau de correction L :
     * [size, totalDataCodewords, ecCodewordsPerBlock, alignmentCenters]
     */
    private const VERSIONS = [
        1 => ['size' => 21, 'data' => 19, 'ec' => 7,  'align' => []],
        2 => ['size' => 25, 'data' => 34, 'ec' => 10, 'align' => [6, 18]],
        3 => ['size' => 29, 'data' => 55, 'ec' => 15, 'align' => [6, 22]],
        4 => ['size' => 33, 'data' => 80, 'ec' => 20, 'align' => [6, 26]],
    ];

    /**
     * Format info bits pour Level L (01) et Mask 0 (000) -> 0x77C4 (111011111000100)
     */
    private const FORMAT_BITS_L_MASK0 = 0x77C4;

    public static function makePayload(string $reference, int $sousCommandeId, string $deliveryCode): string
    {
        // Conserve la compatibilité tout en fournissant un helper dédié au code seul
        return trim($deliveryCode);
    }

    /**
     * Génère les octets bruts PNG d'un QR Code encodant uniquement le texte fourni (le code à 6 chiffres).
     */
    public static function generatePngBinary(string $text, int $scale = 7, int $margin = 3): string
    {
        $matrix = self::encodeMatrix($text);
        $n = count($matrix);
        $totalModules = $n + ($margin * 2);
        $imgSize = $totalModules * $scale;

        $im = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($im, 255, 255, 255);
        $dark = imagecolorallocate($im, 10, 17, 40);

        imagefilledrectangle($im, 0, 0, $imgSize - 1, $imgSize - 1, $white);

        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x1 = ($c + $margin) * $scale;
                    $y1 = ($r + $margin) * $scale;
                    imagefilledrectangle($im, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $dark);
                }
            }
        }

        ob_start();
        imagepng($im);
        $pngData = ob_get_clean();
        imagedestroy($im);

        return (string) $pngData;
    }

    public static function generateSvg(string $text, int $pixelSize = 180, int $margin = 2): string
    {
        $matrix = self::encodeMatrix($text);
        $n = count($matrix);
        $totalModules = $n + ($margin * 2);

        $rects = [];
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x = $c + $margin;
                    $y = $r + $margin;
                    $rects[] = "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\" fill=\"#0A1128\"/>";
                }
            }
        }

        $paths = implode('', $rects);
        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {$totalModules} {$totalModules}" width="{$pixelSize}" height="{$pixelSize}" shape-rendering="crispEdges">
    <rect width="100%" height="100%" fill="#FFFFFF" rx="1.5"/>
    {$paths}
</svg>
SVG;
    }

    public static function generatePngBase64(string $text, int $scale = 6, int $margin = 3): string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return 'data:image/svg+xml;base64,' . base64_encode(self::generateSvg($text));
        }

        $matrix = self::encodeMatrix($text);
        $n = count($matrix);
        $totalModules = $n + ($margin * 2);
        $imgSize = $totalModules * $scale;

        $im = imagecreatetruecolor($imgSize, $imgSize);
        $white = imagecolorallocate($im, 255, 255, 255);
        $dark = imagecolorallocate($im, 10, 17, 40);

        imagefilledrectangle($im, 0, 0, $imgSize - 1, $imgSize - 1, $white);

        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x1 = ($c + $margin) * $scale;
                    $y1 = ($r + $margin) * $scale;
                    imagefilledrectangle($im, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $dark);
                }
            }
        }

        ob_start();
        imagepng($im);
        $pngData = ob_get_clean();
        imagedestroy($im);

        return 'data:image/png;base64,' . base64_encode((string) $pngData);
    }

    /**
     * Construit la matrice 2D du QR Code (0 = blanc, 1 = noir).
     *
     * @return array<int, array<int, int>>
     */
    public static function encodeMatrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text));
        $len = count($bytes);

        $ver = 1;
        foreach (self::VERSIONS as $v => $cfg) {
            if ($len + 2 <= $cfg['data']) {
                $ver = $v;
                break;
            }
        }
        if ($len + 2 > self::VERSIONS[$ver]['data']) {
            $ver = 4;
            $bytes = array_slice($bytes, 0, self::VERSIONS[4]['data'] - 2);
            $len = count($bytes);
        }

        $cfg = self::VERSIONS[$ver];
        $dataCodewords = self::buildDataCodewords($bytes, $cfg['data']);
        $ecCodewords = self::reedSolomonEncode($dataCodewords, $cfg['ec']);
        $allCodewords = array_merge($dataCodewords, $ecCodewords);

        $size = $cfg['size'];
        $matrix = array_fill(0, $size, array_fill(0, $size, 0));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // 1. Finder patterns + séparateurs
        self::placeFinderPattern($matrix, $reserved, 0, 0);
        self::placeFinderPattern($matrix, $reserved, 0, $size - 7);
        self::placeFinderPattern($matrix, $reserved, $size - 7, 0);

        // 2. Alignment patterns
        if (!empty($cfg['align'])) {
            $centers = $cfg['align'];
            foreach ($centers as $r) {
                foreach ($centers as $c) {
                    if (($r === 6 && $c === 6) || ($r === 6 && $c === $size - 7) || ($r === $size - 7 && $c === 6)) {
                        continue;
                    }
                    self::placeAlignmentPattern($matrix, $reserved, $r, $c);
                }
            }
        }

        // 3. Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $bit = ($i % 2 === 0) ? 1 : 0;
            if (!$reserved[6][$i]) {
                $matrix[6][$i] = $bit;
                $reserved[6][$i] = true;
            }
            if (!$reserved[$i][6]) {
                $matrix[$i][6] = $bit;
                $reserved[$i][6] = true;
            }
        }

        // 4. Dark module & réservation des zones Format Info
        $matrix[(4 * $ver) + 9][8] = 1;
        $reserved[(4 * $ver) + 9][8] = true;

        for ($i = 0; $i < 9; $i++) {
            if ($i < $size) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$size - 1 - $i] = true;
            $reserved[$size - 1 - $i][8] = true;
        }

        // 5. Placement des bits de données + masquage Mask 0 ((r + c) % 2 === 0)
        $bits = [];
        foreach ($allCodewords as $cw) {
            for ($b = 7; $b >= 0; $b--) {
                $bits[] = ($cw >> $b) & 1;
            }
        }

        $bitIdx = 0;
        $totalBits = count($bits);
        $up = true;

        for ($col = $size - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($i = 0; $i < $size; $i++) {
                $r = $up ? ($size - 1 - $i) : $i;
                for ($dc = 0; $dc < 2; $dc++) {
                    $c = $col - $dc;
                    if (!$reserved[$r][$c]) {
                        $bit = ($bitIdx < $totalBits) ? $bits[$bitIdx++] : 0;
                        if ((($r + $c) % 2) === 0) {
                            $bit ^= 1;
                        }
                        $matrix[$r][$c] = $bit;
                    }
                }
            }
            $up = !$up;
        }

        // 6. Placement Format Info (Level L, Mask 0)
        self::placeFormatInfo($matrix, $size, self::FORMAT_BITS_L_MASK0);

        return $matrix;
    }

    private static function buildDataCodewords(array $bytes, int $capacity): array
    {
        $bits = [];
        // Mode indicator Byte = 0100
        array_push($bits, 0, 1, 0, 0);
        // Character count (8 bits for versions 1-9)
        $len = count($bytes);
        for ($b = 7; $b >= 0; $b--) {
            $bits[] = ($len >> $b) & 1;
        }
        foreach ($bytes as $byte) {
            for ($b = 7; $b >= 0; $b--) {
                $bits[] = ($byte >> $b) & 1;
            }
        }

        $maxBits = $capacity * 8;
        for ($i = 0; $i < 4 && count($bits) < $maxBits; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $codewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $capacity) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        return $codewords;
    }

    private static function reedSolomonEncode(array $data, int $ecCount): array
    {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        $gfMul = static function (int $a, int $b) use ($exp, $log): int {
            if ($a === 0 || $b === 0) {
                return 0;
            }
            return $exp[$log[$a] + $log[$b]];
        };

        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $root = $exp[$i];
            for ($j = 0; $j < count($gen); $j++) {
                $next[$j] ^= $gen[$j];
                $next[$j + 1] ^= $gfMul($gen[$j], $root);
            }
            $gen = $next;
        }

        $rem = array_fill(0, $ecCount, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            if ($factor !== 0) {
                for ($j = 0; $j < $ecCount; $j++) {
                    $rem[$j] ^= $gfMul($gen[$j + 1], $factor);
                }
            }
        }

        return $rem;
    }

    private static function placeFinderPattern(array &$matrix, array &$reserved, int $row, int $col): void
    {
        $size = count($matrix);
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $r = $row + $dr;
                $c = $col + $dc;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    continue;
                }
                if ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6) {
                    if ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4)) {
                        $matrix[$r][$c] = 1;
                    } else {
                        $matrix[$r][$c] = 0;
                    }
                } else {
                    $matrix[$r][$c] = 0;
                }
                $reserved[$r][$c] = true;
            }
        }
    }

    private static function placeAlignmentPattern(array &$matrix, array &$reserved, int $centerR, int $centerC): void
    {
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $r = $centerR + $dr;
                $c = $centerC + $dc;
                $matrix[$r][$c] = (abs($dr) === 2 || abs($dc) === 2 || ($dr === 0 && $dc === 0)) ? 1 : 0;
                $reserved[$r][$c] = true;
            }
        }
    }

    private static function placeFormatInfo(array &$matrix, int $size, int $formatBits): void
    {
        for ($i = 0; $i < 15; $i++) {
            $bit = ($formatBits >> $i) & 1;

            // Autour du finder haut-gauche
            if ($i < 6) {
                $matrix[$i][8] = $bit;
            } elseif ($i === 6) {
                $matrix[7][8] = $bit;
            } elseif ($i === 7) {
                $matrix[8][8] = $bit;
            } elseif ($i === 8) {
                $matrix[8][7] = $bit;
            } else {
                $matrix[8][14 - $i] = $bit;
            }

            // Bas-gauche & haut-droite
            if ($i < 8) {
                $matrix[8][$size - 1 - $i] = $bit;
            } else {
                $matrix[$size - 15 + $i][8] = $bit;
            }
        }
    }
}
