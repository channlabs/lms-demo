<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SubmissionStatus: string
{
    use HasOptions;

    case Submitted = 'submitted';
    case Graded = 'graded';
    case Returned = 'returned';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Dikumpulkan',
            self::Graded => 'Dinilai',
            self::Returned => 'Dikembalikan',
        };
    }
}
