<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum SubmissionType: string
{
    use HasOptions;

    case File = 'file';
    case Text = 'text';
    case Both = 'both';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::File => 'Berkas',
            self::Text => 'Teks',
            self::Both => 'Berkas & Teks',
        };
    }
}
