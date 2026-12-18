<?php

namespace App\Http\Controllers\Instructor;

use App\Concerns\StoresUploadedFiles;
use App\Http\Controllers\Controller;
use App\Http\Requests\Instructor\StoreLessonAttachmentRequest;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class LessonAttachmentController extends Controller
{
    use StoresUploadedFiles;

    /**
     * Upload an attachment to private storage.
     */
    public function store(StoreLessonAttachmentRequest $request, Lesson $lesson): RedirectResponse
    {
        $file = $request->file('file');

        $lesson->attachments()->create([
            'name' => $file->getClientOriginalName(),
            'path' => $this->storeUpload($file, 'lesson-attachments', 'local'),
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attachment uploaded.')]);

        return back();
    }

    /**
     * Delete the attachment and its stored file.
     */
    public function destroy(LessonAttachment $attachment): RedirectResponse
    {
        Gate::authorize('update', $attachment->lesson->course);

        $attachment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Attachment deleted.')]);

        return back();
    }
}
