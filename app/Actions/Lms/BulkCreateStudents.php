<?php

namespace App\Actions\Lms;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class BulkCreateStudents
{
    public function __construct(
        protected GenerateParticipantId $generator,
        protected EnrollStudent $enrollStudent,
    ) {}

    /**
     * Bulk create students with automatically generated participant IDs.
     *
     * @param  list<string>  $names
     * @return list<array{id: int, participant_id: string, name: string, password: string, email: string|null, enrolled_course: string|null}>
     */
    public function handle(
        int|string $batch,
        array $names,
        string $password = 'password123',
        ?int $courseId = null,
        ?User $enrolledBy = null,
    ): array {
        $count = count($names);
        if ($count === 0) {
            return [];
        }

        $participantIds = $this->generator->generate($batch, $count);
        $course = $courseId ? Course::query()->find($courseId) : null;
        $hashedPassword = Hash::make($password);

        $createdStudents = [];

        DB::transaction(function () use (
            $names,
            $participantIds,
            $password,
            $hashedPassword,
            $course,
            $enrolledBy,
            &$createdStudents,
        ) {
            foreach ($names as $index => $name) {
                $pid = $participantIds[$index];
                $trimmedName = trim($name);
                if ($trimmedName === '') {
                    $trimmedName = 'Peserta '.$pid;
                }

                $email = strtolower($pid).'@peserta.local';

                $user = User::query()->create([
                    'participant_id' => $pid,
                    'batch' => (int) $batch,
                    'name' => $trimmedName,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'role' => UserRole::Student,
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]);

                if ($course) {
                    $this->enrollStudent->handle($user, $course, enrolledBy: $enrolledBy);
                }

                $createdStudents[] = [
                    'id' => $user->id,
                    'participant_id' => $pid,
                    'name' => $trimmedName,
                    'password' => $password,
                    'email' => $email,
                    'enrolled_course' => $course?->title,
                ];
            }
        });

        return $createdStudents;
    }
}

