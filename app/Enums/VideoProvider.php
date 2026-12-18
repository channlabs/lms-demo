<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum VideoProvider: string
{
    use HasOptions;

    case Youtube = 'youtube';
    case Vimeo = 'vimeo';
    case Upload = 'upload';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::Youtube => 'YouTube',
            self::Vimeo => 'Vimeo',
            self::Upload => 'Upload',
        };
    }
}
