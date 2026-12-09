<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $fillable = ['group', 'key', 'value', 'is_public'];

    protected $casts = ['is_public' => 'boolean'];

    /** Values are stored JSON-wrapped so scalars, arrays and objects round-trip. */
    public function getValueAttribute($raw)
    {
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        return is_array($decoded) && array_key_exists('v', $decoded) ? $decoded['v'] : $decoded;
    }

    public function setValueAttribute($value): void
    {
        $this->attributes['value'] = json_encode(['v' => $value]);
    }

    /** All settings as a flat key => value map, optionally public-only. */
    public static function map(bool $publicOnly = false): array
    {
        $query = static::query();
        if ($publicOnly) {
            $query->where('is_public', true);
        }
        return $query->get()->mapWithKeys(fn ($s) => [$s->key => $s->value])->all();
    }

    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }
}
