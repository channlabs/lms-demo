<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LessonVideoController extends Controller
{
    /**
     * Stream an uploaded lesson video from private storage (supports range requests for seeking).
     */
    public function __invoke(Lesson $lesson): BinaryFileResponse
    {
        Gate::authorize('view', $lesson);

        abort_unless($lesson->video_path && Storage::disk('local')->exists($lesson->video_path), 404);

        return response()->file(Storage::disk('local')->path($lesson->video_path), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
