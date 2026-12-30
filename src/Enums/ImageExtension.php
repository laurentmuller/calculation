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

namespace App\Enums;

use App\Interfaces\DefaultEnumInterface;
use App\Service\ImageService;
use Symfony\Component\Filesystem\Path;

/**
 * Image file extension numeration.
 *
 * @implements DefaultEnumInterface<ImageExtension>
 *
 * @phpstan-type SaveOptionsType = array{
 *     compressed?: bool,
 *     quality?: int,
 *     filters?: int,
 *     foreground_color?: int|null}
 * @phpstan-type AllowedOptionsType = array{
 *     compressed?: true,
 *     filters?: int,
 *     foreground_color?: null,
 *     quality?: int}
 */
enum ImageExtension: string implements DefaultEnumInterface
{
    /** The Device-Independent Bitmap (DIB) graphic extension. */
    case BMP = 'bmp';

    /** The Graphical Interchange Format (GIF) extension. */
    case GIF = 'gif';

    /** The Joint Photographic Experts Group (JPEG) extension. */
    case JPEG = 'jpeg';

    /** The Joint Photographic Group (JPG) extension. */
    case JPG = 'jpg';

    /** The Portable Network Graphics (PNG) extension (default value). */
    case PNG = 'png';

    /** The Wireless Application Protocol Bitmap Format. */
    case WBMP = 'wbmp';

    /** The Webp extension. */
    case WEBP = 'webp';

    /** The X Window System bitmap (XBM) extension. */
    case XBM = 'xbm';

    /** The X11 pixmap extension (XPM). */
    case XPM = 'xpm';

    /** The default enumeration. */
    public const self DEFAULT = self::PNG;

    /**
     * Changes the extension of a file path.
     */
    public function changeExtension(string $path): string
    {
        return Path::changeExtension($path, $this->value);
    }

    /**
     * Create a new image from a file or a URL.
     *
     * @param string $filename the path to the image
     *
     * @return \GdImage|false an image resource identifier on success, false on error
     */
    public function createImage(string $filename): \GdImage|false
    {
        return match ($this) {
            self::BMP => \imagecreatefrombmp($filename),
            self::GIF => \imagecreatefromgif($filename),
            self::JPEG,
            self::JPG => \imagecreatefromjpeg($filename),
            self::PNG => \imagecreatefrompng($filename),
            self::WEBP => \imagecreatefromwebp($filename),
            self::WBMP => \imagecreatefromwbmp($filename),
            self::XBM => \imagecreatefromxbm($filename),
            self::XPM => \imagecreatefromxpm($filename),
        };
    }

    /**
     * Gets the allowed options to save an image.
     *
     * @phpstan-return AllowedOptionsType
     */
    public function getAllowedOptions(): array
    {
        return match ($this) {
            self::BMP => ['compressed' => true],
            self::JPEG,
            self::JPG,
            self::WEBP => ['quality' => 80],
            self::PNG => ['quality' => -1, 'filters' => -1],
            self::WBMP,
            self::XBM => ['foreground_color' => null],
            default => [],
        };
    }

    /**
     * Get the pattern for the finder.
     */
    public function getFilter(): string
    {
        return \sprintf('*.%s', $this->value);
    }

    /**
     * Gets the image type.
     *
     * @return int the image type or 0 if unknown
     */
    public function getImageType(): int
    {
        return match ($this) {
            self::BMP => \IMAGETYPE_BMP,
            self::GIF => \IMAGETYPE_GIF,
            self::JPEG,
            self::JPG => \IMAGETYPE_JPEG,
            self::PNG => \IMAGETYPE_PNG,
            self::WEBP => \IMAGETYPE_WEBP,
            self::WBMP => \IMAGETYPE_WBMP,
            self::XBM => \IMAGETYPE_XBM,
            self::XPM => \IMAGETYPE_UNKNOWN,
        };
    }

    /**
     * Returns if the given file has the same extension as this value.
     */
    public function isSameExtension(\SplFileInfo|string $file): bool
    {
        if ($file instanceof \SplFileInfo) {
            $file = $file->getPathname();
        }

        return Path::getExtension($file, true) === $this->value;
    }

    /**
     * Output an image to the output buffer and return the contents.
     *
     * @param \GdImage|ImageService   $image   a GdImage object, returned by one of the image creation functions or an
     *                                         image service to get GdImage for this function returns
     * @param array<string, int|bool> $options additional options to use
     *
     * @phpstan-param SaveOptionsType $options
     *
     * @return string the image data
     *
     * @throws \InvalidArgumentException if one of the given options is invalid
     */
    public function outputImage(\GdImage|ImageService $image, array $options = []): string
    {
        \ob_start();
        $this->saveImage($image, null, $options);
        $buffer = (string) \ob_get_contents();
        \ob_end_clean();

        return $buffer;
    }

    /**
     * Output an image to either the browser or a file.
     *
     * @param \GdImage|ImageService   $image   a GdImage object, returned by one of the image creation functions or an
     *                                         image service to get GdImage for
     * @param resource|string|null    $file    The path or an open stream resource is automatically closed after
     *                                         this function returns; to save the file to. If not set or null, the raw
     *                                         image stream will be output directly.
     * @param array<string, int|bool> $options additional options to use
     *
     * @phpstan-param SaveOptionsType $options
     *
     * @return bool true on success or false on failure
     *
     * @throws \InvalidArgumentException if one of the given options is invalid
     */
    public function saveImage(\GdImage|ImageService $image, mixed $file = null, array $options = []): bool
    {
        if ($image instanceof ImageService) {
            $image = $image->getImage();
        }

        $allowed = $this->getAllowedOptions();
        $keys = \array_keys($allowed);
        $diff = \array_diff(\array_keys($options), $keys);
        if ([] !== $diff) {
            throw new \InvalidArgumentException(\sprintf('Invalid options: %s, allowed options: %s.', \implode(', ', $diff), \implode(', ', $keys)));
        }

        /** @var array{compressed: bool, quality: int, filters: int, foreground_color: int|null} $options */
        $options = \array_merge($allowed, $options);

        return match ($this) {
            self::BMP => \imagebmp($image, $file, $options['compressed']),
            self::GIF => \imagegif($image, $file),
            self::JPEG,
            self::JPG => \imagejpeg($image, $file, $options['quality']),
            self::PNG => \imagepng($image, $file, $options['quality'], $options['filters']),
            self::WEBP => \imagewebp($image, $file, $options['quality']),
            self::WBMP => \imagewbmp($image, $file, $options['foreground_color']),
            self::XBM => \imagexbm($image, (string) $file, $options['foreground_color']),
            self::XPM => false,
        };
    }

    /**
     * Try to find an instance from the given file's extension.
     */
    public static function tryFromFile(\SplFileInfo|string $file): ?self
    {
        if ($file instanceof \SplFileInfo) {
            $file = $file->getPathname();
        }
        $extension = Path::getExtension($file, true);

        return self::tryFrom($extension);
    }

    /**
     * Gets the image extension for the given image type.
     */
    public static function tryFromType(int $type): ?self
    {
        return match ($type) {
            \IMAGETYPE_BMP => self::BMP,
            \IMAGETYPE_GIF => self::GIF,
            \IMAGETYPE_JPEG => self::JPEG,
            \IMAGETYPE_PNG => self::PNG,
            \IMAGETYPE_WEBP => self::WEBP,
            \IMAGETYPE_WBMP => self::WBMP,
            \IMAGETYPE_XBM => self::XBM,
            default => null,
        };
    }
}
