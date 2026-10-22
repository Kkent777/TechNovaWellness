<?php
declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

/** Store only re-encoded raster images; never trust a filename or supplied MIME type. */
class ManagedImageService
{
    /** Allow tests to use a disposable directory instead of public assets. */
    public function __construct(private ?string $directory = null)
    {
    }

    /** Validate bounded decoded image dimensions, strip metadata, then publish a random WebP. */
    public function store(UploadedFileInterface $upload): string
    {
        if ($upload->getError() !== UPLOAD_ERR_OK || !$upload->getSize() || $upload->getSize() > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Choose a JPEG, PNG or WebP image up to 5 MB.');
        }
        $requiredFunctions = [
            'getimagesizefromstring', 'imagecreatefromstring', 'imagewebp',
            'imageistruecolor', 'imagepalettetotruecolor', 'imagealphablending', 'imagesavealpha',
        ];
        foreach ($requiredFunctions as $function) {
            if (!function_exists($function)) {
                throw new InvalidArgumentException(
                    'Image uploads are unavailable. Please contact the site administrator.',
                );
            }
        }
        $stream = $upload->getStream();
        if ($stream->isSeekable()) {
            $stream->rewind();
        }
        $bytes = $stream->read(5 * 1024 * 1024 + 1);
        // Malformed user images emit warnings; convert the false result to a validation error.
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged
        $info = @getimagesizefromstring($bytes);
        if (
            strlen($bytes) > 5 * 1024 * 1024 || !$info
            || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] > 4096 || $info[1] > 4096 || $info[0] * $info[1] > 12000000
        ) {
            throw new InvalidArgumentException('Use a valid JPEG, PNG or WebP up to 4096 pixels and 12 megapixels.');
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- Malformed uploads are validation errors.
        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            throw new InvalidArgumentException('This image could not be read. Please choose another image.');
        }
        $directory = $this->directory ?? WWW_ROOT . 'img' . DS . 'uploads';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create image directory.');
        }
        $name = bin2hex(random_bytes(16)) . '.webp';
        $file = $directory . DS . $name;
        $saved = false;
        try {
            // GD's WebP encoder requires truecolor even when decoding an indexed PNG succeeds.
            if (!imageistruecolor($image) && !imagepalettetotruecolor($image)) {
                throw new RuntimeException('Could not convert image.');
            }
            imagealphablending($image, false);
            imagesavealpha($image, true);
            // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- Encoder failures are handled below.
            if (!@imagewebp($image, $file, 88)) {
                throw new RuntimeException('Could not save image.');
            }
            // GD can report success without producing usable image bytes.
            $encoded = is_file($file) ? file_get_contents($file) : false;
            // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- Invalid encoded output is rejected below.
            $outputInfo = $encoded ? @getimagesizefromstring($encoded) : false;
            if (
                !$outputInfo || $outputInfo[2] !== IMAGETYPE_WEBP
                || $outputInfo[0] !== $info[0] || $outputInfo[1] !== $info[1]
            ) {
                throw new RuntimeException('Could not save image.');
            }
            // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- Verify the entire output can decode.
            if (!@imagecreatefromstring($encoded)) {
                throw new RuntimeException('Could not save image.');
            }
            if (!chmod($file, 0644)) {
                throw new RuntimeException('Could not set image permissions.');
            }
            $saved = true;
        } finally {
            if (!$saved && is_file($file)) {
                unlink($file);
            }
        }

        return '/img/uploads/' . $name;
    }

    /** Remove only a newly generated managed image path after a failed save. */
    public function removeGenerated(string $path): void
    {
        if (!preg_match('#^/img/uploads/([a-f0-9]{32}\.webp)$#D', $path, $matches)) {
            throw new InvalidArgumentException('Invalid generated image path.');
        }
        $directory = $this->directory ?? WWW_ROOT . 'img' . DS . 'uploads';
        $file = $directory . DS . $matches[1];
        if (is_file($file)) {
            unlink($file);
        }
    }
}
