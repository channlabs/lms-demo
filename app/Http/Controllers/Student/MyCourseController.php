<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyCourseController extends Controller
{
    /**
     * Display the courses the student is enrolled in.
     */
    public function index(Request $request): Response
    {
        $enrollments = $request->user()
            ->enrollments()
            ->grantingAccess()
            ->with(['course' => fn ($query) => $query->with(['category', 'instructor'])->withCount('lessons')])
            ->whereHas('course')
            ->latest('updated_at')
            ->get();

        return Inertia::render('student/courses/index', [
            'enrollments' => $enrollments->map(fn (Enrollment $enrollment): array => EnrollmentResource::make($enrollment)->resolve()),
        ]);
    }
}
