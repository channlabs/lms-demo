<?php

use App\Http\Controllers\CourseReviewController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\Student\LessonCompletionController;
use App\Http\Controllers\Student\MyCourseController;
use App\Http\Controllers\Student\QuizAnswerController;
use App\Http\Controllers\Student\QuizAttemptController;
use App\Http\Controllers\Student\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:student'])->group(function () {
    Route::get('my-courses', [MyCourseController::class, 'index'])->name('student.courses.index');

    Route::post('courses/{course:slug}/enrollment', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::post('enroll-by-code', [EnrollmentController::class, 'storeByCode'])
        ->middleware('throttle:10,1')
        ->name('enrollments.code');

    Route::post('lessons/{lesson}/completion', [LessonCompletionController::class, 'store'])->name('lessons.completion.store');

    Route::post('quizzes/{quiz}/attempts', [QuizAttemptController::class, 'store'])->name('quiz-attempts.store');
    Route::get('quiz-attempts/{attempt}', [QuizAttemptController::class, 'show'])->name('quiz-attempts.show');
    Route::post('quiz-attempts/{attempt}/submission', [QuizAttemptController::class, 'submit'])->name('quiz-attempts.submit');
    Route::patch('quiz-attempts/{attempt}/answers', [QuizAnswerController::class, 'update'])
        ->middleware('throttle:120,1')
        ->name('quiz-attempts.answers.update');

    Route::post('courses/{course:slug}/reviews', [CourseReviewController::class, 'store'])->name('reviews.store');
    Route::delete('reviews/{review}', [CourseReviewController::class, 'destroy'])->name('reviews.destroy');

    Route::post('assignments/{assignment}/submission', [SubmissionController::class, 'store'])->name('submissions.store');
});
