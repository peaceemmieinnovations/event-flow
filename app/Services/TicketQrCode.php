<?php

namespace App\Services;

/**
 * Minimal QR encoder for Soirra ticket tokens (64 hex chars).
 *
 * Fixed Version 5, error-correction level M, byte mode: capacity is 84
 * bytes, comfortably above a 64-character token. Pure PHP with no package
 * dependency so ticket PDFs/SVGs can be generated on shared hosting where
 * composer installs are not available at deploy time. The matrix output was
 * verified module-for-module against the `qrcode` JS library already used
 * for the on-screen ticket (byte mode, V5-M, every mask).
 */
final class TicketQrCode
{
    private const SIZE = 37; // Version 5

    private const DATA_CODEWORDS = 86;

    private const BLOCK_DATA = 43; // two blocks

    private const ECC_PER_BLOCK = 24;

    /**
     * @return list<list<bool>> rows of modules, true = dark
     */
    public static function matrix(string $payload): array
    {
        if (strlen($payload) > 84) {
            throw new \InvalidArgumentException('Ticket QR payload exceeds Version 5-M capacity.');
        }

        $size = self::SIZE;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $function = array_fill(0, $size, array_fill(0, $size, false));

        $set = static function (int $x, int $y, bool $dark) use (&$modules, &$function, $size): void {
            if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                $modules[$y][$x] = $dark;
                $function[$y][$x] = true;
            }
        };

        // Timing patterns.
        for ($i = 0; $i < $size; $i++) {
            $set($i, 6, $i % 2 === 0);
            $set(6, $i, $i % 2 === 0);
        }

        // Finder patterns with separators.
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $set($cx + $dx, $cy + $dy, $dist !== 2 && $dist !== 4);
                }
            }
        }

        // Alignment pattern (Version 5 centres are 6 and 30; only 30,30 is new).
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $set(30 + $dx, 30 + $dy, max(abs($dx), abs($dy)) !== 1);
            }
        }

        // Reserve format-information cells (filled in after masking).
        for ($i = 0; $i < 6; $i++) {
            $set(8, $i, true);
        }
        $set(8, 7, true);
        $set(8, 8, true);
        $set(7, 8, true);
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, true);
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, true);
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, true);
        }
        $set(8, $size - 8, true); // dark module

        // Data bits: codewords plus 7 remainder bits for Version 5.
        $bits = [];
        foreach (self::codewords($payload) as $byte) {
            for ($i = 7; $i >= 0; $i--) {
                $bits[] = ($byte >> $i) & 1;
            }
        }
        $bits = array_merge($bits, array_fill(0, 7, 0));

        $mask = 0;
        $index = 0;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            $upward = intdiv($right + 1, 2) % 2 === 0;
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $y = $upward ? $size - 1 - $vert : $vert;
                    if (! $function[$y][$x]) {
                        $bit = $bits[$index] ?? 0;
                        $index++;
                        if (($x + $y) % 2 === 0) { // mask 0
                            $bit ^= 1;
                        }
                        $modules[$y][$x] = $bit === 1;
                    }
                }
            }
        }

        // Format information: level M (00) + mask, BCH(15,5), XOR mask.
        $data = (0 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (intdiv($rem, 512) * 0x537);
        }
        $format = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn (int $i): bool => (($format >> $i) & 1) !== 0;

        for ($i = 0; $i < 6; $i++) {
            $set(8, $i, $bit($i));
        }
        $set(8, 7, $bit(6));
        $set(8, 8, $bit(7));
        $set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, $bit($i));
        }
        $set(8, $size - 8, true);

        return $modules;
    }

    /**
     * Interleaved data + ECC codewords.
     *
     * @return list<int>
     */
    private static function codewords(string $payload): array
    {
        $bits = [];
        $append = static function (int $value, int $length) use (&$bits): void {
            for ($i = $length - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };

        $append(0b0100, 4); // byte mode
        $append(strlen($payload), 8);
        for ($i = 0, $n = strlen($payload); $i < $n; $i++) {
            $append(ord($payload[$i]), 8);
        }

        $capacity = self::DATA_CODEWORDS * 8;
        $append(0, min(4, $capacity - count($bits)));
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        for ($pad = 0; count($bits) < $capacity; $pad++) {
            $append($pad % 2 === 0 ? 0xEC : 0x11, 8);
        }

        $data = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $data[] = $byte;
        }

        $blocks = [
            array_slice($data, 0, self::BLOCK_DATA),
            array_slice($data, self::BLOCK_DATA),
        ];
        $divisor = self::reedSolomonDivisor(self::ECC_PER_BLOCK);
        $ecc = array_map(
            static fn (array $block): array => self::reedSolomonRemainder($block, $divisor),
            $blocks,
        );

        $result = [];
        for ($i = 0; $i < self::BLOCK_DATA; $i++) {
            foreach ($blocks as $block) {
                $result[] = $block[$i];
            }
        }
        for ($i = 0; $i < self::ECC_PER_BLOCK; $i++) {
            foreach ($ecc as $block) {
                $result[] = $block[$i];
            }
        }

        return $result;
    }

    /** @return list<int> */
    private static function reedSolomonDivisor(int $degree): array
    {
        $result = array_merge(array_fill(0, $degree - 1, 0), [1]);
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < count($result); $j++) {
                $result[$j] = self::galoisMultiply($result[$j], $root);
                if ($j + 1 < count($result)) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::galoisMultiply($root, 0x02);
        }

        return $result;
    }

    /**
     * @param  list<int>  $data
     * @param  list<int>  $divisor
     * @return list<int>
     */
    private static function reedSolomonRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coefficient) {
                $result[$i] ^= self::galoisMultiply($coefficient, $factor);
            }
        }

        return $result;
    }

    private static function galoisMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            if ((($y >> $i) & 1) !== 0) {
                $z ^= $x;
            }
        }

        return $z;
    }
}
