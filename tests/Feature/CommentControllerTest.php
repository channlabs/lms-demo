<?php

use App\Models\Comment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use App\Notifications\CommentReplied;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $this->course = Course::factory()->for($this->instructor, 'instructor')->published()->create();
    $this->lesson = Lesson::factory()->for(Section::factory()->for($this->course))->create();
    $this->student = User::factory()->student()->create();
    Enrollment::factory()->for($this->student)->for($this->course)->create();
});

describe('store', function () {
    it('lets enrolled students start a thread', function () {
        $this->actingAs($this->student)
            ->post(route('comments.store', $this->lesson), ['body' => '  What does slide 3 mean?  '])
            ->assertSessionHasNoErrors();

        expect(Comment::sole())
            ->body->toBe('What does slide 3 mean?')
            ->parent_id->toBeNull()
            ->user_id->toBe($this->student->id);
    });

    it('notifies the thread author about a reply from someone else', function () {
        Notification::fake();
        $thread = Comment::factory()->for($this->lesson)->for($this->student)->create();

        $this->actingAs($this->instructor)
            ->post(route('comments.store', $this->lesson), ['body' => 'See section 2.', 'parent_id' => $thread->id])
            ->assertSessionHasNoErrors();

        expect($thread->replies()->sole()->user_id)->toBe($this->instructor->id);
        Notification::assertSentTo($this->student, CommentReplied::class);
    });

    it('does not notify authors replying to their own thread', function () {
        Notification::fake();
        $thread = Comment::factory()->for($this->lesson)->for($this->student)->create();

        $this->actingAs($this->student)
            ->post(route('comments.store', $this->lesson), ['body' => 'Found it.', 'parent_id' => $thread->id])
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    });

    it('only accepts replies to live top-level comments of the same lesson', function (Closure $parent) {
        $this->actingAs($this->student)
            ->post(route('comments.store', $this->lesson), ['body' => 'Balasan', 'parent_id' => $parent($this->lesson)->id])
            ->assertSessionHasErrors(['parent_id' => 'The comment you are replying to was not found.']);
    })->with([
        'a reply' => [fn (Lesson $lesson) => Comment::factory()->replyTo(Comment::factory()->for($lesson)->create())->create()],
        'another lesson' => [fn () => Comment::factory()->create()],
        'a deleted comment' => [fn (Lesson $lesson) => tap(Comment::factory()->for($lesson)->create())->delete()],
    ]);

    it('forbids users without access to the course', function (Closure $user) {
        $this->lesson->update(['is_preview' => true]);

        $this->actingAs($user($this->course))
            ->post(route('comments.store', $this->lesson), ['body' => 'Hello'])
            ->assertForbidden();

        expect(Comment::count())->toBe(0);
    })->with([
        'not enrolled' => [fn () => User::factory()->student()->create()],
        'dropped' => [fn (Course $course) => Enrollment::factory()->for($course)->dropped()->create()->user],
        'other instructor' => [fn () => User::factory()->instructor()->create()],
    ]);
});

describe('destroy', function () {
    it('lets authors delete their comment', function () {
        $comment = Comment::factory()->for($this->lesson)->for($this->student)->create();

        $this->actingAs($this->student)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect();

        expect($comment->fresh()->trashed())->toBeTrue();
    });

    it('lets the course instructor delete any comment', function () {
        $comment = Comment::factory()->for($this->lesson)->for($this->student)->create();

        $this->actingAs($this->instructor)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect();

        expect($comment->fresh()->trashed())->toBeTrue();
    });

    it('forbids deleting comments of other students', function () {
        $comment = Comment::factory()->for($this->lesson)->create();

        $this->actingAs($this->student)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        expect($comment->fresh()->trashed())->toBeFalse();
    });
});
