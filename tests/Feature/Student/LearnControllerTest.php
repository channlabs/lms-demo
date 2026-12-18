<?php

use App\Models\Assignment;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonCompletion;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->course = Course::factory()->published()->create();
    $section = Section::factory()->for($this->course)->create();
    $this->first = Lesson::factory()->for($section)->create(['position' => 1, 'title' => 'Satu']);
    $this->second = Lesson::factory()->for($section)->create(['position' => 2, 'title' => 'Dua']);
    $this->student = User::factory()->student()->create();
});

describe('show', function () {
    it('resumes at the last opened lesson', function () {
        Enrollment::factory()->for($this->student)->for($this->course)->create(['last_lesson_id' => $this->second->id]);

        $this->actingAs($this->student)
            ->get(route('learn.show', $this->course->slug))
            ->assertRedirect(route('learn.lesson', [$this->course->slug, $this->second]));
    });

    it('starts at the first incomplete lesson', function () {
        Enrollment::factory()->for($this->student)->for($this->course)->create();
        LessonCompletion::factory()->for($this->student)->for($this->first)->create();

        $this->actingAs($this->student)
            ->get(route('learn.show', $this->course->slug))
            ->assertRedirect(route('learn.lesson', [$this->course->slug, $this->second]));
    });

    it('sends students that are not enrolled to the course page', function () {
        $this->actingAs($this->student)
            ->get(route('learn.show', $this->course->slug))
            ->assertRedirect(route('catalog.show', $this->course->slug));
    });
});

describe('lesson', function () {
    it('renders the lesson with the outline and remembers it as the last lesson', function () {
        $enrollment = Enrollment::factory()->for($this->student)->for($this->course)->create();
        LessonCompletion::factory()->for($this->student)->for($this->first)->create();

        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $this->second]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('learn/lesson')
                ->where('lesson.id', $this->second->id)
                ->where('outline.0.lessons.0.is_completed', true)
                ->where('outline.0.lessons.1.is_completed', false)
                ->where('previousLesson.id', $this->first->id)
                ->where('nextLesson', null)
                ->where('isCompleted', false)
                ->where('canComplete', true)
                ->where('isPreviewMode', false));

        expect($enrollment->fresh()->last_lesson_id)->toBe($this->second->id);
    });

    it('redirects to the player start when the lesson is locked', function () {
        $this->course->update(['is_sequential' => true]);
        Enrollment::factory()->for($this->student)->for($this->course)->create();

        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $this->second]))
            ->assertRedirect(route('learn.show', $this->course->slug))
            ->assertInertiaFlash('toast.type', 'error');
    });

    it('lets visitors open preview lessons without progress tracking', function () {
        $this->first->update(['is_preview' => true]);

        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $this->first]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('isPreviewMode', true)
                ->where('canComplete', false));
    });

    it('sends visitors back to the course page for other lessons', function () {
        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $this->first]))
            ->assertRedirect(route('catalog.show', $this->course->slug));
    });

    it('returns 404 for a lesson of another course', function () {
        Enrollment::factory()->for($this->student)->for($this->course)->create();
        $foreignLesson = Lesson::factory()->create();

        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $foreignLesson]))
            ->assertNotFound();
    });

    it('lets the instructor preview without completing', function () {
        $this->actingAs($this->course->instructor)
            ->get(route('learn.lesson', [$this->course->slug, $this->second]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('isPreviewMode', true)
                ->where('canComplete', false));
    });
});

describe('discussion', function () {
    it('loads threads with pinned ones first and keeps deleted threads that have replies', function () {
        Enrollment::factory()->for($this->student)->for($this->course)->create();
        $older = Comment::factory()->for($this->first)->for($this->student)->create(['created_at' => now()->subHour()]);
        $pinned = Comment::factory()->for($this->first)->pinned()->create(['created_at' => now()->subDay()]);
        $deleted = Comment::factory()->for($this->first)->create();
        Comment::factory()->replyTo($deleted)->create();
        $deleted->delete();
        tap(Comment::factory()->for($this->first)->create())->delete();
        Comment::factory()->for($this->second)->create();

        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $this->first]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('canComment', true)
                ->missing('discussion')
                ->loadDeferredProps('discussion', fn (Assert $reload) => $reload
                    ->has('discussion.data', 3)
                    ->where('discussion.data.0.id', $pinned->id)
                    ->where('discussion.data.1.id', $deleted->id)
                    ->where('discussion.data.1.is_deleted', true)
                    ->where('discussion.data.1.body', null)
                    ->has('discussion.data.1.replies', 1)
                    ->where('discussion.data.2.id', $older->id)
                    ->where('discussion.data.2.can_delete', true)
                    ->where('discussion.data.2.can_pin', false)));
    });

    it('does not let preview visitors comment', function () {
        $this->first->update(['is_preview' => true]);

        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $this->first]))
            ->assertInertia(fn (Assert $page) => $page->where('canComment', false));
    });
});

describe('performance', function () {
    it('builds the progress map once per lesson page', function (string $type) {
        Enrollment::factory()->for($this->student)->for($this->course)->create();
        $lesson = Lesson::factory()->for($this->first->section)->create(['position' => 3, 'type' => $type]);
        match ($type) {
            'quiz' => Quiz::factory()->for($lesson)->create(),
            'assignment' => Assignment::factory()->for($lesson)->create(),
            default => null,
        };

        DB::enableQueryLog();

        $this->actingAs($this->student)
            ->get(route('learn.lesson', [$this->course->slug, $lesson]))
            ->assertOk();

        $progressMapQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'inner join "sections"'));

        expect($progressMapQueries)->toHaveCount(1);
    })->with(['text', 'quiz', 'assignment']);
});
