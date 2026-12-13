<?php

namespace App\Domain\Magazine;

use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;

final class MagazineImageDimensions
{
    /** @return array{width: int, height: int}|null */
    public static function banner(mixed $image): ?array
    {
        if (! is_string($image) || preg_match('~\Aads/[A-Za-z0-9_-]{1,180}\.(?:jpe?g|png|webp|gif)\z~iD', $image) !== 1 || ! str_starts_with($image, 'ads/') || config('filesystems.disks.public.driver') !== 'local') {
            return null;
        }

        try {
            $disk = Storage::disk('public');
            $path = $disk->path($image);
            $directory = realpath($disk->path('ads'));
            $resolved = realpath($path);
            if ($directory === false || $resolved === false || dirname($resolved) !== $directory || is_link($path) || ! is_file($resolved)) {
                return null;
            }
            $size = @filesize($resolved);
            if ($size === false || $size < 1 || $size > 10 * 1024 * 1024) {
                return null;
            }
            $info = @getimagesize($resolved);
        } catch (FilesystemException) {
            return null;
        }

        $expected = match (strtolower(pathinfo($image, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => IMAGETYPE_JPEG,
            'png' => IMAGETYPE_PNG,
            'webp' => IMAGETYPE_WEBP,
            'gif' => IMAGETYPE_GIF,
            default => 0,
        };
        if ($info === false || $info[2] !== $expected || $info[0] < 1 || $info[1] < 1 || $info[0] > 8192 || $info[1] > 8192 || $info[0] * $info[1] > 32000000) {
            return null;
        }

        return ['width' => $info[0], 'height' => $info[1]];
    }
}
