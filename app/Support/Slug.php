<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Builds a unique slug for any table.
 * "Beauty & care" -> "beauty-care", and if it exists: "beauty-care-2", "beauty-care-3"...
 * The column can be changed, e.g. to build a unique username.
 */
class Slug
{
    public static function unique(string $text, string $modelClass, ?int $ignoreId = null, string $column = 'slug'): string
    {
        $base = Str::slug($text) ?: 'item';
        $slug = $base;
        $i = 2;

        while (
            $modelClass::where($column, $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
