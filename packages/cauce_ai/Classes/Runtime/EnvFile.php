<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

/**
 * Completa variables vacías desde el .env del proyecto.
 * Una variable que ya trae el proceso no se pisa.
 */
final class EnvFile
{
    private const NAMES = ['CAUCE_AI_MODE', 'CAUCE_META_API_KEY', 'CAUCE_AI_DAILY_LIMIT', 'CAUCE_EDITORIAL_AI_MODE', 'CAUCE_OPENAI_API_KEY', 'CAUCE_OPENAI_MODEL', 'CAUCE_OPENAI_DAILY_REQUESTS', 'CAUCE_PUBLIC_ASSIST_MODE'];

    public static function loadMissing(string $path): void
    {
        if (!is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $separator = strpos($line, '=');
            if ($separator === false) {
                continue;
            }
            $name = trim(substr($line, 0, $separator));
            if (!in_array($name, self::NAMES, true)) {
                continue;
            }
            $current = getenv($name);
            if (is_string($current) && $current !== '') {
                continue;
            }
            $value = trim(substr($line, $separator + 1));
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"'))
                || (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }
            if ($value === '') {
                continue;
            }
            putenv($name . '=' . $value);
        }
    }
}
