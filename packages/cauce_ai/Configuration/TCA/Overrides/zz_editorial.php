<?php

declare(strict_types=1);

foreach (\Cauce\Ai\Editorial\EditorialProfile::FIELDS as $table => $fields) {
    foreach ($fields as $field) {
        if (isset($GLOBALS['TCA'][$table]['columns'][$field]['config'])) {
            $GLOBALS['TCA'][$table]['columns'][$field]['config']['fieldControl']['cauceEditorial'] = [
                'renderType' => 'cauceEditorial',
            ];
        }
    }
}
