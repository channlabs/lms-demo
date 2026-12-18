<?php

namespace App\Notifications;

use App\Models\Course;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnrolledInCourse extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Course $course) {}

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
            ->subject(__('You are enrolled in :course', ['course' => $this->course->title]))
            ->line($this->message())
            ->action(__('Start Learning'), route('learn.show', $this->course));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{kind: string, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'enrollment',
            'title' => __('Enrollment successful'),
            'message' => $this->message(),
            'url' => route('learn.show', $this->course, absolute: false),
        ];
    }

    private function message(): string
    {
        return __('You are enrolled in the course ":course".', ['course' => $this->course->title]);
    }
}
