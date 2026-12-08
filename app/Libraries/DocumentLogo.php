<?php

namespace App\Libraries;

use Config\Services;
use SplQueue;
use Throwable;

final class DocumentLogo
{
    /**
     * @var array<string, ?string>
     */
    private static array $memoryCache = [];

    public static function transparentSource(string $path): ?string
    {
        if (! function_exists('imagecreatefromstring') || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $mtime    = @filemtime($path) ?: 0;
        $filesize = @filesize($path) ?: 0;
        $cacheKey = 'doc_logo_' . sha1((realpath($path) ?: $path) . '|' . $mtime . '|' . $filesize);

        if (array_key_exists($cacheKey, self::$memoryCache)) {
            return self::$memoryCache[$cacheKey];
        }

        try {
            $cached = Services::cache()->get($cacheKey);
            if (is_array($cached) && array_key_exists('src', $cached)) {
                return self::$memoryCache[$cacheKey] = $cached['src'];
            }
        } catch (Throwable) {
        }

        $result                       = self::renderTransparentSource($path);
        self::$memoryCache[$cacheKey] = $result;

        try {
            Services::cache()->save($cacheKey, ['src' => $result], 86400);
        } catch (Throwable) {
        }

        return $result;
    }

    private static function renderTransparentSource(string $path): ?string
    {
        $size = @getimagesize($path);
        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
                            || $size[0] < 3 || $size[1] < 3 || $size[0] * $size[1] > 1_000_000) {
            return null;
        }

        $bytes = file_get_contents($path);
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);
        if ($image === false || ! imagepalettetotruecolor($image)) {
            return null;
        }

        [$width, $height] = $size;
        $background       = imagecolorat($image, 0, 0);
        $alreadyClear     = (($background >> 24) & 127) >= 120;

        if (! $alreadyClear) {
            // A dark or strongly coloured panel may be part of the brand artwork.
            if (min(($background >> 16) & 255, ($background >> 8) & 255, $background & 255) < 220) {
                return null;
            }
            $corners = [[0, 0], [$width - 1, 0], [0, $height - 1], [$width - 1, $height - 1]];

            foreach ($corners as [$x, $y]) {
                if (! self::matches(imagecolorat($image, $x, $y), $background)) {
                    return null;
                }
            }

            imagealphablending($image, false);
            imagesavealpha($image, true);
            $transparent = $background | 0x7F000000;
            $queue       = new SplQueue();
            $queue->enqueue(0);
            imagesetpixel($image, 0, 0, $transparent);
            $removed = 1;

            while (! $queue->isEmpty()) {
                $position = $queue->dequeue();
                $x        = $position % $width;
                $y        = intdiv($position, $width);

                foreach ([[$x - 1, $y], [$x + 1, $y], [$x, $y - 1], [$x, $y + 1]] as [$nextX, $nextY]) {
                    if ($nextX < 0 || $nextY < 0 || $nextX >= $width || $nextY >= $height
                                   || ! self::matches(imagecolorat($image, $nextX, $nextY), $background)) {
                        continue;
                    }

                    imagesetpixel($image, $nextX, $nextY, $transparent);
                    $queue->enqueue($nextY * $width + $nextX);
                    $removed++;
                }
            }

            if ($removed > $width * $height * 0.98) {
                return null;
            }
        } else {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        // Trim transparent outer margins so logos sit tightly next to company details.
        $minX = $width;
        $minY = $height;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if (((imagecolorat($image, $x, $y) >> 24) & 127) < 120) {
                    if ($x < $minX) {
                        $minX = $x;
                    }
                    if ($x > $maxX) {
                        $maxX = $x;
                    }
                    if ($y < $minY) {
                        $minY = $y;
                    }
                    if ($y > $maxY) {
                        $maxY = $y;
                    }
                }
            }
        }

        if ($maxX >= $minX && $maxY >= $minY) {
            $pad   = 2;
            $cropX = max(0, $minX - $pad);
            $cropY = max(0, $minY - $pad);
            $cropW = min($width - $cropX, ($maxX - $minX + 1) + ($pad * 2));
            $cropH = min($height - $cropY, ($maxY - $minY + 1) + ($pad * 2));

            if ($cropW > 2 && $cropH > 2 && ($cropW < $width || $cropH < $height)) {
                $cropped = imagecrop($image, [
                    'x'      => $cropX,
                    'y'      => $cropY,
                    'width'  => $cropW,
                    'height' => $cropH,
                ]);
                if ($cropped !== false) {
                    imagealphablending($cropped, false);
                    imagesavealpha($cropped, true);
                    $image = $cropped;
                }
            }
        }

        ob_start();
        $encoded = imagepng($image);
        $png     = ob_get_clean();

        return $encoded && $png !== false ? 'data:image/png;base64,' . base64_encode($png) : null;
    }

    private static function matches(int $color, int $background): bool
    {
        return ($color >> 24) === 0
            && abs((($color >> 16) & 255) - (($background >> 16) & 255)) <= 16
            && abs((($color >> 8) & 255) - (($background >> 8) & 255)) <= 16
            && abs(($color & 255) - ($background & 255)) <= 16;
    }
}
