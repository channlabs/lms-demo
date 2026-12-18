<?php

use App\Enums\SubmissionStatus;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use App\Notifications\AssignmentGraded;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->instructor = User::factory()->instructor()->create();
    $course = Course::factory()->for($this->instructor, 'instructor')->published()->create();
    $this->assignment = Assignment::factory()
        ->for(Lesson::factory()->for(Section::factory()->for($course))->state(['type' => 'assignment']))
        ->create(['max_score' => 50]);
});

describe('index', function () {
    it('lists submissions and filters the ungraded ones', function () {
        $pending = AssignmentSubmission::factory()->for($this->assignment)->create();
        AssignmentSubmission::factory()->for($this->assignment)->graded(40)->create();

        $this->actingAs($this->instructor)
            ->get(route('instructor.submissions.index', [$this->assignment, 'status' => 'submitted']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('instructor/assignments/submissions')
                ->has('submissions.data', 1)
                ->where('submissions.data.0.id', $pending->id)
                ->where('stats.submitted', 2)
                ->where('stats.ungraded', 1));
    });

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->get(route('instructor.submissions.index', $this->assignment))
            ->assertForbidden();
    });
});

describe('grade', function () {
    beforeEach(function () {
        $this->submission = AssignmentSubmission::factory()->for($this->assignment)->create();
    });

    it('records the score and feedback and notifies the student', function () {
        Notification::fake();

        $this->actingAs($this->instructor)
            ->put(route('instructor.submissions.grade', $this->submission), [
                'action' => 'grade',
                'score' => 42.5,
                'feedback' => 'Good job',
            ])
            ->assertSessionHasNoErrors();

        expect($this->submission->fresh())
            ->status->toBe(SubmissionStatus::Graded)
            ->score->toEqual(42.5)
            ->feedback->toBe('Good job')
            ->graded_by->toBe($this->instructor->id);

        Notification::assertSentTo($this->submission->user, AssignmentGraded::class, fn (AssignmentGraded $notification) => $notification->toArray($this->submission->user)['message'] === "Your assignment \"{$this->assignment->lesson->title}\" received a score of 42.5 out of 50.");
    });

    it('rejects a score above the maximum', function () {
        $this->actingAs($this->instructor)
            ->put(route('instructor.submissions.grade', $this->submission), ['action' => 'grade', 'score' => 51])
            ->assertSessionHasErrors(['score' => 'The score may not be greater than 50.']);
    });

    it('returns the work for revision with a note', function () {
        Notification::fake();

        $this->actingAs($this->instructor)
            ->put(route('instructor.submissions.grade', $this->submission), ['action' => 'return'])
            ->assertSessionHasErrors(['feedback' => 'Write revision notes when returning the assignment.']);

        $this->actingAs($this->instructor)
            ->put(route('instructor.submissions.grade', $this->submission), ['action' => 'return', 'feedback' => 'Complete section 2'])
            ->assertSessionHasNoErrors();

        expect($this->submission->fresh()->status)->toBe(SubmissionStatus::Returned);
        Notification::assertSentTo($this->submission->user, AssignmentGraded::class, fn (AssignmentGraded $notification) => $notification->toArray($this->submission->user)['title'] === 'Assignment needs revision');
    });

    it('forbids instructors that do not own the course', function () {
        $this->actingAs(User::factory()->instructor()->create())
            ->put(route('instructor.submissions.grade', $this->submission), ['action' => 'grade', 'score' => 10])
            ->assertForbidden();
    });
});
