<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Backend\TrustedBackendUser;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class RecordWriter
{
    public function __construct(private readonly TrustedBackendUser $backendUser) {}

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     * @return array<string, int>
     */
    public function insert(array $data): array
    {
        $this->backendUser->authenticate();
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $dataHandler->errorLog));
        }
        $map = [];
        foreach ($dataHandler->substNEWwithIDs as $placeholder => $uid) {
            $map[(string)$placeholder] = (int)$uid;
        }
        return $map;
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $data
     */
    public function update(array $data): void
    {
        $this->backendUser->authenticate();
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($data, []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $dataHandler->errorLog));
        }
    }
}
