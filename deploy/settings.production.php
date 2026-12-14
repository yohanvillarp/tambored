<?php

declare(strict_types=1);

$encryptionKey = (string)getenv('TYPO3_ENCRYPTION_KEY');
$dbPassword = (string)getenv('TYPO3_DB_PASSWORD');
if (strlen($encryptionKey) < 32 || $dbPassword === '') {
    throw new RuntimeException('Falta configurar el entorno privado de TYPO3.');
}

$proxyHost = 'caddy';
$proxyIp = gethostbyname($proxyHost);
if (!filter_var($proxyIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
    $proxyIp = '';
}
$mailDsn = (string)getenv('TYPO3_MAIL_DSN');
$mailFrom = (string)getenv('TYPO3_MAIL_FROM');
$mailEnabled = (str_starts_with($mailDsn, 'smtps://') || str_starts_with($mailDsn, 'smtp://')
    && preg_match('/[?&]require_tls=true(?:&|$)/D', $mailDsn))
    && filter_var($mailFrom, FILTER_VALIDATE_EMAIL);

return [
    'DB' => ['Connections' => ['Default' => [
        'charset' => 'utf8mb4',
        'dbname' => getenv('TYPO3_DB_NAME') ?: 'cauce',
        'driver' => 'mysqli',
        'host' => 'db',
        'password' => $dbPassword,
        'port' => 3306,
        'user' => getenv('TYPO3_DB_USER') ?: 'cauce',
    ]]],
    'SYS' => [
        'encryptionKey' => $encryptionKey,
        'displayErrors' => 0,
        'devIPmask' => '',
        'trustedHostsPattern' => '(?:(?:tambopata|participa|transparencia|servicios|turismo|ambiente)\\.)?cauce\\.nikelyh\\.com',
        'reverseProxyIP' => $proxyIp,
        'reverseProxyHeaderMultiValue' => 'last',
    ],
    'BE' => [
        'debug' => false,
        'lockSSL' => true,
        'passwordReset' => (bool)$mailEnabled,
        'passwordResetForAdmins' => false,
    ],
    'FE' => ['debug' => false],
    'GFX' => ['webp_quality' => 74],
    'MAIL' => $mailEnabled ? [
        'transport' => 'dsn', 'dsn' => $mailDsn, 'defaultMailFromAddress' => $mailFrom, 'defaultMailFromName' => 'Cauce',
    ] : ['transport' => 'null'],
];
