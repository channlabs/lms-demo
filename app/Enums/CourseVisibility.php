<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CourseVisibility: string
{
    use HasOptions;

    case Public = 'public';
    case Private = 'private';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::Public => 'Publik',
            self::Private => 'Privat',
        };
    }
}
