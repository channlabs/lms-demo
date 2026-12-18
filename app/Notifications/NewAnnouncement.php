<?php

namespace App\Notifications;

use App\Models\Announcement;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewAnnouncement extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Announcement $announcement) {}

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
            ->subject(__('Announcement: :title', ['title' => $this->announcement->title]))
            ->greeting($this->announcement->title)
            ->line($this->message())
            ->line(str(strip_tags($this->announcement->body))->squish()->limit(300)->toString())
            ->action(__('Open Course'), $this->url());
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{kind: string, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'announcement',
            'title' => $this->announcement->title,
            'message' => $this->message(),
            'url' => $this->url(absolute: false),
        ];
    }

    private function message(): string
    {
        return __('New announcement in the course ":course".', ['course' => $this->announcement->course->title]);
    }

    private function url(bool $absolute = true): string
    {
        return route('learn.show', ['course' => $this->announcement->course, 'tab' => 'announcements'], $absolute);
    }
}
