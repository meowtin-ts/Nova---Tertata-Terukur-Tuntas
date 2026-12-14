<?php

namespace App\Traits;

use App\Support\MediaAwareEloquentBuilder;

trait CleansUpMediaFiles
{
    public function newEloquentBuilder($query): MediaAwareEloquentBuilder
    {
        return new MediaAwareEloquentBuilder($query);
    }

    /**
     * Override on models that hold file columns.
     *
     * @return array<int|string, string|array<string, mixed>>
     */
    public static function mediaFileFields(): array
    {
        return [];
    }
}
