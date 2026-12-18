<?php

use App\Models\Course;
use App\Models\User;
use App\Notifications\EnrolledInCourse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->student()->create();
    $this->course = Course::factory()->published()->create();
    $this->user->notify(new EnrolledInCourse($this->course));
    $this->notification = $this->user->notifications()->sole();
});

it('lists the notifications of the user and shares the unread count', function () {
    User::factory()->create()->notify(new EnrolledInCourse($this->course));

    $this->actingAs($this->user)
        ->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('inbox.data', 1)
            ->where('inbox.data.0.kind', 'enrollment')
            ->where('inbox.data.0.url', route('notifications.show', $this->notification->id))
            ->where('notifications.unread_count', 1)
            ->has('notifications.recent', 1));
});

it('marks the notification read and opens its page', function () {
    $this->actingAs($this->user)
        ->get(route('notifications.show', $this->notification->id))
        ->assertRedirect(route('learn.show', $this->course, absolute: false));

    expect($this->notification->fresh()->read_at)->not->toBeNull();
});

it('does not open notifications of other users', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('notifications.show', $this->notification->id))
        ->assertNotFound();

    expect($this->notification->fresh()->read_at)->toBeNull();
});

it('does not follow links that leave the application', function () {
    $this->notification->update(['data' => [...$this->notification->data, 'url' => '//evil.test/phish']]);

    $this->actingAs($this->user)
        ->get(route('notifications.show', $this->notification->id))
        ->assertRedirect(route('notifications.index'));
});

it('marks every notification as read', function () {
    $this->user->notify(new EnrolledInCourse(Course::factory()->published()->create()));

    $this->actingAs($this->user)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($this->user->unreadNotifications()->count())->toBe(0);
});
