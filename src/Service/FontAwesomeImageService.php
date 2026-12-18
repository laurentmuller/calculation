<?php

/*
 * This file is part of the Calculation package.
 *
 * (c) bibi.nu <bibi@bibi.nu>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Service;

use App\Constants\CacheAttributes;
use App\Model\FontAwesomeIcon;
use App\Model\FontAwesomeImage;
use App\Model\ImageSize;
use App\Pdf\Interfaces\PdfColorInterface;
use App\Traits\CacheKeyTrait;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Service to convert SVG Font Awesome icons to images.
 */
class FontAwesomeImageService
{
    use CacheKeyTrait;

    /** The default foreground color. */
    public const string BLACK_COLOR = 'black';

    /** The SVG file extension (including the dot character). */
    public const string SVG_EXTENSION = '.svg';

    private const string IMAGE_FORMAT = 'png32';
    private const int SOURCE_RESOLUTION = 300;
    private const int TARGET_RESOLUTION = 96;
    private const int TARGET_SIZE = 64;

    private bool $imagickException = false;

    public function __construct(
        #[Target(CacheAttributes::CACHE_FONT_AWESOME)]
        private readonly CacheInterface $cache
    ) {
    }

    /**
     * Gets a Font Awesome image.
     *
     * @param FontAwesomeIcon               $icon  the icon to get image for
     * @param PdfColorInterface|string|null $color the foreground color to apply or <code>null</code> for black color
     *
     * @return ?FontAwesomeImage the image, if found, <code>null</code> otherwise
     */
    public function getImage(FontAwesomeIcon $icon, PdfColorInterface|string|null $color = null): ?FontAwesomeImage
    {
        if ($this->imagickException) {
            return null;
        }

        $path = $icon->getAbsolutePath();
        if (!\is_file($path)) {
            return null;
        }

        if ($color instanceof PdfColorInterface) {
            $color = $color->asHex();
        } else {
            $color ??= self::BLACK_COLOR;
        }

        return $this->cache->get(
            $this->cleanKey(\sprintf('%s_%s', $icon->getKey(), $color)),
            fn (ItemInterface $item, bool &$save): ?FontAwesomeImage => $this->loadImage($path, $color, $save)
        );
    }

    private function convert(string $content): FontAwesomeImage
    {
        $imagick = new \Imagick();

        try {
            $imagick->setResolution(self::SOURCE_RESOLUTION, self::SOURCE_RESOLUTION);
            $imagick->setBackgroundColor(new \ImagickPixel('transparent'));
            $imagick->readImageBlob($content);
            $imagick = $imagick->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
            $imagick->thumbnailImage(self::TARGET_SIZE, self::TARGET_SIZE, true);
            $imagick->setImageFormat(self::IMAGE_FORMAT);

            return new FontAwesomeImage(
                content: $imagick->getImageBlob(),
                size: new ImageSize($imagick->getImageWidth(), $imagick->getImageHeight()),
                resolution: self::TARGET_RESOLUTION
            );
        } finally {
            $imagick->clear();
        }
    }

    private function loadImage(string $path, string $color, bool &$save): ?FontAwesomeImage
    {
        try {
            $save = false;
            $content = (string) \file_get_contents($path);
            $content = $this->replaceCurrentColor($content, $color);
            $image = $this->convert($content);
            $save = true;

            return $image;
        } catch (\Exception $e) {
            $this->imagickException = $this->imagickException || $e instanceof \ImagickException;

            return null;
        }
    }

    private function replaceCurrentColor(string $content, string $color): string
    {
        return \str_replace('currentColor', $color, $content);
    }
}
