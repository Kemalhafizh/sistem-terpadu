<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG generator (Byte mode, Error Correction Level M, Versions 1..10).
 * Produces offline, zero-dependency inline SVGs suitable for DomPDF and HTML documents without
 * leaking verification URLs to third-party QR services.
 */
final class QrCodeSvg
{
    /**
     * Error Correction Level M specification per version (1..10):
     * [maxBytes, totalDataCodewords, ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data, alignmentCenters]
     *
     * @var array<int, array{0:int, 1:int, 2:int, 3:int, 4:int, 5:int, 6:int, 7:list<int>}>
     */
    private const VERSION_SPEC_M = [
        1 => [14, 16, 10, 1, 16, 0, 0, []],
        2 => [26, 28, 16, 1, 28, 0, 0, [6, 18]],
        3 => [42, 44, 26, 1, 44, 0, 0, [6, 22]],
        4 => [62, 64, 18, 2, 32, 0, 0, [6, 26]],
        5 => [84, 86, 24, 2, 43, 0, 0, [6, 30]],
        6 => [106, 108, 16, 4, 27, 0, 0, [6, 34]],
        7 => [122, 124, 18, 4, 31, 0, 0, [6, 22, 38]],
        8 => [152, 154, 22, 2, 38, 2, 39, [6, 24, 42]],
        9 => [180, 182, 22, 3, 36, 2, 37, [6, 26, 46]],
        10 => [213, 216, 26, 4, 43, 1, 44, [6, 28, 50]],
    ];

    /**
     * Render a scannable QR code as a standalone SVG string.
     */
    public static function svg(string $payload, int $pixelSize = 128, int $quietZone = 4): string
    {
        $matrix = self::encodeMatrix($payload);
        $size = count($matrix);
        $viewBox = $size + ($quietZone * 2);

        $paths = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $px = $x + $quietZone;
                    $py = $y + $quietZone;
                    $paths[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        $d = implode('', $paths);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$pixelSize.'" height="'.$pixelSize.'" viewBox="0 0 '.$viewBox.' '.$viewBox.'" shape-rendering="crispEdges">'
            .'<rect width="'.$viewBox.'" height="'.$viewBox.'" fill="#ffffff"/>'
            .'<path d="'.$d.'" fill="#0f172a"/>'
            .'</svg>';
    }

    /**
     * Render a base64 SVG data URI compatible with DomPDF <img> tags.
     */
    public static function dataUri(string $payload, int $pixelSize = 128, int $quietZone = 4): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($payload, $pixelSize, $quietZone));
    }

    /**
     * Encode UTF-8/ASCII payload into a square QR module matrix (0 = light, 1 = dark).
     *
     * @return list<list<int>>
     */
    public static function encodeMatrix(string $payload): array
    {
        $bytes = array_values(unpack('C*', $payload) ?: []);
        $byteLen = count($bytes);

        $version = null;
        foreach (self::VERSION_SPEC_M as $v => $spec) {
            if ($byteLen <= $spec[0]) {
                $version = $v;
                break;
            }
        }

        if ($version === null) {
            throw new InvalidArgumentException('QR payload exceeds supported Version 10-M byte capacity (213 bytes).');
        }

        [, $totalDataCw, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data, $alignCenters] = self::VERSION_SPEC_M[$version];

        $dataCodewords = self::buildDataCodewords($bytes, $version, $totalDataCw);
        $finalCodewords = self::interleaveWithEcc($dataCodewords, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data);

        $size = 17 + (4 * $version);
        $modules = array_fill(0, $size, array_fill(0, $size, 0));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFunctionPatterns($modules, $isFunction, $version, $size, $alignCenters);
        self::drawCodewords($modules, $isFunction, $finalCodewords, $size);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestModules = $modules;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $modules;
            self::applyMask($candidate, $isFunction, $mask, $size);
            self::drawFormatBits($candidate, $mask, $size);
            $penalty = self::penaltyScore($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestModules = $candidate;
            }
        }

        // Re-ensure format bits are present on best matrix
        self::drawFormatBits($bestModules, $bestMask, $size);

        return $bestModules;
    }

    /**
     * @param  list<int>  $bytes
     * @return list<int>
     */
    private static function buildDataCodewords(array $bytes, int $version, int $totalDataCw): array
    {
        $bits = [];
        // Byte mode indicator: 0100
        self::appendBits($bits, 0b0100, 4);

        // Character count indicator: 8 bits for versions 1..9, 16 bits for version 10+
        $countBits = $version <= 9 ? 8 : 16;
        self::appendBits($bits, count($bytes), $countBits);

        foreach ($bytes as $b) {
            self::appendBits($bits, $b, 8);
        }

        $capacityBits = $totalDataCw * 8;
        $terminatorLen = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminatorLen);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $codewords[] = $byte;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $totalDataCw) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        return $codewords;
    }

    /**
     * @param  list<int>  $bits
     */
    private static function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    /**
     * @param  list<int>  $dataCodewords
     * @return list<int>
     */
    private static function interleaveWithEcc(
        array $dataCodewords,
        int $ecPerBlock,
        int $g1Blocks,
        int $g1Data,
        int $g2Blocks,
        int $g2Data,
    ): array {
        $generator = self::reedSolomonGenerator($ecPerBlock);
        $dataBlocks = [];
        $eccBlocks = [];
        $offset = 0;

        for ($b = 0; $b < $g1Blocks; $b++) {
            $block = array_slice($dataCodewords, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $block;
            $eccBlocks[] = self::reedSolomonRemainder($block, $generator);
        }

        for ($b = 0; $b < $g2Blocks; $b++) {
            $block = array_slice($dataCodewords, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $block;
            $eccBlocks[] = self::reedSolomonRemainder($block, $generator);
        }

        $result = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($eccBlocks as $ecc) {
                $result[] = $ecc[$i];
            }
        }

        return $result;
    }

    /**
     * @return list<int>
     */
    private static function reedSolomonGenerator(int $degree): array
    {
        $poly = [1];
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            foreach ($poly as $j => $coeff) {
                $next[$j] ^= $coeff;
                $next[$j + 1] ^= self::gfMul($coeff, $root);
            }
            $poly = $next;
            $root = self::gfMul($root, 0x02);
        }

        // Drop leading 1
        array_shift($poly);

        return $poly;
    }

    /**
     * @param  list<int>  $data
     * @param  list<int>  $generator
     * @return list<int>
     */
    private static function reedSolomonRemainder(array $data, array $generator): array
    {
        $rem = array_fill(0, count($generator), 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            foreach ($generator as $i => $coeff) {
                $rem[$i] ^= self::gfMul($coeff, $factor);
            }
        }

        return $rem;
    }

    private static function gfMul(int $a, int $b): int
    {
        $res = 0;
        for ($i = 7; $i >= 0; $i--) {
            $res = ($res << 1) ^ ((($res >> 7) & 1) * 0x11D);
            $res ^= (($b >> $i) & 1) * $a;
        }

        return $res;
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     * @param  list<int>  $alignCenters
     */
    private static function drawFunctionPatterns(
        array &$modules,
        array &$isFunction,
        int $version,
        int $size,
        array $alignCenters,
    ): void {
        // Timing patterns
        for ($i = 0; $i < $size; $i++) {
            self::setFunctionModule($modules, $isFunction, 6, $i, $i % 2 === 0 ? 1 : 0);
            self::setFunctionModule($modules, $isFunction, $i, 6, $i % 2 === 0 ? 1 : 0);
        }

        // Three finder patterns + separators
        self::drawFinderPattern($modules, $isFunction, 3, 3, $size);
        self::drawFinderPattern($modules, $isFunction, $size - 4, 3, $size);
        self::drawFinderPattern($modules, $isFunction, 3, $size - 4, $size);

        // Alignment patterns
        $numAlign = count($alignCenters);
        for ($i = 0; $i < $numAlign; $i++) {
            for ($j = 0; $j < $numAlign; $j++) {
                $isCorner = ($i === 0 && $j === 0)
                    || ($i === 0 && $j === $numAlign - 1)
                    || ($i === $numAlign - 1 && $j === 0);
                if (! $isCorner) {
                    self::drawAlignmentPattern($modules, $isFunction, $alignCenters[$i], $alignCenters[$j]);
                }
            }
        }

        // Reserve format info areas (will be populated per mask)
        self::drawFormatBits($modules, 0, $size, $isFunction);

        // Version info for Version >= 7
        if ($version >= 7) {
            self::drawVersionBits($modules, $isFunction, $version, $size);
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function setFunctionModule(array &$modules, array &$isFunction, int $x, int $y, int $dark): void
    {
        $modules[$y][$x] = $dark;
        $isFunction[$y][$x] = true;
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawFinderPattern(array &$modules, array &$isFunction, int $cx, int $cy, int $size): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                    $dist = max(abs($dx), abs($dy));
                    $dark = ($dist !== 2 && $dist !== 4) ? 1 : 0;
                    self::setFunctionModule($modules, $isFunction, $x, $y, $dark);
                }
            }
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawAlignmentPattern(array &$modules, array &$isFunction, int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $dark = max(abs($dx), abs($dy)) !== 1 ? 1 : 0;
                self::setFunctionModule($modules, $isFunction, $cx + $dx, $cy + $dy, $dark);
            }
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>|null  $isFunction
     */
    private static function drawFormatBits(array &$modules, int $mask, int $size, ?array &$isFunction = null): void
    {
        // Level M format indicator bits = 00
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;

        $put = static function (int $x, int $y, int $val) use (&$modules, &$isFunction): void {
            $modules[$y][$x] = $val;
            if ($isFunction !== null) {
                $isFunction[$y][$x] = true;
            }
        };

        for ($i = 0; $i <= 5; $i++) {
            $put(8, $i, ($bits >> $i) & 1);
        }
        $put(8, 7, ($bits >> 6) & 1);
        $put(8, 8, ($bits >> 7) & 1);
        $put(7, 8, ($bits >> 8) & 1);
        for ($i = 9; $i < 15; $i++) {
            $put(14 - $i, 8, ($bits >> $i) & 1);
        }

        for ($i = 0; $i < 8; $i++) {
            $put($size - 1 - $i, 8, ($bits >> $i) & 1);
        }
        for ($i = 8; $i < 15; $i++) {
            $put(8, $size - 15 + $i, ($bits >> $i) & 1);
        }
        // Dark module always at (8, size - 8)
        $put(8, $size - 8, 1);
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function drawVersionBits(array &$modules, array &$isFunction, int $version, int $size): void
    {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
        }
        $bits = ($version << 12) | $rem;

        for ($i = 0; $i < 18; $i++) {
            $bit = ($bits >> $i) & 1;
            $a = $size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            self::setFunctionModule($modules, $isFunction, $a, $b, $bit);
            self::setFunctionModule($modules, $isFunction, $b, $a, $bit);
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     * @param  list<int>  $codewords
     */
    private static function drawCodewords(array &$modules, array &$isFunction, array $codewords, int $size): void
    {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? ($size - 1 - $vert) : $vert;
                    if (! $isFunction[$y][$x] && $bitIdx < $totalBits) {
                        $modules[$y][$x] = ($codewords[$bitIdx >> 3] >> (7 - ($bitIdx & 7))) & 1;
                        $bitIdx++;
                    }
                }
            }
        }
    }

    /**
     * @param  list<list<int>>  $modules
     * @param  list<list<bool>>  $isFunction
     */
    private static function applyMask(array &$modules, array $isFunction, int $mask, int $size): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => (($x * $y) % 2 + ($x * $y) % 3) === 0,
                    6 => ((($x * $y) % 2 + ($x * $y) % 3) % 2) === 0,
                    default => ((($x + $y) % 2 + ($x * $y) % 3) % 2) === 0,
                };
                if ($invert) {
                    $modules[$y][$x] ^= 1;
                }
            }
        }
    }

    /**
     * @param  list<list<int>>  $modules
     */
    private static function penaltyScore(array $modules, int $size): int
    {
        $penalty = 0;

        // Horizontal and vertical runs of >= 5 identical modules
        for ($y = 0; $y < $size; $y++) {
            $runColor = $modules[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        for ($x = 0; $x < $size; $x++) {
            $runColor = $modules[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($modules[$y][$x] === $runColor) {
                    $runLen++;
                    if ($runLen === 5) {
                        $penalty += 3;
                    } elseif ($runLen > 5) {
                        $penalty++;
                    }
                } else {
                    $runColor = $modules[$y][$x];
                    $runLen = 1;
                }
            }
        }

        // 2x2 blocks of same color
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $modules[$y][$x];
                if ($c === $modules[$y][$x + 1] && $c === $modules[$y + 1][$x] && $c === $modules[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        // Dark/light balance penalty
        $dark = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $dark += $modules[$y][$x];
            }
        }
        $total = $size * $size;
        $k = intdiv(abs(($dark * 20) - ($total * 10)) + $total - 1, $total) - 1;
        if ($k > 0) {
            $penalty += $k * 10;
        }

        return $penalty;
    }
}
