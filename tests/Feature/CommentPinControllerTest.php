<?php

use App\Models\Comment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($this->instructor, 'instructor')->published()->create();
    $this->comment = Comment::factory()
        ->for(Lesson::factory()->for(Section::factory()->for($course)))
        ->create();
});

it('lets the course instructor pin and unpin a thread', function () {
    $this->actingAs($this->instructor)
        ->post(route('comments.pin.store', $this->comment))
        ->assertRedirect();

    expect($this->comment->fresh()->is_pinned)->toBeTrue();

    $this->actingAs($this->instructor)
        ->delete(route('comments.pin.destroy', $this->comment))
        ->assertRedirect();

    expect($this->comment->fresh()->is_pinned)->toBeFalse();
});

it('does not pin replies', function () {
    $reply = Comment::factory()->replyTo($this->comment)->create();

    $this->actingAs($this->instructor)
        ->post(route('comments.pin.store', $reply))
        ->assertForbidden();
});

it('forbids students and other instructors', function (Closure $user) {
    $this->actingAs($user($this->comment))
        ->post(route('comments.pin.store', $this->comment))
        ->assertForbidden();

    expect($this->comment->fresh()->is_pinned)->toBeFalse();
})->with([
    'enrolled student' => [fn (Comment $comment) => Enrollment::factory()->for($comment->lesson->course)->create()->user],
    'other instructor' => [fn () => User::factory()->instructor()->create()],
]);
