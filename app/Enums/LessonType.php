<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum LessonType: string
{
    use HasOptions;

    case Video = 'video';
    case Text = 'text';
    case File = 'file';
    case Quiz = 'quiz';
    case Assignment = 'assignment';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::Video => 'Video',
            self::Text => 'Teks',
            self::File => 'Berkas',
            self::Quiz => 'Kuis',
            self::Assignment => 'Tugas',
        };
    }
}
