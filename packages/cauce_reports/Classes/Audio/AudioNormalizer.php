<?php

declare(strict_types=1);

namespace Cauce\Reports\Audio;

use Cauce\Reports\Service\WorkflowException;
use Symfony\Component\Process\Process;

final class AudioNormalizer
{
    public function wav(mixed $base64, mixed $mime): string
    {
        if (!is_string($base64) || strlen($base64) > 2_666_668 || !is_string($mime)) {
            throw new WorkflowException('invalid_audio');
        }
        $bytes = base64_decode($base64, true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > 2_000_000) {
            throw new WorkflowException('invalid_audio');
        }

        $declared = strtolower(trim(explode(';', $mime, 2)[0]));
        $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $format = match (true) {
            $declared === 'audio/webm' && in_array($detected, ['audio/webm', 'video/webm'], true) => 'matroska',
            $declared === 'audio/ogg' && in_array($detected, ['audio/ogg', 'application/ogg'], true) => 'ogg',
            in_array($declared, ['audio/mp4', 'audio/x-m4a'], true)
                && in_array($detected, ['audio/mp4', 'video/mp4', 'audio/x-m4a'], true) => 'mov',
            in_array($declared, ['audio/wav', 'audio/x-wav'], true)
                && in_array($detected, ['audio/wav', 'audio/x-wav', 'audio/vnd.wave'], true) => 'wav',
            default => throw new WorkflowException('invalid_audio'),
        };

        $process = new Process([
            'ffmpeg', '-nostdin', '-hide_banner', '-loglevel', 'error', '-protocol_whitelist', 'pipe',
            '-f', $format, '-i', 'pipe:0', '-map', '0:a:0', '-vn', '-sn', '-dn',
            '-t', '30.05', '-ac', '1', '-ar', '24000', '-f', 's16le', 'pipe:1',
        ], env: ['CAUCE_META_API_KEY' => false], input: $bytes, timeout: 8);
        try {
            $process->run();
        } catch (\Symfony\Component\Process\Exception\ExceptionInterface) {
            throw new \RuntimeException('audio_conversion_unavailable');
        }
        $pcm = $process->getOutput();
        $length = strlen($pcm);
        if (!$process->isSuccessful() || $length === 0 || $length > 30 * 48_000) {
            if ($process->getExitCode() === 127) {
                throw new \RuntimeException('audio_conversion_unavailable');
            }
            throw new WorkflowException('invalid_audio');
        }
        return 'RIFF' . pack('V', 36 + $length) . 'WAVEfmt '
            . pack('VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16)
            . 'data' . pack('V', $length) . $pcm;
    }
}
