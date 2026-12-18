<?php

use App\Http\Controllers\Instructor\AnnouncementController;
use App\Http\Controllers\Instructor\AssignmentController;
use App\Http\Controllers\Instructor\CourseController;
use App\Http\Controllers\Instructor\CourseEnrollCodeController;
use App\Http\Controllers\Instructor\CoursePublicationController;
use App\Http\Controllers\Instructor\CurriculumController;
use App\Http\Controllers\Instructor\EnrollmentController;
use App\Http\Controllers\Instructor\GradebookController;
use App\Http\Controllers\Instructor\GradingController;
use App\Http\Controllers\Instructor\LessonAttachmentController;
use App\Http\Controllers\Instructor\LessonController;
use App\Http\Controllers\Instructor\QuestionController;
use App\Http\Controllers\Instructor\QuizController;
use App\Http\Controllers\Instructor\SectionController;
use App\Http\Controllers\Instructor\StudentController;
use App\Http\Controllers\Instructor\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:instructor,admin'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function () {
        Route::resource('courses', CourseController::class)->except(['show']);

        Route::post('courses/{course}/publication', [CoursePublicationController::class, 'store'])->name('courses.publication.store');
        Route::delete('courses/{course}/publication', [CoursePublicationController::class, 'destroy'])->name('courses.publication.destroy');
        Route::put('courses/{course}/enroll-code', [CourseEnrollCodeController::class, 'update'])->name('courses.enroll-code.update');

        Route::get('courses/{course}/curriculum', [CurriculumController::class, 'edit'])->name('courses.curriculum.edit');
        Route::put('courses/{course}/curriculum', [CurriculumController::class, 'update'])->name('courses.curriculum.update');

        Route::resource('courses.sections', SectionController::class)->shallow()->only(['store', 'update', 'destroy']);
        Route::resource('sections.lessons', LessonController::class)->shallow()->only(['store', 'edit', 'update', 'destroy']);
        Route::resource('lessons.attachments', LessonAttachmentController::class)->shallow()->only(['store', 'destroy']);

        Route::get('courses/{course}/students', [EnrollmentController::class, 'index'])->name('courses.students.index');
        Route::post('courses/{course}/students', [EnrollmentController::class, 'store'])->name('courses.students.store');
        Route::delete('enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

        Route::resource('courses.announcements', AnnouncementController::class)->shallow()->only(['index', 'store', 'update', 'destroy']);

        Route::put('quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
        Route::resource('quizzes.questions', QuestionController::class)->shallow()->only(['store', 'update', 'destroy']);

        Route::get('grading', [GradingController::class, 'index'])->name('grading.index');

        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::post('students/bulk', [\App\Http\Controllers\Instructor\StudentBulkController::class, 'store'])->name('students.bulk.store');
        Route::get('students/bulk/preview', [\App\Http\Controllers\Instructor\StudentBulkController::class, 'preview'])->name('students.bulk.preview');
        Route::get('students/{student}', [StudentController::class, 'show'])->name('students.show');

        Route::put('assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
        Route::get('assignments/{assignment}/submissions', [SubmissionController::class, 'index'])->name('submissions.index');
        Route::put('submissions/{submission}/grade', [SubmissionController::class, 'grade'])->name('submissions.grade');
        Route::get('courses/{course}/gradebook', [GradebookController::class, 'show'])->name('courses.gradebook.show');
        Route::get('courses/{course}/gradebook/export', [GradebookController::class, 'export'])->name('courses.gradebook.export');
    });
