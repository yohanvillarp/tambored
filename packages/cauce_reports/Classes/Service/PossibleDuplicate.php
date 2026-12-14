<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

final class PossibleDuplicate extends \RuntimeException
{
    public function __construct(public readonly string $confirmation)
    {
        parent::__construct('possible_duplicate');
    }
}
