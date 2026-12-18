<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum UserRole: string
{
    use HasOptions;

    case Admin = 'admin';
    case Instructor = 'instructor';
    case Student = 'student';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Instructor => 'Instruktur',
            self::Student => 'Peserta',
        };
    }
}
