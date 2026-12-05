<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

use TYPO3\CMS\Core\Core\Environment;

final class GeneratedImages
{
    private const TTL = 86_400;
    private const MAX_ENCODED_BYTES = 12_000_000;

    public function __construct(private readonly ?string $directory = null) {}

    public function store(string $base64): string
    {
        $bytes = strlen($base64) <= self::MAX_ENCODED_BYTES ? base64_decode($base64, true) : false;
        $size = $bytes === false ? false : @getimagesizefromstring($bytes);
        if ($size === false || $size[0] * $size[1] > 16_000_000
            || !in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new \RuntimeException('invalid_generated_image');
        }
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw new \RuntimeException('invalid_generated_image');
        }
        $scale = min(1, 1280 / max($size[0], $size[1]));
        $canvas = imagecreatetruecolor(max(1, (int)round($size[0] * $scale)), max(1, (int)round($size[1] * $scale)));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $size[0], $size[1]);

        $directory = $this->storagePath();
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new \RuntimeException('generated_image_storage_failed');
        }
        $now = time();
        foreach (glob($directory . '/*.jpg') ?: [] as $file) {
            $written = @filemtime($file);
            if ($written !== false && $written < $now - self::TTL) {
                @unlink($file);
            }
        }
        $temporary = tempnam($directory, 'postcard-');
        if ($temporary === false) {
            throw new \RuntimeException('generated_image_storage_failed');
        }
        try {
            if (!imagejpeg($canvas, $temporary, 85)) {
                throw new \RuntimeException('generated_image_storage_failed');
            }
            $asset = hash_file('sha256', $temporary);
            if ($asset === false || !rename($temporary, $directory . '/' . $asset . '.jpg')) {
                throw new \RuntimeException('generated_image_storage_failed');
            }
            return $asset;
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    public function read(string $asset): ?string
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $asset)) {
            return null;
        }
        $file = $this->storagePath() . '/' . $asset . '.jpg';
        $written = @filemtime($file);
        if ($written === false || $written < time() - self::TTL) {
            return null;
        }
        $bytes = @file_get_contents($file);
        return $bytes === false ? null : $bytes;
    }

    private function storagePath(): string
    {
        return $this->directory ?? Environment::getVarPath() . '/cauce-postcards';
    }
}
