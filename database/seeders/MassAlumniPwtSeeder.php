<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\News;
use App\Models\School;
use App\Models\User;
use App\Services\DashboardCacheService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MassAlumniPwtSeeder extends Seeder
{
    public function run(): void
    {
        if (School::count() === 0) {
            $this->call(DatabaseSeeder::class);
        }

        // Tambah sekolah SMK Purwokerto ekstra agar simulasi 10.000 alumni realistis lintas sekolah di PWT
        $pwtSchools = [
            [
                'name' => 'SMKN 1 Teknologi Purwokerto',
                'code' => 'SMKN1PWT',
                'email' => 'bkk@smkn1pwt.sch.id',
                'phone' => '0281-635123',
                'address' => 'Jl. Dr. Soeparno No. 1, Purwokerto, Banyumas',
                'majors' => [
                    ['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak'],
                    ['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan'],
                    ['code' => 'TKR', 'name' => 'Teknik Kendaraan Ringan'],
                    ['code' => 'TITL', 'name' => 'Teknik Instalasi Tenaga Listrik'],
                    ['code' => 'TPM', 'name' => 'Teknik Pemesinan'],
                ],
            ],
            [
                'name' => 'SMK Telkom Purwokerto',
                'code' => 'SMKTELKOM',
                'email' => 'bkk@smktelkom-pwt.sch.id',
                'phone' => '0281-632138',
                'address' => 'Jl. DI Panjaitan No. 128, Purwokerto, Banyumas',
                'majors' => [
                    ['code' => 'PPLG', 'name' => 'Pengembangan Perangkat Lunak dan Gim'],
                    ['code' => 'TJKT', 'name' => 'Teknik Jaringan Komputer dan Telekomunikasi'],
                    ['code' => 'DKV', 'name' => 'Desain Komunikasi Visual'],
                ],
            ],
            [
                'name' => 'SMKN 2 Bisnis & Pariwisata',
                'code' => 'SMKN2BNS',
                'email' => 'bkk@smkn2bns.sch.id',
                'phone' => '0281-640987',
                'address' => 'Jl. Jend. Gatot Subroto No. 81, Purwokerto, Banyumas',
                'majors' => [
                    ['code' => 'AKL', 'name' => 'Akuntansi dan Keuangan Lembaga'],
                    ['code' => 'MPLB', 'name' => 'Manajemen Perkantoran dan Layanan Bisnis'],
                    ['code' => 'PH', 'name' => 'Perhotelan'],
                    ['code' => 'BDP', 'name' => 'Bisnis Daring dan Pemasaran'],
                ],
            ],
            [
                'name' => 'SMKN 3 Purwokerto',
                'code' => 'SMKN3PWT',
                'email' => 'bkk@smkn3pwt.sch.id',
                'phone' => '0281-637412',
                'address' => 'Jl. A. Yani No. 70, Purwokerto Utara, Banyumas',
                'majors' => [
                    ['code' => 'KUL', 'name' => 'Kuliner'],
                    ['code' => 'TBS', 'name' => 'Tata Busana'],
                    ['code' => 'KCR', 'name' => 'Tata Kecantikan Kulit dan Rambut'],
                    ['code' => 'PH', 'name' => 'Perhotelan'],
                ],
            ],
            [
                'name' => 'SMK Wiworotomo Purwokerto',
                'code' => 'SMKWIWORO',
                'email' => 'bkk@smkwiworotomo-pwt.sch.id',
                'phone' => '0281-632874',
                'address' => 'Jl. Laksda Yos Sudarso No. 3, Karanglewas, Purwokerto',
                'majors' => [
                    ['code' => 'TKR', 'name' => 'Teknik Kendaraan Ringan Otomotif'],
                    ['code' => 'TBSM', 'name' => 'Teknik dan Bisnis Sepeda Motor'],
                    ['code' => 'TPM', 'name' => 'Teknik Pemesinan'],
                    ['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan'],
                ],
            ],
            [
                'name' => 'SMK Kesatrian Purwokerto',
                'code' => 'SMKKESATRIAN',
                'email' => 'bkk@smkkesatrian-pwt.sch.id',
                'phone' => '0281-635912',
                'address' => 'Jl. Kesatrian No. 62, Purwokerto Timur, Banyumas',
                'majors' => [
                    ['code' => 'RPL', 'name' => 'Rekayasa Perangkat Lunak'],
                    ['code' => 'AKL', 'name' => 'Akuntansi dan Keuangan Lembaga'],
                    ['code' => 'OTKP', 'name' => 'Otomatisasi dan Tata Kelola Perkantoran'],
                    ['code' => 'TKJ', 'name' => 'Teknik Komputer dan Jaringan'],
                ],
            ],
            [
                'name' => 'SMK Muhammadiyah 1 Purwokerto',
                'code' => 'SMKMUH1PWT',
                'email' => 'bkk@smkmuh1pwt.sch.id',
                'phone' => '0281-634210',
                'address' => 'Jl. Prof. Dr. Suharso, Purwokerto Timur, Banyumas',
                'majors' => [
                    ['code' => 'AKL', 'name' => 'Akuntansi dan Keuangan Lembaga'],
                    ['code' => 'BDP', 'name' => 'Bisnis Daring dan Pemasaran'],
                    ['code' => 'DKV', 'name' => 'Desain Komunikasi Visual'],
                ],
            ],
        ];

        $adminPasswordHash = Hash::make('Admin#123');
        $schoolRecords = [];
        $majorsBySchool = [];

        foreach ($pwtSchools as $idx => $spec) {
            $school = School::firstOrCreate(
                ['code' => $spec['code']],
                [
                    'name' => $spec['name'],
                    'email' => $spec['email'],
                    'phone' => $spec['phone'],
                    'address' => $spec['address'],
                    'is_active' => true,
                ]
            );
            $schoolRecords[] = $school;

            User::firstOrCreate(
                ['email' => 'bkk'.($idx + 1).'@smk.sch.id'],
                [
                    'name' => 'Admin BKK '.$school->name,
                    'role' => 'admin_bkk',
                    'school_id' => $school->id,
                    'password' => $adminPasswordHash,
                    'email_verified_at' => now(),
                ]
            );

            foreach ($spec['majors'] as $m) {
                $majorsBySchool[$school->id][] = MasterMajor::firstOrCreate(
                    ['school_id' => $school->id, 'code' => $m['code']],
                    ['name' => $m['name']]
                );
            }
        }

        // Pastikan cukup banyak lowongan, kegiatan, dan berita agar pagination/scroll load-more 3x3 & 10 baris bisa diuji nyata
        $superAdminId = User::where('role', 'super_admin')->value('id') ?? User::firstOrFail()->id;

        $extraJobs = [
            ['Operator Produksi & CNC', 'PT Astra Otoparts Banyumas', 'Purwokerto Selatan'],
            ['Customer Service & Kasir', 'Rita SuperMall Purwokerto', 'Purwokerto Timur'],
            ['IT Support & Helpdesk', 'RSUD Prof. Dr. Margono Soekarjo', 'Purwokerto Selatan'],
            ['Front Office & Housekeeping', 'Hotel Aston Imperium Purwokerto', 'Purwokerto Utara'],
            ['Mekanik Sepeda Motor AHASS', 'PT Astra International Honda Jateng', 'Purwokerto Barat'],
            ['Staff Pajak & Pembukuan', 'Kantor Akuntan Publik Banyumas', 'Purwokerto Timur'],
            ['Social Media & Content Creator', 'Banyumas Digital Studio', 'Purwokerto'],
            ['Teknisi Listrik Industri', 'PT PLN Tarakan Area Banyumas', 'Sokaraja, Banyumas'],
            ['Quality Control Pangan', 'PT Indofood CBP Sukses Makmur', 'Cilacap / Purwokerto'],
            ['Administrasi Gudang & Logistik', 'PT Pos Logistik Indonesia', 'Purwokerto Barat'],
        ];

        foreach ($extraJobs as $i => [$title, $company, $loc]) {
            JobVacancy::firstOrCreate(
                ['title' => $title, 'company_name' => $company],
                [
                    'school_id' => $i % 3 === 0 ? null : $schoolRecords[$i % count($schoolRecords)]->id,
                    'created_by' => $superAdminId,
                    'location' => $loc,
                    'description' => "Dibuka kesempatan berkarier sebagai {$title} di {$company} untuk lulusan SMK wilayah Purwokerto dan Banyumas.",
                    'requirements' => "- Lulusan SMK sederajat\n- Disiplin, jujur, dan mampu bekerja dalam tim\n- Melampirkan CV terbaru dalam format PDF",
                    'is_active' => true,
                    'expires_at' => now()->addDays(30 + $i)->toDateString(),
                ]
            );
        }

        $extraEvents = [
            ['Bursa Kerja Industri Manufaktur Banyumas', 'job_fair', 'offline', 'Auditorium SMKN 1 Purwokerto'],
            ['Pelatihan Persiapan Kerja & Tes Psikotes PT AHM', 'training', 'offline', 'Aula SMK Wiworotomo Purwokerto'],
            ['Bootcamp Laravel & REST API untuk Alumni SMK', 'bootcamp', 'hybrid', 'Lab Telkom & Zoom Meeting'],
            ['Webinar Karier Digital & Freelance Desain', 'webinar', 'online', 'Zoom Meeting'],
            ['Campus & Career Expo Purwokerto', 'job_fair', 'offline', 'GOR Satria Purwokerto'],
            ['Seminar Kewirausahaan UMKM Muda Banyumas', 'training', 'offline', 'Aula SMKN 2 Purwokerto'],
            ['Simulasi Interview HRD Perusahaan Multinasional', 'training', 'hybrid', 'SMK Kesatrian & Google Meet'],
            ['Rekrutmen Bersama Industri Perhotelan Jawa Tengah', 'job_fair', 'offline', 'Hotel Java Heritage Purwokerto'],
        ];

        foreach ($extraEvents as $i => [$title, $evType, $locType, $locDetail]) {
            $slug = Str::slug($title);
            Event::firstOrCreate(
                ['slug' => $slug],
                [
                    'school_id' => $i % 2 === 0 ? null : $schoolRecords[$i % count($schoolRecords)]->id,
                    'created_by' => $superAdminId,
                    'title' => $title,
                    'description' => "Kegiatan resmi {$title} untuk alumni SMK Purwokerto dan sekitarnya. Daftar untuk mendapatkan e-ticket QR kehadiran.",
                    'event_type' => $evType,
                    'location_type' => $locType,
                    'location_details' => $locDetail,
                    'start_date' => now()->addDays(5 + $i * 2)->setTime(9, 0),
                    'end_date' => now()->addDays(5 + $i * 2)->setTime(15, 0),
                    'is_active' => true,
                ]
            );
        }

        $extraNews = [
            ['Rekrutmen Bersama Mitra Industri Banyumas Dibuka', 'berita', 'Puluhan posisi tersedia untuk alumni SMK wilayah Purwokerto pada kuartal ini.'],
            ['Tips Menyusun CV ATS Friendly bagi Fresh Graduate SMK', 'tips_karier', 'Panduan praktis menonjolkan pengalaman PKL dan keahlian jurusan di CV.'],
            ['Jadwal Pembekalan Siap Kerja Alumni Tahun Lulus 2026', 'pengumuman', 'Seluruh calon alumni SMK mitra diimbau mengikuti sesi pembekalan BKK.'],
            ['Kisah Sukses Alumni SMKN 1 Purwokerto Berkarier di Perusahaan Nasional', 'prestasi', 'Berawal dari program magang BKK, alumni RPL kini dipercaya menjadi lead developer.'],
            ['Panduan Pengisian Tracer Study 2026 untuk Lulusan Baru', 'pengumuman', 'Cara melaporkan status bekerja, kuliah, maupun wirausaha hanya dalam 2 menit.'],
            ['5 Kesalahan Umum Saat Wawancara Kerja Pertama dan Cara Menghindarinya', 'tips_karier', 'Simak hal penting sebelum datang ke sesi wawancara bersama HRD perusahaan mitra.'],
            ['Kerja Sama Baru BKK Purwokerto dengan Perusahaan Otomotif Jawa Tengah', 'berita', 'Penandatanganan MoU penyaluran tenaga kerja terampil untuk jurusan TKR dan TBSM.'],
            ['Alumni SMK Telkom Purwokerto Raih Pendanaan Startup Muda Banyumas', 'prestasi', 'Usaha rintisan jasa digital alumni binaan BKK berhasil menembus inkubasi regional.'],
            ['Persiapan Berkas Sebelum Menghadiri Job Fair GOR Satria', 'tips_karier', 'Pastikan e-ticket QR dan berkas CV PDF Anda sudah siap sebelum masuk lokasi acara.'],
            ['Informasi Layanan Legalisir & Rekomendasi BKK Sekolah', 'pengumuman', 'Jadwal pelayanan administrasi alumni di masing-masing BKK sekolah mitra.'],
        ];

        foreach ($extraNews as $i => [$title, $cat, $summary]) {
            $slug = Str::slug($title);
            News::firstOrCreate(
                ['slug' => $slug],
                [
                    'school_id' => $i % 3 === 0 ? null : $schoolRecords[$i % count($schoolRecords)]->id,
                    'created_by' => $superAdminId,
                    'title' => $title,
                    'category' => $cat,
                    'summary' => $summary,
                    'content' => $summary."\n\nInformasi ini dipublikasikan oleh pengelola BKK SMK Purwokerto untuk mendukung kelancaran penelusuran alumni dan penyaluran kerja lulusan.",
                    'is_published' => true,
                    'published_at' => now()->subDays($i + 1),
                ]
            );
        }

        // Hitung berapa user alumni simulasi yang perlu ditambahkan agar genap 10.000 user simulasi
        $targetTotal = 10000;
        $existingSimulated = User::where('email', 'like', 'alumni.pwt.%@smk.sch.id')->count();
        $remaining = max(0, $targetTotal - $existingSimulated);

        if ($remaining === 0) {
            $this->command?->info("Simulasi {$targetTotal} alumni Purwokerto sudah tersedia.");
            app(DashboardCacheService::class)->invalidateSchools();
            app(DashboardCacheService::class)->invalidateSharedContent();

            return;
        }

        $firstNames = [
            'Aditya', 'Rizky', 'Nadia', 'Siti', 'Bagas', 'Putri', 'Fajar', 'Dimas', 'Aulia', 'Hendra',
            'Dewi', 'Bayu', 'Anisa', 'Wahyu', 'Intan', 'Ilham', 'Taufik', 'Rina', 'Yoga', 'Lestari',
            'Arif', 'Nanda', 'Gilang', 'Rani', 'Galih', 'Salsa', 'Farhan', 'Tiara', 'Eko', 'Fitri',
            'Alif', 'Dinda', 'Satria', 'Melati', 'Rama', 'Citra', 'Agus', 'Wulan', 'Teguh', 'Yuni',
        ];
        $lastNames = [
            'Pratama', 'Saputra', 'Nugroho', 'Wijaya', 'Santoso', 'Rahmawati', 'Kusuma', 'Purnomo',
            'Permana', 'Setyawan', 'Hidayat', 'Utami', 'Maulana', 'Wulandari', 'Kurniawan', 'Susanto',
            'Febrianti', 'Ningsih', 'Hartono', 'Puspita', 'Ramadhan', 'Cahyono', 'Anggraini', 'Prabowo',
        ];
        $companies = [
            'PT Griyasoft Nusantara Purwokerto', 'PT Telkom Akses Banyumas', 'PT Astra Honda Motor',
            'Rita SuperMall Purwokerto', 'Hotel Aston Imperium Purwokerto', 'RSUD Prof. Dr. Margono Soekarjo',
            'PT Indomarco Prismatama', 'PT Sumber Alfaria Trijaya', 'Bank Jateng Cabang Purwokerto',
            'CV Sinar Mas Abadi', 'PT Karya Mandiri Banyumas', 'PT Pos Indonesia Purwokerto',
        ];
        $universities = [
            'Universitas Jenderal Soedirman (Unsoed)', 'Telkom University Purwokerto',
            'Universitas Muhammadiyah Purwokerto', 'UIN Prof. K.H. Saifuddin Zuhri Purwokerto',
            'Universitas Amikom Purwokerto', 'Politeknik Negeri Semarang',
        ];
        $studyPrograms = [
            'Teknik Informatika', 'Sistem Informasi', 'Akuntansi', 'Manajemen',
            'Teknik Mesin', 'Teknik Elektro', 'Pariwisata', 'Ilmu Komunikasi',
        ];
        $businessTypes = [
            'Kedai Kopi & Kuliner Lokal', 'Bengkel Motor & Sparepart', 'Jasa Desain & Percetakan',
            'Toko Online Fashion & Aksesoris', 'Servis Laptop, HP & Jaringan', 'Laundry & Jasa Harian',
        ];
        $workPositions = ['Staff Operasional', 'Teknisi Lapangan', 'Junior Developer', 'Staff Administrasi', 'Kasir & Frontliner', 'Operator Produksi'];
        $salaryRanges = ['<_umr', 'umr_-_5_juta', '5_-_10_juta', '>_10_juta'];
        $omsetRanges = ['<_5_juta', '5_-_15_juta', '>_15_juta'];
        $tracerStatuses = ['bekerja', 'bekerja', 'bekerja', 'bekerja', 'bekerja', 'kuliah', 'kuliah', 'wirausaha', 'belum_bekerja', 'belum_bekerja'];

        $passwordHash = Hash::make('AlumniPwt#2026');
        $schoolCount = count($schoolRecords);
        $jobsPool = JobVacancy::active()->pluck('id')->all();
        $eventsPool = Event::active()->pluck('id')->all();
        $jobStatuses = ['pending', 'reviewed', 'forwarded', 'accepted', 'rejected'];
        $baseStamp = now();
        $startIndex = $existingSimulated + 1;
        $endIndex = $existingSimulated + $remaining;

        $chunkSize = 500;
        $this->command?->info("Membuat {$remaining} user alumni Purwokerto (batch {$chunkSize})...");

        for ($batchStart = $startIndex; $batchStart <= $endIndex; $batchStart += $chunkSize) {
            $batchEnd = min($batchStart + $chunkSize - 1, $endIndex);
            $userRows = [];
            $metaByEmail = [];

            for ($seq = $batchStart; $seq <= $batchEnd; $seq++) {
                $school = $schoolRecords[$seq % $schoolCount];
                $majors = $majorsBySchool[$school->id];
                $major = $majors[$seq % count($majors)];

                $fn = $firstNames[$seq % count($firstNames)];
                $ln = $lastNames[(int) ($seq / count($firstNames)) % count($lastNames)];
                $email = sprintf('alumni.pwt.%05d@smk.sch.id', $seq);
                $nisn = sprintf('0061%06d', $seq);
                $daysAgo = $seq % 45;
                $createdAt = $baseStamp->copy()->subDays($daysAgo)->subMinutes($seq % 720)->format('Y-m-d H:i:s');

                $userRows[] = [
                    'school_id' => $school->id,
                    'name' => "{$fn} {$ln}",
                    'email' => $email,
                    'nisn' => $nisn,
                    'role' => 'alumni',
                    'email_verified_at' => $createdAt,
                    'password' => $passwordHash,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];

                $metaByEmail[$email] = [
                    'seq' => $seq,
                    'school_id' => $school->id,
                    'major' => $major,
                    'created_at' => $createdAt,
                    'days_ago' => $daysAgo,
                ];
            }

            DB::transaction(function () use (
                $userRows,
                $metaByEmail,
                $tracerStatuses,
                $companies,
                $workPositions,
                $salaryRanges,
                $universities,
                $studyPrograms,
                $businessTypes,
                $omsetRanges,
                $jobsPool,
                $eventsPool,
                $jobStatuses
            ): void {
                DB::table('users')->insert($userRows);

                $insertedUsers = DB::table('users')
                    ->whereIn('email', array_keys($metaByEmail))
                    ->get(['id', 'email', 'school_id']);

                $profileRows = [];
                $metaByUserId = [];

                foreach ($insertedUsers as $u) {
                    $meta = $metaByEmail[$u->email];
                    $seq = $meta['seq'];
                    $major = $meta['major'];
                    $gradYear = 2021 + ($seq % 6);

                    $profileRows[] = [
                        'user_id' => $u->id,
                        'school_id' => $u->school_id,
                        'major_id' => $major->id,
                        'graduation_year' => $gradYear,
                        'phone_number' => sprintf('0852%08d', $seq),
                        'about_me' => "Alumni jurusan {$major->name} angkatan {$gradYear} di Purwokerto.",
                        'skills' => json_encode([$major->code, 'Kerja Tim', 'Komunikasi']),
                        'created_at' => $meta['created_at'],
                        'updated_at' => $meta['created_at'],
                    ];

                    $metaByUserId[$u->id] = $meta;
                }

                DB::table('alumni_profiles')->insert($profileRows);

                $insertedProfiles = DB::table('alumni_profiles')
                    ->whereIn('user_id', array_keys($metaByUserId))
                    ->get(['id', 'user_id', 'school_id']);

                $tracerRows = [];
                $tracerMetaByProfileId = [];
                $jobAppRows = [];
                $eventPartRows = [];
                $jobsCount = count($jobsPool);
                $eventsCount = count($eventsPool);

                foreach ($insertedProfiles as $prof) {
                    $meta = $metaByUserId[$prof->user_id];
                    $seq = $meta['seq'];
                    $ts = $meta['created_at'];

                    // ~92% mengisi tracer study
                    if ($seq % 12 !== 0) {
                        $status = $tracerStatuses[$seq % count($tracerStatuses)];
                        $tracerRows[] = [
                            'alumni_profile_id' => $prof->id,
                            'school_id' => $prof->school_id,
                            'status' => $status,
                            'notes' => $status === 'belum_bekerja' ? 'Aktif mencari lowongan di wilayah Purwokerto dan sekitarnya.' : null,
                            'submitted_at' => $ts,
                            'created_at' => $ts,
                            'updated_at' => $ts,
                        ];
                        $tracerMetaByProfileId[$prof->id] = ['seq' => $seq, 'status' => $status, 'ts' => $ts];
                    }

                    // ~25% melamar salah satu lowongan aktif
                    if ($jobsCount > 0 && $seq % 4 === 0) {
                        $jobId = $jobsPool[$seq % $jobsCount];
                        $appStatus = $jobStatuses[$seq % count($jobStatuses)];
                        $jobAppRows[] = [
                            'job_vacancy_id' => $jobId,
                            'user_id' => $prof->user_id,
                            'school_id' => $prof->school_id,
                            'cv_url' => 'job_applications/cv/sample-cv.pdf',
                            'cover_letter' => 'Siap bekerja disiplin dan berkontribusi sesuai keahlian SMK.',
                            'status' => $appStatus,
                            'admin_notes' => $appStatus === 'forwarded' ? 'Berkas diteruskan ke HRD.' : null,
                            'created_at' => $ts,
                            'updated_at' => $ts,
                        ];
                    }

                    // ~18% mengikuti salah satu kegiatan / job fair
                    if ($eventsCount > 0 && $seq % 5 === 0) {
                        $eventId = $eventsPool[$seq % $eventsCount];
                        $attended = $seq % 2 === 0;
                        $eventPartRows[] = [
                            'event_id' => $eventId,
                            'user_id' => $prof->user_id,
                            'school_id' => $prof->school_id,
                            'status' => $attended ? 'attended' : 'registered',
                            'ticket_code' => sprintf('LCK-PWT%05d', $seq),
                            'checked_in_at' => $attended ? $ts : null,
                            'created_at' => $ts,
                            'updated_at' => $ts,
                        ];
                    }
                }

                if (! empty($tracerRows)) {
                    DB::table('tracer_submissions')->insert($tracerRows);

                    $insertedTracers = DB::table('tracer_submissions')
                        ->whereIn('alumni_profile_id', array_keys($tracerMetaByProfileId))
                        ->get(['id', 'alumni_profile_id', 'status']);

                    $workRows = [];
                    $studyRows = [];
                    $entrepreneurRows = [];

                    foreach ($insertedTracers as $t) {
                        $tMeta = $tracerMetaByProfileId[$t->alumni_profile_id];
                        $seq = $tMeta['seq'];
                        $ts = $tMeta['ts'];
                        $startDate = date('Y-m-d', strtotime('-'.(30 + ($seq % 300)).' days'));

                        if ($t->status === 'bekerja') {
                            $workRows[] = [
                                'tracer_submission_id' => $t->id,
                                'location_scale' => $seq % 3 === 0 ? 'luar_kota' : 'dalam_kota',
                                'location_country' => 'dalam_negeri',
                                'field_of_work' => 'Industri, Jasa & Teknologi',
                                'salary_range' => $salaryRanges[$seq % count($salaryRanges)],
                                'company_name' => $companies[$seq % count($companies)],
                                'position' => $workPositions[$seq % count($workPositions)],
                                'start_date' => $startDate,
                                'is_linear' => $seq % 4 !== 0,
                                'created_at' => $ts,
                                'updated_at' => $ts,
                            ];
                        } elseif ($t->status === 'kuliah') {
                            $studyRows[] = [
                                'tracer_submission_id' => $t->id,
                                'university_name' => $universities[$seq % count($universities)],
                                'study_program' => $studyPrograms[$seq % count($studyPrograms)],
                                'enrollment_date' => $startDate,
                                'is_linear' => $seq % 3 !== 0,
                                'created_at' => $ts,
                                'updated_at' => $ts,
                            ];
                        } elseif ($t->status === 'wirausaha') {
                            $entrepreneurRows[] = [
                                'tracer_submission_id' => $t->id,
                                'ownership_type' => $seq % 3 === 0 ? 'orang_tua' : 'sendiri',
                                'employee_count' => 1 + ($seq % 6),
                                'monthly_omset_range' => $omsetRanges[$seq % count($omsetRanges)],
                                'business_type' => $businessTypes[$seq % count($businessTypes)],
                                'created_at' => $ts,
                                'updated_at' => $ts,
                            ];
                        }
                    }

                    if (! empty($workRows)) {
                        DB::table('tracer_works')->insert($workRows);
                    }
                    if (! empty($studyRows)) {
                        DB::table('tracer_studies')->insert($studyRows);
                    }
                    if (! empty($entrepreneurRows)) {
                        DB::table('tracer_entrepreneurs')->insert($entrepreneurRows);
                    }
                }

                if (! empty($jobAppRows)) {
                    DB::table('job_applications')->insert($jobAppRows);
                }

                if (! empty($eventPartRows)) {
                    DB::table('event_participants')->insert($eventPartRows);
                }
            });
        }

        app(DashboardCacheService::class)->invalidateSchools();
        app(DashboardCacheService::class)->invalidateSharedContent();

        $this->command?->info('Selesai! Simulasi 10.000 user alumni SMK Purwokerto berhasil dibuat (password default: AlumniPwt#2026).');
    }
}
