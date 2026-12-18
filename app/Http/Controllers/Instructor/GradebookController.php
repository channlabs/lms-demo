<?php

namespace App\Http\Controllers\Instructor;

use App\Actions\Lms\BuildGradebook;
use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GradebookController extends Controller
{
    /**
     * Display the grade matrix of the course.
     */
    public function show(Course $course, BuildGradebook $buildGradebook): Response
    {
        Gate::authorize('update', $course);

        return Inertia::render('instructor/courses/gradebook', [
            'course' => CourseResource::make($course),
            'gradebook' => Inertia::defer(fn (): array => $buildGradebook->handle($course)),
        ]);
    }

    /**
     * Download the grade matrix as CSV (opens in Excel with ; as separator).
     */
    public function export(Course $course, BuildGradebook $buildGradebook): StreamedResponse
    {
        Gate::authorize('update', $course);

        $gradebook = $buildGradebook->handle($course);
        $filename = 'grades-'.Str::slug($course->title).'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($gradebook): void {
            $output = fopen('php://output', 'w');

            if ($output === false) {
                return;
            }

            // Byte order mark so Excel reads the file as UTF-8.
            fwrite($output, "\u{FEFF}");

            fputcsv($output, [
                'ID Peserta',
                'Nama',
                'Email',
                'Status',
                'Progres (%)',
                ...array_map(fn (array $column): string => $column['title'], $gradebook['columns']),
                'Rata-rata (%)',
            ], ';', escape: '');

            foreach ($gradebook['rows'] as $row) {
                fputcsv($output, [
                    $row['user']['participant_id'] ?? '',
                    $row['user']['name'],
                    $row['user']['email'],
                    $row['status'],
                    $row['progress'],
                    ...array_map(fn (array $column): string => $row['cells'][$column['key']]['label'], $gradebook['columns']),
                    $row['average'] ?? '',
                ], ';', escape: '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
