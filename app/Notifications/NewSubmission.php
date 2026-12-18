<?php

namespace App\Notifications;

use App\Models\AssignmentSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the course instructor when a student hands in an assignment.
 */
class NewSubmission extends Notification implements ShouldQueueAfterCommit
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
            ->subject(__('Assignment submitted: :lesson', ['lesson' => $this->submission->assignment->lesson->title]))
            ->line($this->message())
            ->action(__('Grade Assignment'), route('instructor.submissions.index', $this->submission->assignment));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{kind: string, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'submission',
            'title' => __('Assignment submitted'),
            'message' => $this->message(),
            'url' => route('instructor.submissions.index', $this->submission->assignment, absolute: false),
        ];
    }

    private function message(): string
    {
        return __(':student submitted the assignment ":lesson".', [
            'student' => $this->submission->user->name,
            'lesson' => $this->submission->assignment->lesson->title,
        ]);
    }
}
