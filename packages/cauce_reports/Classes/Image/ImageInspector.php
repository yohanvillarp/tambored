<?php

declare(strict_types=1);

namespace Cauce\Reports\Image;

final class ImageInspector
{
    private const MAX_BYTES = 5_000_000;
    private const MAX_EDGE = 1280;

    /**
     * @return array{bytes: string, sha256: string, mime: string}
     */
    public function reencode(string $base64): array
    {
        $binary = base64_decode($base64, true);
        if ($binary === false || $binary === '') {
            throw new ImageRejected('invalid_image');
        }
        if (strlen($binary) > self::MAX_BYTES) {
            throw new ImageRejected('invalid_image');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($binary);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new ImageRejected('invalid_image');
        }
        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            throw new ImageRejected('invalid_image');
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_EDGE / max($width, $height));
        $targetWidth = max(1, (int)round($width * $scale));
        $targetHeight = max(1, (int)round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        $white = imagecolorallocate($target, 255, 255, 255);
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, $white);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        ob_start();
        imagejpeg($target, null, 85);
        $jpeg = ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);
        if (!is_string($jpeg) || $jpeg === '') {
            throw new ImageRejected('invalid_image');
        }
        return [
            'bytes' => $jpeg,
            'sha256' => hash('sha256', $jpeg),
            'mime' => 'image/jpeg',
        ];
    }
}
