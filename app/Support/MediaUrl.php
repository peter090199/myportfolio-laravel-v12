<?php

namespace App\Support;

class MediaUrl
{
    /**
     * Turn a stored relative path (public disk) into an accessible absolute URL.
     * Absolute http(s) URLs and site-relative "/assets/..." paths pass through unchanged.
     */
    public static function make(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/')) {
            return $path;
        }
        return asset('storage/' . ltrim($path, '/'));
    }
}
