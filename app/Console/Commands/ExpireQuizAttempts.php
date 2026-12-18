<?php

namespace App\Console\Commands;

use App\Actions\Lms\SubmitQuizAttempt;
use App\Enums\QuizAttemptStatus;
use App\Models\QuizAttempt;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('quizzes:expire-attempts')]
#[Description('Grade running quiz attempts whose time limit has run out')]
class ExpireQuizAttempts extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SubmitQuizAttempt $submitQuizAttempt): int
    {
        $expired = 0;

        QuizAttempt::query()
            ->where('status', QuizAttemptStatus::InProgress)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now()->subSeconds(QuizAttempt::GRACE_SECONDS))
            ->lazyById()
            ->each(function (QuizAttempt $attempt) use ($submitQuizAttempt, &$expired): void {
                $submitQuizAttempt->handle($attempt);
                $expired++;
            });

        $this->components->info("Expired {$expired} quiz attempt(s).");

        return self::SUCCESS;
    }
}
