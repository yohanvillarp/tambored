<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\ViewHelpers;

use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\Resource\FileInterface;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/** Fit an aspect ratio inside the editor's crop, using its focus area when set. */
final class PhotoCropViewHelper extends AbstractViewHelper
{
    public function initializeArguments(): void
    {
        $this->registerArgument('image', FileInterface::class, 'FAL image', true);
        $this->registerArgument('ratio', 'float', 'Width divided by height', true);
    }

    public function render(): array
    {
        /** @var FileInterface $image */
        $image = $this->arguments['image'];
        $originalWidth = (int)$image->getProperty('width');
        $originalHeight = (int)$image->getProperty('height');
        if ($originalWidth <= 0 || $originalHeight <= 0) {
            return [];
        }

        $variants = CropVariantCollection::create($image->hasProperty('crop') ? (string)$image->getProperty('crop') : '');
        $crop = $variants->getCropArea();
        $focus = $variants->getFocusArea();
        $ratio = (float)$this->arguments['ratio'] * $originalHeight / $originalWidth;
        $width = min($crop->getWidth(), $crop->getHeight() * $ratio);
        $height = min($crop->getHeight(), $crop->getWidth() / $ratio);
        $left = $crop->getOffsetLeft();
        $top = $crop->getOffsetTop();
        $centerX = $focus->isEmpty() ? $left + $crop->getWidth() / 2 : $focus->getOffsetLeft() + $focus->getWidth() / 2;
        $centerY = $focus->isEmpty() ? $top + $crop->getHeight() / 2 : $focus->getOffsetTop() + $focus->getHeight() / 2;

        return ['default' => ['cropArea' => [
            'x' => max($left, min($centerX - $width / 2, $left + $crop->getWidth() - $width)),
            'y' => max($top, min($centerY - $height / 2, $top + $crop->getHeight() - $height)),
            'width' => $width,
            'height' => $height,
        ]]];
    }
}
