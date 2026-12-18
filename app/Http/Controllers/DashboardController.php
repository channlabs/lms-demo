<?php

namespace App\Http\Controllers;

use App\Actions\Lms\BuildStudentDashboard;
use App\Actions\Lms\BuildTeachingDashboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the learning overview to students and the teaching overview to instructors and admins.
     *
     * Admins see every course; instructors only the ones they teach.
     */
    public function __invoke(Request $request, BuildStudentDashboard $buildStudentDashboard, BuildTeachingDashboard $buildTeachingDashboard): Response
    {
        $user = $request->user();

        if ($user->isStudent()) {
            return Inertia::render('dashboard', [
                'view' => 'student',
                'student' => $buildStudentDashboard->handle($user),
            ]);
        }

        return Inertia::render('dashboard', [
            'view' => 'teaching',
            'scope' => $user->isAdmin() ? 'platform' : 'own',
            'teaching' => $buildTeachingDashboard->handle($user->isAdmin() ? null : $user),
        ]);
    }
}
