<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use TYPO3\CMS\Core\Site\SiteFinder;

final class PublicCaseLinks
{
    /** @var array<string, string|null> */
    private array $destinations = [];

    public function __construct(
        private readonly EditorialCatalog $catalog,
        private readonly SiteFinder $sites,
    ) {}

    public function caseUrl(string $code): ?string
    {
        $url = $this->destination('participa', 'cauce_public_map', preferInterior: true);
        return $url === null ? null : $url . '#incidencia-' . rawurlencode($code);
    }

    public function communiqueUrl(string $code, int $uid): ?string
    {
        $url = $this->destination('tambopata', 'cauce_tambopata_communiques');
        return $url === null ? null : $url . '#comunicado-' . rawurlencode($code) . '~' . $uid;
    }

    private function destination(string $portal, string $type, bool $preferInterior = false): ?string
    {
        if (array_key_exists($type, $this->destinations)) {
            return $this->destinations[$type];
        }
        $site = $this->sites->getAllSites()[$portal] ?? null;
        if ($site === null) {
            return $this->destinations[$type] = null;
        }
        $root = $site->getRootPageId();
        $pages = array_column($this->catalog->liveRecords('pages', ['doktype' => 1, 'sys_language_uid' => 0]), null, 'uid');
        $blocks = $this->catalog->liveRecords('tt_content', ['CType' => $type, 'colPos' => 0]);
        if ($preferInterior) {
            usort($blocks, static fn (array $a, array $b): int => ((int)$a['pid'] === $root) <=> ((int)$b['pid'] === $root));
        }
        foreach ($blocks as $block) {
            $pid = (int)$block['pid'];
            if (in_array((int)$block['sys_language_uid'], [0, -1], true)
                && self::isAnonymous($block)
                && self::belongsToPublicTree($pages, $pid, $root)
            ) {
                return $this->destinations[$type] = (string)$site->getRouter()->generateUri($pid, type: 'url');
            }
        }
        return $this->destinations[$type] = null;
    }

    private static function belongsToPublicTree(array $pages, int $pid, int $root): bool
    {
        $visited = [];
        while (isset($pages[$pid]) && !isset($visited[$pid]) && self::isAnonymous($pages[$pid])) {
            if ($pid === $root) {
                return true;
            }
            $visited[$pid] = true;
            $pid = (int)$pages[$pid]['pid'];
        }
        return false;
    }

    private static function isAnonymous(array $row): bool
    {
        return in_array(trim((string)$row['fe_group']), ['', '0'], true);
    }
}
