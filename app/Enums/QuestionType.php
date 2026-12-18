<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum QuestionType: string
{
    use HasOptions;

    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case ShortAnswer = 'short_answer';

    /**
     * Get the human readable label for the case.
     */
    public function label(): string
    {
        return match ($this) {
            self::SingleChoice => 'Pilihan Tunggal',
            self::MultipleChoice => 'Pilihan Ganda',
            self::TrueFalse => 'Benar / Salah',
            self::ShortAnswer => 'Jawaban Singkat',
        };
    }
}
