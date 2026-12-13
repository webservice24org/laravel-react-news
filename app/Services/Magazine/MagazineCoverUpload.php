<?php

namespace App\Services\Magazine;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

final class MagazineCoverUpload
{
    public function store(UploadedFile $file): string
    {
        if (! $file->isValid() || ! function_exists('imagewebp')) {
            throw new RuntimeException('Cover image processing unavailable.');
        }
        $bytes = file_get_contents($file->getPathname());
        if ($bytes === false || strlen($bytes) > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Invalid cover image size.');
        }
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] < 1 || $info[1] < 1 || $info[0] > 4096 || $info[1] > 4096 || $info[0] * $info[1] > 16000000) {
            throw new InvalidArgumentException('Invalid cover image dimensions or format.');
        }
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            throw new InvalidArgumentException('Invalid cover image contents.');
        }
        $scale = min(1, 1600 / max($info[0], $info[1]));
        $width = max(1, (int) round($info[0] * $scale));
        $height = max(1, (int) round($info[1] * $scale));
        $target = imagecreatetruecolor($width, $height);
        if ($target === false) {
            throw new RuntimeException('Cover image allocation failed.');
        }
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        ob_start();
        try {
            $ok = imagewebp($target, null, 85);
            $encoded = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || $encoded === false || strlen($encoded) < 12 || substr($encoded, 8, 4) !== 'WEBP') {
            throw new RuntimeException('Cover image encoding failed.');
        }
        $outputInfo = @getimagesizefromstring($encoded);
        if ($outputInfo === false || $outputInfo[2] !== IMAGETYPE_WEBP || $outputInfo[0] !== $width || $outputInfo[1] !== $height) {
            throw new RuntimeException('Invalid encoded cover image.');
        }
        $path = 'magazine-covers/'.bin2hex(random_bytes(24)).'.webp';
        if (! Storage::disk('public')->put($path, $encoded)) {
            throw new RuntimeException('Cover image storage failed.');
        }

        return $path;
    }
}
