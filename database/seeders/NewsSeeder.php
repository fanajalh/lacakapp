<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    public function run(): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();
        $schools = School::orderBy('id')->get();

        if (!$superAdmin) {
            return;
        }

        $articles = [
            [
                'school_id' => null,
                'created_by' => $superAdmin->id,
                'title' => 'Pembukaan Rekrutmen Bersama BKK SMK Se-Banyumas Tahun 2026',
                'slug' => 'pembukaan-rekrutmen-bersama-bkk-smk-banyumas-2026',
                'category' => 'pengumuman',
                'summary' => 'Lebih dari 30 perusahaan mitra industri membuka peluang kerja khusus lulusan SMK melalui portal Lacak.app.',
                'content' => "Bursa Kerja Khusus (BKK) SMK bersama mitra industri regional resmi membuka program Rekrutmen Bersama tahun 2026.\n\nProgram ini terbuka untuk seluruh alumni SMK mitra yang telah melengkapi profil dan mengunggah CV terbaru melalui portal Lacak.app. Peserta dapat memilih lowongan sesuai kompetensi keahlian dan memantau status lamaran secara transparan dari dashboard masing-masing.\n\nPastikan data nomor WhatsApp aktif dan berkas CV dalam format PDF terbaru sebelum melamar.",
                'published_at' => now()->subDays(1),
            ],
            [
                'school_id' => $schools[0]->id ?? null,
                'created_by' => $superAdmin->id,
                'title' => '5 Tips Membuat CV Ramah ATS untuk Fresh Graduate SMK',
                'slug' => '5-tips-membuat-cv-ramah-ats-fresh-graduate-smk',
                'category' => 'tips_karier',
                'summary' => 'Pelajari cara menyusun CV yang rapi, jelas, dan menonjolkan pengalaman PKL serta proyek UKK agar lolos seleksi HRD.',
                'content' => "Banyak lulusan SMK memiliki keahlian teknis yang sangat baik, namun sering gagal di tahap seleksi berkas karena format CV yang kurang terstruktur.\n\n1. Gunakan format satu kolom yang bersih dengan huruf yang mudah dibaca.\n2. Cantumkan pengalaman PKL/Magang beserta tugas nyata yang dikerjakan.\n3. Sertakan proyek UKK atau portofolio digital (GitHub, Figma, website).\n4. Tuliskan keahlian teknis spesifik seperti Laravel, Jaringan Fiber Optik, atau Akuntansi Komputer.\n5. Simpan dokumen dalam format PDF berukuran di bawah 2 MB sebelum diunggah di Lacak.app.",
                'published_at' => now()->subDays(3),
            ],
            [
                'school_id' => $schools[1]->id ?? null,
                'created_by' => $superAdmin->id,
                'title' => 'Tingkat Keterserapan Lulusan SMK Mitra Meningkat di Sektor Teknologi & Industri',
                'slug' => 'tingkat-keterserapan-lulusan-smk-mitra-meningkat',
                'category' => 'berita',
                'summary' => 'Rekap Tracer Study semester ini menunjukkan peningkatan signifikan alumni yang bekerja sesuai jurusan dan berwirausaha.',
                'content' => "Berdasarkan laporan Tracer Study yang dihimpun melalui Lacak.app, mayoritas lulusan SMK mitra berhasil terserap dalam 6 bulan pertama setelah kelulusan.\n\nSelain bekerja di perusahaan teknologi, manufaktur, dan perbankan, tren alumni yang melanjutkan studi ke perguruan tinggi vokasi serta merintis usaha mandiri juga terus bertumbuh.\n\nBKK mengimbau seluruh alumni yang belum mengisi kuesioner Tracer Study untuk segera melengkapi data agar pendampingan karier dan penyaluran lowongan kerja semakin tepat sasaran.",
                'published_at' => now()->subDays(5),
            ],
            [
                'school_id' => $schools[2]->id ?? null,
                'created_by' => $superAdmin->id,
                'title' => 'Kisah Alumni: Dari Magang PKL hingga Menjadi Lead Developer di Startup Lokal',
                'slug' => 'kisah-alumni-dari-magang-pkl-hingga-lead-developer',
                'category' => 'prestasi',
                'summary' => 'Berawal dari program PKL dan rekomendasi BKK sekolah, alumni angkatan 2024 ini kini memimpin tim pengembang web.',
                'content' => "Keaktifan selama mengikuti PKL dan workshop BKK menjadi kunci keberhasilan alumni SMK dalam menembus dunia kerja profesional.\n\nMelalui dokumentasi pengalaman yang rapi di profil alumni serta pemanfaatan informasi lowongan resmi dari BKK, peluang diterima di perusahaan impian terbuka jauh lebih lebar.\n\nJangan ragu mengikuti agenda Job Fair dan pelatihan wawancara kerja yang rutin diadakan sekolah.",
                'published_at' => now()->subDays(8),
            ],
        ];

        foreach ($articles as $article) {
            News::firstOrCreate(['slug' => $article['slug']], [
                ...$article,
                'is_published' => true,
            ]);
        }
    }
}
