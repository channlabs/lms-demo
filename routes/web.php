<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommentPinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LessonAttachmentDownloadController;
use App\Http\Controllers\LessonVideoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Student\LearnController;
use App\Http\Controllers\SubmissionFileController;
use Illuminate\Support\Facades\Route;

Route::get('courses', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('courses/{course:slug}', [CatalogController::class, 'show'])->name('catalog.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('/', '/dashboard')->name('home');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('lesson-attachments/{attachment}/download', LessonAttachmentDownloadController::class)->name('lesson-attachments.download');
    Route::get('lessons/{lesson}/video', LessonVideoController::class)->name('lesson-videos.show');
    Route::get('submissions/{submission}/file', SubmissionFileController::class)->name('submissions.file');

    Route::get('learn/{course:slug}', [LearnController::class, 'show'])->name('learn.show');
    Route::get('learn/{course:slug}/lessons/{lesson}', [LearnController::class, 'lesson'])
        ->scopeBindings()
        ->name('learn.lesson');

    Route::post('lessons/{lesson}/comments', [CommentController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('comments.store');
    Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('comments/{comment}/pin', [CommentPinController::class, 'store'])->name('comments.pin.store');
    Route::delete('comments/{comment}/pin', [CommentPinController::class, 'destroy'])->name('comments.pin.destroy');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::get('notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
require __DIR__.'/instructor.php';
require __DIR__.'/student.php';
