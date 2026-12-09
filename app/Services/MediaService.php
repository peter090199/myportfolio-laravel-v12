<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores uploaded images on the public disk, downsizes oversized images,
 * re-encodes them (which also strips EXIF/metadata) and builds a thumbnail.
 * Only paths are stored in the database.
 */
class MediaService
{
    private const MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function store(UploadedFile $file, string $category, ?string $alt, ?int $userId): Media
    {
        [$path, $thumb, $meta] = $this->process($file, $category);

        return Media::create([
            'filename' => basename($path),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 190),
            'path' => $path,
            'thumbnail_path' => $thumb,
            'mime_type' => $meta['mime'],
            'size' => $meta['size'],
            'width' => $meta['width'],
            'height' => $meta['height'],
            'category' => $category,
            'alt_text' => $alt,
            'uploaded_by' => $userId,
        ]);
    }

    public function replace(Media $media, UploadedFile $file): Media
    {
        $old = [$media->path, $media->thumbnail_path];
        [$path, $thumb, $meta] = $this->process($file, $media->category);

        $media->update([
            'filename' => basename($path),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 190),
            'path' => $path,
            'thumbnail_path' => $thumb,
            'mime_type' => $meta['mime'],
            'size' => $meta['size'],
            'width' => $meta['width'],
            'height' => $meta['height'],
        ]);

        Storage::disk('public')->delete(array_filter($old));
        return $media;
    }

    public function delete(Media $media): void
    {
        Storage::disk('public')->delete(array_filter([$media->path, $media->thumbnail_path]));
        $media->delete();
    }

    private function process(UploadedFile $file, string $category): array
    {
        // Server-side content sniffing (not the client-supplied extension/mime).
        $info = @getimagesize($file->getRealPath());
        $mime = $info['mime'] ?? null;
        if (!$info || !isset(self::MIME_EXT[$mime])) {
            throw ValidationException::withMessages(['file' => ['The file must be a valid JPG, PNG or WEBP image.']]);
        }

        $ext = self::MIME_EXT[$mime];
        $dir = 'media/' . Str::slug($category ?: 'general') . '/' . now()->format('Y/m');
        $name = Str::uuid()->toString() . '.' . $ext;
        $path = "$dir/$name";
        $thumbPath = "$dir/thumbs/$name";

        $image = $this->load($file->getRealPath(), $mime);
        if (!$image) {
            // GD could not decode it; store the validated original untouched.
            Storage::disk('public')->putFileAs($dir, $file, $name);
            return [$path, null, ['mime' => $mime, 'size' => $file->getSize(), 'width' => $info[0], 'height' => $info[1]]];
        }

        $max = (int) config('portfolio.media.max_dimension', 2400);
        $optimized = $this->resize($image, $max, $max);
        $thumb = $this->resize($image, (int) config('portfolio.media.thumb_width', 480), PHP_INT_MAX);

        $disk = Storage::disk('public');
        $disk->put($path, $this->encode($optimized, $mime));
        $disk->put($thumbPath, $this->encode($thumb, $mime));

        $w = imagesx($optimized);
        $h = imagesy($optimized);
        imagedestroy($image);
        if ($optimized !== $image) imagedestroy($optimized);
        if ($thumb !== $image && $thumb !== $optimized) imagedestroy($thumb);

        return [$path, $thumbPath, ['mime' => $mime, 'size' => $disk->size($path), 'width' => $w, 'height' => $h]];
    }

    private function load(string $file, string $mime)
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($file),
            'image/png' => @imagecreatefrompng($file),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
            default => false,
        };
    }

    private function resize($image, int $maxW, int $maxH)
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $ratio = min($maxW / $w, $maxH / $h, 1);
        if ($ratio >= 1) {
            return $image;
        }
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
        return $dst;
    }

    private function encode($image, string $mime): string
    {
        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($image, null, 82),
            'image/png' => (function () use ($image) { imagesavealpha($image, true); imagepng($image, null, 7); })(),
            'image/webp' => imagewebp($image, null, 82),
        };
        return (string) ob_get_clean();
    }
}
