<?php

namespace App\Notifications;

use App\Enums\SubmissionStatus;
use App\Models\AssignmentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Number;

/**
 * Sent when the instructor grades a submission or returns it for revision.
 */
class AssignmentGraded extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public AssignmentSubmission $submission) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->line($this->message())
            ->action(__('View Assignment'), $this->lessonUrl());
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{kind: string, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'grade',
            'title' => $this->title(),
            'message' => $this->message(),
            'url' => $this->lessonUrl(absolute: false),
        ];
    }

    private function isReturned(): bool
    {
        return $this->submission->status === SubmissionStatus::Returned;
    }

    private function title(): string
    {
        return $this->isReturned() ? __('Assignment needs revision') : __('Assignment graded');
    }

    private function message(): string
    {
        $assignment = $this->submission->assignment;

        return $this->isReturned()
            ? __('Your assignment ":lesson" was returned for revision.', ['lesson' => $assignment->lesson->title])
            : __('Your assignment ":lesson" received a score of :score out of :max.', [
                'lesson' => $assignment->lesson->title,
                'score' => Number::format((float) $this->submission->score, maxPrecision: 2, locale: 'en'),
                'max' => Number::format((float) $assignment->max_score, maxPrecision: 2, locale: 'en'),
            ]);
    }

    private function lessonUrl(bool $absolute = true): string
    {
        $lesson = $this->submission->assignment->lesson;

        return route('learn.lesson', ['course' => $lesson->course, 'lesson' => $lesson], $absolute);
    }
}
