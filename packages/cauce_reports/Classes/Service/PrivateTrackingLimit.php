<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Locking\LockFactory;

final class PrivateTrackingLimit
{
    public function __construct(
        private readonly LockFactory $locks,
        #[Autowire(service: 'cache.hash')]
        private readonly FrontendInterface $cache,
    ) {}

    public function consume(string $address, string $purpose = 'receipt', int $maxAttempts = 35): bool
    {
        $key = 'cauce_receipt_' . hash_hmac('sha256', $purpose . '/' . $address . '/' . intdiv(time(), 60), $GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey']);
        $lock = $this->locks->createLocker($key);
        if (!$lock->acquire()) {
            return false;
        }
        try {
            $attempts = (int)$this->cache->get($key);
            if ($attempts >= $maxAttempts) {
                return false;
            }
            $this->cache->set($key, $attempts + 1, [], 65);
            return true;
        } finally {
            $lock->release();
        }
    }
}
