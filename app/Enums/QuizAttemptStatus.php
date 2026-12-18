<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum QuizAttemptStatus: string
{
    use HasOptions;

    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Expired = 'expired';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'Sedang Berjalan',
            self::Submitted => 'Dikumpulkan',
            self::Expired => 'Waktu Habis',
        };
    }
}
