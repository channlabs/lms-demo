<?php

namespace App\Http\Controllers;

use App\Models\LessonAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonAttachmentDownloadController extends Controller
{
    /**
     * Download an attachment from private storage for users allowed to view its lesson.
     */
    public function __invoke(LessonAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $attachment->lesson);

        return Storage::disk('local')->download($attachment->path, $attachment->name);
    }
}
