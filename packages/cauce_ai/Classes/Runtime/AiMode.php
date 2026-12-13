<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

final class AiMode
{
    public function __construct()
    {
        if (defined('PHPUNIT_COMPOSER_INSTALL')) {
            return;
        }
        $root = dirname(__DIR__, 4);
        if (class_exists(\TYPO3\CMS\Core\Core\Environment::class)) {
            try {
                $project = \TYPO3\CMS\Core\Core\Environment::getProjectPath();
                if ($project !== '') {
                    $root = $project;
                }
            } catch (\Throwable) {
                // El arranque de TYPO3 todavía no fijó la ruta. Sirve la del paquete.
            }
        }
        EnvFile::loadMissing($root . '/.env');
    }

    public function isLive(): bool
    {
        return $this->name() === 'live';
    }

    public function hasKey(): bool
    {
        return $this->key() !== '';
    }

    public function key(): string
    {
        $key = getenv('CAUCE_META_API_KEY');
        return is_string($key) ? trim($key) : '';
    }

    public function dailyLimit(): int
    {
        $value = getenv('CAUCE_AI_DAILY_LIMIT');
        if (is_string($value) && ctype_digit($value) && (int)$value > 0) {
            return (int)$value;
        }
        return 200;
    }

    public function name(): string
    {
        $mode = getenv('CAUCE_AI_MODE');
        if ($mode === 'live') {
            return 'live';
        }
        try {
            $context = \TYPO3\CMS\Core\Core\Environment::getContext();
            if ($context->isProduction()) {
                return 'disabled';
            }
        } catch (\Throwable) {
            // Standalone unit tests run without TYPO3's environment.
        }
        return $mode === 'simulated' || (defined('PHPUNIT_COMPOSER_INSTALL') && $mode === false) ? 'simulated' : 'disabled';
    }
}
