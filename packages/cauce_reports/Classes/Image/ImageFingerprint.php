<?php

declare(strict_types=1);

namespace Cauce\Reports\Image;

final class ImageFingerprint
{
    public static function visual(string $bytes): string
    {
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            return '';
        }
        $sample = imagescale($image, 9, 8, IMG_BILINEAR_FIXED);
        if ($sample === false) {
            return '';
        }
        imagefilter($sample, IMG_FILTER_GRAYSCALE);
        $hash = '';
        for ($y = 0; $y < 8; $y++) {
            $byte = 0;
            for ($x = 0; $x < 8; $x++) {
                $left = imagecolorat($sample, $x, $y) & 0xff;
                $right = imagecolorat($sample, $x + 1, $y) & 0xff;
                $byte = ($byte << 1) | (int)($left > $right);
            }
            $hash .= sprintf('%02x', $byte);
        }
        // Uniform images contain too little structure to support a visual match.
        return in_array($hash, [str_repeat('0', 16), str_repeat('f', 16)], true) ? '' : $hash;
    }

    public static function similar(string $a, string $b): bool
    {
        if (strlen($a) !== 16 || strlen($b) !== 16 || !ctype_xdigit($a . $b)) {
            return false;
        }
        $difference = hex2bin($a) ^ hex2bin($b);
        $bits = 0;
        foreach (unpack('C*', $difference) as $byte) {
            $bits += substr_count(decbin($byte), '1');
        }
        return $bits <= 8;
    }
}
