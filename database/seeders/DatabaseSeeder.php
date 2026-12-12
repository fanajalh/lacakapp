<?php

namespace Database\Seeders;

use App\Models\AlumniExperience;
use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Sekolah (Multi-Tenant)
        $schoolsData = [
            [
                'name' => 'SMKN 1 Teknologi Purwokerto',
                'code' => 'SMKN1PWT',
                'email' => 'bkk@smkn1pwt.sch.id',
                'phone' => '0281-635123',
                'address' => 'Jl. Dr. Soeparno No. 1, Purwokerto, Banyumas',
                'is_active' => true,
            ],
            [
                'name' => 'SMK Telkom Purwokerto',
                'code' => 'SMKTELKOM',
                'email' => 'bkk@smktelkom-pwt.sch.id',
                'phone' => '0281-632138',
                'address' => 'Jl. DI Panjaitan No. 128, Purwokerto, Banyumas',
                'is_active' => true,
            ],
            [
                'name' => 'SMKN 2 Bisnis & Pariwisata',
                'code' => 'SMKN2BNS',
                'email' => 'bkk@smkn2bns.sch.id',
                'phone' => '0281-640987',
                'address' => 'Jl. Jend. Gatot Subroto No. 81, Purwokerto, Banyumas',
                'is_active' => true,
            ],
        ];

        $schools = [];
        foreach ($schoolsData as $data) {
            $schools[] = School::firstOrCreate(['code' => $data['code']], $data);
        }

        // 2. Super Admin Pusat
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@lacak.app'],
            [
                'name' => 'Super Admin Pusat',
                'role' => 'super_admin',
                'school_id' => null,
                'password' => Hash::make('Admin#123'),
                'email_verified_at' => now(),
            ]
        );

        // 3. Admin BKK per Sekolah & Master Jurusan
        $majorsBySchool = [
            [
                ['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak'],
                ['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan'],
                ['code' => 'TKR', 'name' => 'Teknik Kendaraan Ringan'],
            ],
            [
                ['code' => 'PPLG', 'name' => 'Pengembangan Perangkat Lunak dan Gim'],
                ['code' => 'TJKT', 'name' => 'Teknik Jaringan Komputer dan Telekomunikasi'],
                ['code' => 'DKV', 'name' => 'Desain Komunikasi Visual'],
            ],
            [
                ['code' => 'AKL', 'name' => 'Akuntansi dan Keuangan Lembaga'],
                ['code' => 'MPLB', 'name' => 'Manajemen Perkantoran dan Layanan Bisnis'],
                ['code' => 'PH', 'name' => 'Perhotelan'],
            ],
        ];

        $admins = [];
        $allMajors = [];

        foreach ($schools as $index => $school) {
            $admins[$school->id] = User::firstOrCreate(
                ['email' => 'bkk' . ($index + 1) . '@smk.sch.id'],
                [
                    'name' => 'Admin BKK ' . $school->name,
                    'role' => 'admin_bkk',
                    'school_id' => $school->id,
                    'password' => Hash::make('Admin#123'),
                    'email_verified_at' => now(),
                ]
            );

            foreach ($majorsBySchool[$index] as $majorData) {
                $allMajors[$school->id][] = MasterMajor::firstOrCreate(
                    ['school_id' => $school->id, 'code' => $majorData['code']],
                    ['name' => $majorData['name']]
                );
            }
        }

        // 4. Lowongan Kerja (Pusat/Global + Per Sekolah)
        $globalJob = JobVacancy::firstOrCreate(
            ['title' => 'Junior Web Developer (Laravel)', 'company_name' => 'PT Griyasoft Nusantara'],
            [
                'school_id' => null, // Global - tampil ke semua SMK
                'created_by' => $superAdmin->id,
                'location' => 'Purwokerto / Hybrid',
                'description' => 'Dicari lulusan SMK jurusan RPL/PPLG/TKJ yang memiliki minat kuat di pengembangan aplikasi web menggunakan PHP & Laravel. Tersedia program mentoring 3 bulan untuk fresh graduate.',
                'requirements' => "- Lulusan SMK semua jurusan (diutamakan RPL/PPLG/TKJ)\n- Menguasai dasar HTML, CSS, PHP, dan MySQL\n- Pernah membuat proyek sederhana dengan Laravel\n- Komunikatif dan siap bekerja dalam tim",
                'is_active' => true,
                'expires_at' => now()->addMonths(2)->toDateString(),
            ]
        );

        $schoolJobs = [];
        $jobTemplates = [
            [
                'title' => 'Teknisi Jaringan & Fiber Optik',
                'company_name' => 'PT Telkom Akses Regional Jateng',
                'location' => 'Banyumas & Sekitarnya',
                'description' => 'Bergabung bersama tim instalasi dan pemeliharaan jaringan fiber optik untuk wilayah Jawa Tengah bagian selatan.',
                'requirements' => "- Lulusan SMK TKJ / TJKT\n- Memiliki SIM C\n- Tidak takut ketinggian\n- Bersedia ditempatkan di area Banyumas",
            ],
            [
                'title' => 'UI/UX & Graphic Designer Intern',
                'company_name' => 'Studio Kreatif Banyumas',
                'location' => 'Purwokerto',
                'description' => 'Kesempatan magang berbayar dan peluang karyawan tetap untuk alumni kreatif yang menguasai Figma dan desain konten digital.',
                'requirements' => "- Lulusan SMK DKV / PPLG / Multimedia\n- Menguasai Figma / Adobe Illustrator\n- Melampirkan tautan portofolio di CV",
            ],
            [
                'title' => 'Staff Administrasi & Akuntansi',
                'company_name' => 'CV Sinar Mas Abadi',
                'location' => 'Purwokerto Timur',
                'description' => 'Mengelola pembukuan harian, faktur penjualan, serta laporan kas operasional perusahaan.',
                'requirements' => "- Lulusan SMK AKL / MPLB\n- Mahir Microsoft Excel\n- Teliti, jujur, dan disiplin",
            ],
        ];

        foreach ($schools as $index => $school) {
            $tpl = $jobTemplates[$index];
            $schoolJobs[$school->id] = JobVacancy::firstOrCreate(
                ['title' => $tpl['title'], 'school_id' => $school->id],
                [
                    'created_by' => $admins[$school->id]->id,
                    'company_name' => $tpl['company_name'],
                    'location' => $tpl['location'],
                    'description' => $tpl['description'],
                    'requirements' => $tpl['requirements'],
                    'is_active' => true,
                    'expires_at' => now()->addDays(45)->toDateString(),
                ]
            );
        }

        // 5. Kegiatan / Event BKK (Pusat + Per Sekolah)
        $globalEvent = Event::firstOrCreate(
            ['slug' => 'job-fair-smk-banyumas-2026'],
            [
                'school_id' => null, // Global - tampil ke semua SMK
                'created_by' => $superAdmin->id,
                'title' => 'Job Fair Akbar BKK SMK Banyumas',
                'description' => 'Bursa kerja tahunan menghadirkan lebih dari 30 perusahaan manufaktur, teknologi, perhotelan, dan perbankan. Bawa CV terbaikmu untuk langsung walk-in interview!',
                'event_type' => 'job_fair',
                'location_type' => 'offline',
                'location_details' => 'GOR Satria Purwokerto, Jl. Prof. Dr. Suharso',
                'start_date' => now()->addDays(14)->setTime(8, 0),
                'end_date' => now()->addDays(15)->setTime(16, 0),
                'is_active' => true,
            ]
        );

        $schoolEvents = [];
        foreach ($schools as $index => $school) {
            $title = 'Workshop Persiapan Wawancara & CV ATS - ' . $school->code;
            $schoolEvents[$school->id] = Event::firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'school_id' => $school->id,
                    'created_by' => $admins[$school->id]->id,
                    'title' => $title,
                    'description' => 'Pelatihan intensif menyusun CV ramah ATS dan simulasi wawancara kerja bersama HRD praktisi industri.',
                    'event_type' => $index === 1 ? 'bootcamp' : 'training',
                    'location_type' => $index === 0 ? 'hybrid' : 'online',
                    'location_details' => $index === 0 ? 'Aula Sekolah & Zoom Meeting' : 'Zoom Meeting (Link dikirim setelah daftar)',
                    'start_date' => now()->addDays(7 + $index * 3)->setTime(9, 0),
                    'end_date' => now()->addDays(7 + $index * 3)->setTime(12, 0),
                    'is_active' => true,
                ]
            );
        }

        // 6. Alumni Demo + Profil + Tracer Study (4 status) + Lamaran + Event
        $demoAlumni = [
            ['name' => 'Rizky Pratama', 'nisn' => '0051234501', 'email' => 'alumni1@smk.sch.id', 'school_idx' => 0, 'status' => 'bekerja', 'salary' => 'umr_-_5_juta'],
            ['name' => 'Siti Nurhaliza', 'nisn' => '0051234502', 'email' => 'alumni2@smk.sch.id', 'school_idx' => 0, 'status' => 'kuliah', 'salary' => null],
            ['name' => 'Budi Santoso', 'nisn' => '0051234503', 'email' => 'alumni3@smk.sch.id', 'school_idx' => 0, 'status' => 'wirausaha', 'salary' => null],
            ['name' => 'Dewi Anggraini', 'nisn' => '0051234504', 'email' => 'alumni4@smk.sch.id', 'school_idx' => 0, 'status' => 'belum_bekerja', 'salary' => null],
            ['name' => 'Fajar Nugroho', 'nisn' => '0051234505', 'email' => 'alumni5@smk.sch.id', 'school_idx' => 1, 'status' => 'bekerja', 'salary' => '5_-_10_juta'],
            ['name' => 'Aulia Rahma', 'nisn' => '0051234506', 'email' => 'alumni6@smk.sch.id', 'school_idx' => 1, 'status' => 'kuliah', 'salary' => null],
            ['name' => 'Dimas Saputra', 'nisn' => '0051234507', 'email' => 'alumni7@smk.sch.id', 'school_idx' => 1, 'status' => 'belum_bekerja', 'salary' => null],
            ['name' => 'Putri Wulandari', 'nisn' => '0051234508', 'email' => 'alumni8@smk.sch.id', 'school_idx' => 2, 'status' => 'bekerja', 'salary' => 'umr_-_5_juta'],
            ['name' => 'Hendra Wijaya', 'nisn' => '0051234509', 'email' => 'alumni9@smk.sch.id', 'school_idx' => 2, 'status' => 'wirausaha', 'salary' => null],
        ];

        foreach ($demoAlumni as $i => $row) {
            $school = $schools[$row['school_idx']];
            $major = $allMajors[$school->id][$i % count($allMajors[$school->id])];

            $user = User::firstOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'nisn' => $row['nisn'],
                    'role' => 'alumni',
                    'school_id' => $school->id,
                    'password' => Hash::make('Alumni#123'),
                    'email_verified_at' => now(),
                ]
            );

            $profile = AlumniProfile::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'major_id' => $major->id,
                    'graduation_year' => 2024 + ($i % 2),
                    'phone_number' => '0812345678' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                    'about_me' => 'Lulusan ' . $major->name . ' dari ' . $school->name . ' yang antusias mengembangkan karier di bidang keahlian.',
                    'skills' => ['Komunikasi', 'Microsoft Office', $major->code],
                ]
            );

            if ($profile->experiences()->count() === 0) {
                AlumniExperience::create([
                    'alumni_profile_id' => $profile->id,
                    'company_name' => 'PT Mitra Industri Purwokerto',
                    'position' => 'Peserta PKL / Magang',
                    'description' => 'Menyelesaikan praktik kerja lapangan selama 6 bulan dengan predikat sangat baik.',
                    'start_date' => now()->subMonths(18)->toDateString(),
                    'end_date' => now()->subMonths(12)->toDateString(),
                    'is_current' => false,
                ]);
            }

            if (!$profile->tracerSubmission) {
                $submission = TracerSubmission::create([
                    'alumni_profile_id' => $profile->id,
                    'status' => $row['status'],
                    'notes' => $row['status'] === 'belum_bekerja'
                        ? 'Sedang aktif melamar pekerjaan di bidang sesuai jurusan dan mengikuti pelatihan BKK.'
                        : null,
                    'submitted_at' => now()->subDays($i * 2),
                    'created_at' => now()->subDays($i * 2),
                ]);

                if ($row['status'] === 'bekerja') {
                    $submission->work()->create([
                        'location_scale' => $i % 2 === 0 ? 'dalam_kota' : 'luar_kota',
                        'location_country' => 'dalam_negeri',
                        'field_of_work' => 'Teknologi Informasi & Industri',
                        'salary_range' => $row['salary'],
                        'company_name' => 'PT Maju Bersama Teknologi',
                        'position' => 'Staff Junior',
                        'start_date' => now()->subMonths(6)->toDateString(),
                        'is_linear' => true,
                    ]);
                } elseif ($row['status'] === 'kuliah') {
                    $submission->study()->create([
                        'university_name' => 'Universitas Jenderal Soedirman',
                        'study_program' => 'Teknik Informatika',
                        'enrollment_date' => now()->subMonths(8)->toDateString(),
                        'is_linear' => true,
                    ]);
                } elseif ($row['status'] === 'wirausaha') {
                    $submission->entrepreneur()->create([
                        'ownership_type' => $i % 2 === 0 ? 'sendiri' : 'orang_tua',
                        'employee_count' => 3,
                        'monthly_omset_range' => '5_-_15_juta',
                        'business_type' => 'Jasa Digital & Kuliner UMKM',
                    ]);
                }
            }

            // Sample lamaran & event participation
            if ($row['status'] === 'belum_bekerja' || $i === 0) {
                $sampleCvPath = 'job_applications/cv/sample-cv.pdf';
                if (!Storage::disk('public')->exists($sampleCvPath)) {
                    Storage::disk('public')->put($sampleCvPath, $this->buildSampleCvPdf());
                }

                JobApplication::firstOrCreate(
                    ['job_vacancy_id' => $globalJob->id, 'user_id' => $user->id],
                    [
                        'cv_url' => $sampleCvPath,
                        'cover_letter' => 'Saya sangat tertarik bergabung pada posisi ini dan siap berkontribusi penuh.',
                        'status' => $i === 0 ? 'accepted' : ($i === 3 ? 'reviewed' : 'pending'),
                        'admin_notes' => $i === 0 ? 'Selamat! Lanjut tahap onboarding.' : ($i === 3 ? 'CV sedang diteruskan ke HRD.' : null),
                    ]
                );
            }

            EventParticipant::firstOrCreate(
                ['event_id' => $globalEvent->id, 'user_id' => $user->id],
                ['status' => $i % 3 === 0 ? 'attended' : 'registered']
            );
        }

        $this->call(NewsSeeder::class);
    }

    private function buildSampleCvPdf(): string
    {
        $lines = [
            'CURRICULUM VITAE - CONTOH BERKAS PELAMAR BKK',
            'Platform Lacak.app - BKK & Tracer Study SMK',
            '------------------------------------------------------------',
            'Pendidikan : Lulusan SMK Mitra Lacak.app',
            'Keahlian   : Pengembangan Web, Jaringan Komputer, Administrasi',
            'Pengalaman : Praktik Kerja Lapangan (PKL) 6 Bulan di Industri',
            'Catatan    : Ini adalah berkas CV contoh bawaan data demo.',
        ];

        $stream = "BT\n/F1 14 Tf\n50 760 Td\n(" . $lines[0] . ") Tj\n/F1 10 Tf\n";
        for ($i = 1; $i < count($lines); $i++) {
            $stream .= "0 -22 Td\n(" . $lines[$i] . ") Tj\n";
        }
        $stream .= "ET\n";

        $objects = [
            "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
            "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
            "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n",
            "4 0 obj\n<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream\nendobj\n",
            "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

        return $pdf;
    }
}
