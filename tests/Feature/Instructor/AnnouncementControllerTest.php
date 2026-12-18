<?php

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\NewAnnouncement;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->published()->create();
});

describe('index', function () {
    it('lists the course announcements with pinned ones first', function () {
        $older = Announcement::factory()->for($this->course)->pinned()->create(['created_at' => now()->subDay()]);
        $newer = Announcement::factory()->for($this->course)->create();
        Announcement::factory()->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.courses.announcements.index', $this->course))
            ->assertInertia(fn (Assert $page) => $page
                ->component('instructor/courses/announcements')
                ->has('announcements.data', 2)
                ->where('announcements.data.0.id', $older->id)
                ->where('announcements.data.1.id', $newer->id));
    });

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->get(route('instructor.courses.announcements.index', $this->course))
            ->assertForbidden();
    });
});

describe('store', function () {
    it('publishes the announcement and notifies students with access only', function () {
        Notification::fake();
        $active = Enrollment::factory()->for($this->course)->create();
        $completed = Enrollment::factory()->for($this->course)->completed()->create();
        $dropped = Enrollment::factory()->for($this->course)->dropped()->create();
        $inactive = Enrollment::factory()->for($this->course)
            ->for(User::factory()->student()->inactive())
            ->create();
        $otherCourse = Enrollment::factory()->create();

        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.announcements.store', $this->course), [
                'title' => 'Class postponed',
                'body' => '<p>This week\'s class is postponed.</p><script>alert(1)</script>',
                'is_pinned' => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Announcement published and sent to students.');

        $announcement = Announcement::sole();

        expect($announcement)
            ->title->toBe('Class postponed')
            ->body->not->toContain('<script>')
            ->is_pinned->toBeTrue()
            ->user_id->toBe($this->instructor->id);

        Notification::assertSentTo([$active->user, $completed->user], NewAnnouncement::class);
        Notification::assertNotSentTo([$dropped->user, $inactive->user, $otherCourse->user], NewAnnouncement::class);
    });

    it('requires a title and body', function () {
        $this->actingAs($this->instructor)
            ->post(route('instructor.courses.announcements.store', $this->course), ['title' => '', 'body' => ''])
            ->assertSessionHasErrors(['title', 'body']);
    });

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->post(route('instructor.courses.announcements.store', $this->course), ['title' => 'Hello', 'body' => '<p>Hello</p>'])
            ->assertForbidden();

        expect(Announcement::count())->toBe(0);
    });
});

describe('update', function () {
    it('updates the announcement without notifying students again', function () {
        Notification::fake();
        Enrollment::factory()->for($this->course)->create();
        $announcement = Announcement::factory()->for($this->course)->pinned()->create();

        $this->actingAs($this->instructor)
            ->put(route('instructor.announcements.update', $announcement), [
                'title' => 'New title',
                'body' => '<p>New body</p>',
                'is_pinned' => '0',
            ])
            ->assertSessionHasNoErrors();

        expect($announcement->fresh())
            ->title->toBe('New title')
            ->is_pinned->toBeFalse();
        Notification::assertNothingSent();
    });

    it('forbids instructors that do not own the course', function () {
        $announcement = Announcement::factory()->for($this->course)->create();

        $this->actingAs(User::factory()->instructor()->create())
            ->put(route('instructor.announcements.update', $announcement), ['title' => 'X', 'body' => '<p>X</p>'])
            ->assertForbidden();
    });
});

describe('destroy', function () {
    it('deletes the announcement', function () {
        $announcement = Announcement::factory()->for($this->course)->create();

        $this->actingAs($this->instructor)
            ->delete(route('instructor.announcements.destroy', $announcement))
            ->assertRedirect();

        expect($announcement->exists())->toBeFalse();
    });

    it('forbids instructors that do not own the course', function () {
        $announcement = Announcement::factory()->for($this->course)->create();

        $this->actingAs(User::factory()->instructor()->create())
            ->delete(route('instructor.announcements.destroy', $announcement))
            ->assertForbidden();

        expect($announcement->fresh())->not->toBeNull();
    });
});
