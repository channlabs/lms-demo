<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the author of a discussion thread when someone replies to it.
 */
class CommentReplied extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Comment $reply) {}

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
            ->subject(__('New reply in the ":lesson" discussion', ['lesson' => $this->reply->lesson->title]))
            ->line($this->message())
            ->line(str($this->reply->body)->squish()->limit(300)->toString())
            ->action(__('View Discussion'), $this->lessonUrl());
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{kind: string, title: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'comment',
            'title' => __('Discussion reply'),
            'message' => $this->message(),
            'url' => $this->lessonUrl(absolute: false),
        ];
    }

    private function message(): string
    {
        return __(':name replied to your comment on ":lesson".', [
            'name' => $this->reply->user->name,
            'lesson' => $this->reply->lesson->title,
        ]);
    }

    private function lessonUrl(bool $absolute = true): string
    {
        $lesson = $this->reply->lesson;

        return route('learn.lesson', ['course' => $lesson->course, 'lesson' => $lesson, 'tab' => 'discussion'], $absolute);
    }
}
