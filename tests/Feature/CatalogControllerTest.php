<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Section;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('index', function () {
    it('lists only published public courses, also for guests', function () {
        $listed = Course::factory()->published()->create();
        Course::factory()->create();
        Course::factory()->published()->private()->create();

        $this->get(route('catalog.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/index')
                ->has('courses.data', 1)
                ->where('courses.data.0.id', $listed->id)
                ->missing('courses.data.0.enroll_code'));
    });

    it('filters by search, category and level', function () {
        $category = Category::factory()->create(['slug' => 'design']);
        $match = Course::factory()->published()->for($category)->create(['title' => 'Advanced UI Design', 'level' => 'advanced']);
        Course::factory()->published()->for($category)->create(['title' => 'Basic UI Design', 'level' => 'beginner']);
        Course::factory()->published()->create(['title' => 'Logo Design', 'level' => 'advanced']);

        $this->get(route('catalog.index', ['search' => 'UI', 'category' => 'design', 'level' => 'advanced']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('courses.data', 1)
                ->where('courses.data.0.id', $match->id));
    });

    it('counts only students that still have access', function () {
        $course = Course::factory()->published()->create();
        Enrollment::factory()->for($course)->count(2)->create();
        Enrollment::factory()->for($course)->dropped()->create();

        $this->get(route('catalog.index'))
            ->assertInertia(fn (Assert $page) => $page->where('courses.data.0.students_count', 2));
    });
});

describe('show', function () {
    it('shows the curriculum outline without lesson content', function () {
        $course = Course::factory()->published()->create();
        Lesson::factory()->for(Section::factory()->for($course))->create(['title' => 'Introduction', 'content' => '<p>Secret</p>']);

        $this->get(route('catalog.show', $course->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->component('catalog/show')
                ->where('course.curriculum.0.lessons.0.title', 'Introduction')
                ->missing('course.curriculum.0.lessons.0.content')
                ->missing('course.enroll_code')
                ->where('enrollment', null)
                ->where('canEnroll', true));
    });

    it('shows private published courses to visitors with the link', function () {
        $course = Course::factory()->published()->private()->create();

        $this->get(route('catalog.show', $course->slug))->assertOk();
    });

    it('hides unpublished courses from everyone but their managers', function () {
        $course = Course::factory()->create();

        $this->get(route('catalog.show', $course->slug))->assertNotFound();
        $this->actingAs(User::factory()->student()->create())
            ->get(route('catalog.show', $course->slug))
            ->assertNotFound();
        $this->actingAs($course->instructor)
            ->get(route('catalog.show', $course->slug))
            ->assertInertia(fn (Assert $page) => $page->where('canManage', true));
    });

    it('includes the enrollment of the current student', function () {
        $enrollment = Enrollment::factory()->create(['progress_percent' => 40]);

        $this->actingAs($enrollment->user)
            ->get(route('catalog.show', $enrollment->course->slug))
            ->assertInertia(fn (Assert $page) => $page
                ->where('enrollment.id', $enrollment->id)
                ->where('enrollment.progress_percent', 40));
    });

    it('does not let instructors enroll', function () {
        $course = Course::factory()->published()->create();

        $this->actingAs(User::factory()->instructor()->create())
            ->get(route('catalog.show', $course->slug))
            ->assertInertia(fn (Assert $page) => $page->where('canEnroll', false));
    });
});
