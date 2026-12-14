<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class DocumentaryCleanup
{
    public const CODE = 'CAU-20250801-DOC001';
    public const TITLE = 'Limpieza de residuos en un espacio público de Pariaman';
    public const DESCRIPTION = 'Pariaman, Indonesia · 1 de agosto de 2025. La campaña comunitaria retiró los residuos dispersos junto al sendero. Las fotografías del estudio muestran el mismo lugar antes e inmediatamente después de la limpieza.';
    public const CREDIT = [
        'label' => 'Riyanto y colaboradores · Figuras 7 y 8 · Pariaman, Indonesia',
        'url' => 'https://journal.foundae.com/index.php/smartsoc/article/download/955/566/5878#page=7',
        'license' => 'CC BY-SA 4.0',
        'licenseUrl' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'changes' => 'Fotografías extraídas del PDF y recodificadas para su publicación.',
    ];
}
