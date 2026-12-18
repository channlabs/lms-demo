<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Lms\BulkCreateStudents;
use App\Actions\Lms\GenerateParticipantId;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StudentBulkController extends Controller
{
    /**
     * Bulk create students with auto-generated participant IDs.
     */
    public function store(Request $request, BulkCreateStudents $bulkCreate): RedirectResponse
    {
        $validated = $request->validate([
            'batch' => ['required', 'integer', 'min:1', 'max:99'],
            'mode' => ['required', 'string', 'in:names,count'],
            'names' => ['nullable', 'string'],
            'count' => ['nullable', 'integer', 'min:1', 'max:500'],
            'password' => ['nullable', 'string', 'min:6'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
        ]);

        $batch = (int) $validated['batch'];
        $password = $validated['password'] ?: 'password123';
        $courseId = ! empty($validated['course_id']) ? (int) $validated['course_id'] : null;

        $names = [];
        if ($validated['mode'] === 'names') {
            $rawLines = preg_split('/\r\n|\r|\n/', (string) ($validated['names'] ?? '')) ?: [];
            foreach ($rawLines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $names[] = $trimmed;
                }
            }

            if (empty($names)) {
                throw ValidationException::withMessages([
                    'names' => 'Harap masukkan setidaknya satu nama peserta.',
                ]);
            }
        } else {
            $count = (int) ($validated['count'] ?? 1);
            if ($count < 1) {
                throw ValidationException::withMessages([
                    'count' => 'Jumlah peserta minimal 1.',
                ]);
            }
            $names = array_fill(0, $count, '');
        }

        $created = $bulkCreate->handle(
            batch: $batch,
            names: $names,
            password: $password,
            courseId: $courseId,
            enrolledBy: $request->user(),
        );

        return back()
            ->with('bulk_created', [
                'batch' => $batch,
                'count' => count($created),
                'students' => $created,
            ])
            ->with('toast', [
                'type' => 'success',
                'message' => count($created).' peserta berhasil dibuat dengan format DBI.',
            ]);
    }

    /**
     * Preview the next participant ID for a batch.
     */
    public function preview(Request $request, GenerateParticipantId $generator): JsonResponse
    {
        $validated = $request->validate([
            'batch' => ['required', 'integer', 'min:1', 'max:99'],
            'count' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $batch = (int) $validated['batch'];
        $count = (int) ($validated['count'] ?? 3);

        return response()->json([
            'next_id' => $generator->next($batch),
            'preview_ids' => $generator->generate($batch, $count),
        ]);
    }
}

