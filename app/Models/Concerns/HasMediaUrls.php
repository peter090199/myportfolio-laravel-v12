<?php

namespace App\Models\Concerns;

use App\Support\MediaUrl;

/**
 * For every attribute listed in $mediaFields (e.g. "logo_path"), serialises an extra
 * "<name>_url" key (e.g. "logo_url") holding the public URL of the stored file.
 */
trait HasMediaUrls
{
    public function toArray()
    {
        $array = parent::toArray();
        foreach ($this->mediaFields ?? [] as $field) {
            $urlKey = preg_replace('/_path$/', '', $field) . '_url';
            $array[$urlKey] = MediaUrl::make($this->getAttribute($field));
        }
        return $array;
    }
}
