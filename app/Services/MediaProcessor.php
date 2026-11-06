<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaProcessor
{
    public const WIDTHS = ['thumb' => 320, 'medium' => 960, 'large' => 1920, 'full' => 2560];

    public function process(UploadedFile $file, string $key): array
    {
        if (! extension_loaded('gd') || ! function_exists('imagewebp') || ! function_exists('exif_read_data')) {
            throw ValidationException::withMessages(['images' => 'Image processing requires PHP GD with WebP and EXIF support. Contact your administrator.']);
        }
        $info = @getimagesize($file->getRealPath());
        $mime = $file->getMimeType();
        if (! $info || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $info['mime'] !== $mime) {
            $this->invalid();
        }
        [$width, $height] = $info;
        if ($width * $height > 24000000 || $width > 12000 || $height > 12000) {
            $this->invalid('Images must be at most 24 megapixels and 12,000 pixels on either side.');
        }
        $limit = ini_get('memory_limit');
        if ($limit !== '-1') {
            $bytes = (int) $limit * match (strtolower(substr($limit, -1))) {
                'g' => 1073741824, 'm' => 1048576, 'k' => 1024, default => 1
            };
            if ($width * $height * 10 + $file->getSize() * 2 + 33554432 > $bytes - memory_get_usage(true)) {
                $this->invalid('This image exceeds the server processing memory budget. Resize it or ask your administrator to raise PHP memory_limit.');
            }
        }
        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file->getRealPath()), 'image/png' => @imagecreatefrompng($file->getRealPath()), 'image/webp' => @imagecreatefromwebp($file->getRealPath())
        };
        if (! $source) {
            $this->invalid('The image cannot be decoded. Animated or damaged images are not supported.');
        }
        try {
            $orientation = $mime === 'image/jpeg' ? (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1;
            if (in_array($orientation, [3, 5, 6, 7, 8], true)) {
                $rotated = imagerotate($source, match ($orientation) {
                    3 => 180, 8 => 90, default => -90
                }, 0);
                if (! $rotated) {
                    $this->invalid();
                }
                imagedestroy($source);
                $source = $rotated;
            }
            if (in_array($orientation, [2, 5], true)) {
                imageflip($source, IMG_FLIP_HORIZONTAL);
            }
            if (in_array($orientation, [4, 7], true)) {
                imageflip($source, IMG_FLIP_VERTICAL);
            }
            $width = imagesx($source);
            $height = imagesy($source);
            $disk = Storage::disk('media');
            $disk->put($key.'/master', file_get_contents($file->getRealPath()));
            $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'photograph';
            $name = substr($name, 0, 80);
            $variants = [];
            foreach (self::WIDTHS as $variant => $maxWidth) {
                $scale = min(1, $maxWidth / max($width, $height));
                $w = max(1, (int) round($width * $scale));
                $h = max(1, (int) round($height * $scale));
                $target = imagecreatetruecolor($w, $h);
                imagealphablending($target, false);
                imagesavealpha($target, true);
                imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
                imagecopyresampled($target, $source, 0, 0, 0, 0, $w, $h, $width, $height);
                ob_start();
                try {
                    $ok = imagewebp($target, null, 88);
                    $encoded = ob_get_contents();
                } finally {
                    ob_end_clean();
                    imagedestroy($target);
                }
                if (! $ok || ! $encoded) {
                    $this->invalid('Could not encode image derivatives.');
                }
                $path = $key.'/'.$name.'-'.$variant.'.webp';
                $disk->put($path, $encoded);
                $variants[$variant] = ['path' => $path, 'width' => $w, 'height' => $h, 'bytes' => strlen($encoded)];
            }

            return ['mime_type' => $mime, 'width' => $width, 'height' => $height, 'variants' => $variants];
        } finally {
            imagedestroy($source);
        }
    }

    private function invalid(string $message = 'Please choose a valid JPEG, PNG or WebP photograph.'): never
    {
        throw ValidationException::withMessages(['images' => $message]);
    }
}
