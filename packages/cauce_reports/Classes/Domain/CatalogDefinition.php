<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class CatalogDefinition
{
    /**
     * @return list<array{identifier: string, title: string, active: int}>
     */
    public static function territories(): array
    {
        return [
            ['identifier' => 'tambopata', 'title' => 'Tambopata', 'active' => 1],
            ['identifier' => 'manu', 'title' => 'Manu', 'active' => 0],
            ['identifier' => 'tahuamanu', 'title' => 'Tahuamanu', 'active' => 0],
        ];
    }

    /**
     * @return list<array{identifier: string, title: string}>
     */
    public static function departments(): array
    {
        return [
            ['identifier' => 'obras', 'title' => 'Obras'],
            ['identifier' => 'limpieza', 'title' => 'Limpieza'],
            ['identifier' => 'medio_ambiente', 'title' => 'Medio ambiente'],
            ['identifier' => 'servicios_publicos', 'title' => 'Servicios públicos'],
            ['identifier' => 'revision_manual', 'title' => 'Revisión manual'],
        ];
    }

    /**
     * @return list<array{identifier: string, title: string, scope: string, department: string}>
     */
    public static function categories(): array
    {
        return [
            ['identifier' => 'bache', 'title' => 'Bache', 'scope' => 'participacion', 'department' => 'obras'],
            ['identifier' => 'residuos', 'title' => 'Residuos', 'scope' => 'ambos', 'department' => 'limpieza'],
            ['identifier' => 'inundacion', 'title' => 'Inundación', 'scope' => 'ambos', 'department' => 'medio_ambiente'],
            ['identifier' => 'alumbrado', 'title' => 'Alumbrado', 'scope' => 'participacion', 'department' => 'servicios_publicos'],
            ['identifier' => 'senalizacion', 'title' => 'Señalización', 'scope' => 'participacion', 'department' => 'obras'],
            ['identifier' => 'espacio_publico', 'title' => 'Espacio público', 'scope' => 'ambos', 'department' => 'servicios_publicos'],
            ['identifier' => 'otro', 'title' => 'Otro', 'scope' => 'ambos', 'department' => 'revision_manual'],
        ];
    }
}
