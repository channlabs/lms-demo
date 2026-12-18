<?php

namespace Database\Seeders;

use App\Actions\Lms\GenerateParticipantId;
use App\Enums\UserRole;
use App\Models\User;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function __construct(private GenerateParticipantId $participantIdGenerator) {}

    /**
     * Seed admin, instructors, demo student, and realistic Indonesian participants across batches 1-3.
     */
    public function run(): void
    {
        $faker = FakerFactory::create('id_ID');
        $faker->seed(20261218);

        User::factory()->admin()->create([
            'name' => 'Chann Labs Creative Studio',
            'email' => 'chann@channlabs.com',
            'phone' => '081122334455',
            'bio' => 'Administrator utama platform pembelajaran RICH Course.',
        ]);

        $this->seedInstructors();
        $this->seedStudents($faker);
    }

    private function seedInstructors(): void
    {
        $instructors = [
            [
                'name' => 'Instruktur Demo',
                'email' => 'instructor@lms.test',
                'phone' => '081234567890',
                'bio' => 'Instruktur senior pengembangan web full-stack dengan Laravel, React, dan arsitektur cloud.',
            ],
            [
                'name' => 'Rizky Pratama, M.Kom',
                'email' => 'rizky.pratama@lms.test',
                'phone' => '081345678901',
                'bio' => 'Software architect dan praktisi mobile/backend dengan 9 tahun pengalaman membangun aplikasi produksi.',
            ],
            [
                'name' => 'Nadia Kusuma, M.Sc',
                'email' => 'nadia.kusuma@lms.test',
                'phone' => '081567890123',
                'bio' => 'Data scientist dan product lead yang berfokus pada analisis data bisnis, Python, dan machine learning.',
            ],
            [
                'name' => 'Dimas Wijaya',
                'email' => 'dimas.wijaya@lms.test',
                'phone' => '081789012345',
                'bio' => 'Product designer dan digital strategist yang mendampingi tim produk & pemasaran di berbagai startup.',
            ],
        ];

        foreach ($instructors as $instructor) {
            User::factory()->instructor()->create($instructor);
        }
    }

    private function seedStudents(Generator $faker): void
    {
        User::factory()->student()->create([
            'participant_id' => $this->participantIdGenerator->next(1),
            'batch' => 1,
            'name' => 'Peserta Demo',
            'email' => 'student@lms.test',
            'phone' => '081298765432',
            'bio' => 'Peserta aktif program pelatihan intensif Batch 1.',
        ]);

        $batches = [
            1 => ['count' => 15, 'without_email' => 3, 'inactive' => 0, 'days_ago' => [75, 110]],
            2 => ['count' => 18, 'without_email' => 3, 'inactive' => 0, 'days_ago' => [25, 55]],
            3 => ['count' => 12, 'without_email' => 2, 'inactive' => 2, 'days_ago' => [2, 18]],
        ];

        foreach ($batches as $batch => $config) {
            $participantIds = $this->participantIdGenerator->generate($batch, $config['count']);

            foreach ($participantIds as $index => $participantId) {
                $name = $faker->name();
                $hasEmail = $index >= $config['without_email'];
                $isActive = $index < ($config['count'] - $config['inactive']);
                $createdAt = now()->subDays($faker->numberBetween($config['days_ago'][0], $config['days_ago'][1]));

                User::factory()->create([
                    'participant_id' => $participantId,
                    'batch' => $batch,
                    'role' => UserRole::Student,
                    'name' => $name,
                    'email' => $hasEmail ? Str::slug($name, '.').'.'.strtolower($participantId).'@peserta.richcourse.test' : null,
                    'email_verified_at' => $hasEmail ? $createdAt : null,
                    'phone' => '08'.$faker->numerify('##########'),
                    'bio' => $faker->optional(0.4)->sentence(10),
                    'is_active' => $isActive,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}
