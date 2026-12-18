<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the course catalog categories in Indonesian, reusing any that already exist.
     */
    public function run(): void
    {
        $categories = [
            'pengembangan-web' => [
                'Pengembangan Web',
                'Membangun situs dan aplikasi web modern, mulai dari dasar HTML/CSS hingga framework full-stack siap produksi.',
            ],
            'data-dan-ai' => [
                'Data Science & AI',
                'Mengolah data bisnis, membangun model analitik, dan menerapkan kecerdasan buatan untuk pengambilan keputusan.',
            ],
            'desain-ui-ux' => [
                'Desain UI/UX',
                'Merancang antarmuka digital yang rapi, aksesibel, dan berpusat pada pengalaman pengguna menggunakan Figma.',
            ],
            'pengembangan-mobile' => [
                'Pengembangan Mobile',
                'Membangun aplikasi Android dan iOS lintas platform dengan performa tinggi dari satu basis kode.',
            ],
            'bisnis-dan-produk' => [
                'Bisnis & Manajemen Produk',
                'Strategi produk digital, prioritas roadmap, dan kepemimpinan tim lintas fungsi.',
            ],
            'pemasaran-digital' => [
                'Pemasaran Digital',
                'Menumbuhkan audiens dan konversi melalui SEO, konten, media sosial, dan kampanye terukur.',
            ],
        ];

        foreach ($categories as $slug => [$name, $description]) {
            Category::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $description],
            );
        }
    }
}
