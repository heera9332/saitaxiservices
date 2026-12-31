<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /**
     * Retrieve a JSON setting value by key with fallback.
     *
     * @param  array<string, mixed>|null  $default
     * @return array<string, mixed>|null
     */
    public static function getValue(string $key, ?array $default = null): ?array
    {
        $record = static::query()->where('key', $key)->first();

        return $record?->value ?? $default;
    }

    /**
     * Persist a JSON setting value by key.
     *
     * @param  array<string, mixed>  $value
     */
    public static function putValue(string $key, array $value): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );
    }
}
