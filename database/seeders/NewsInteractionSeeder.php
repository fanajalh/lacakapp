<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\NewsComment;
use App\Models\NewsLike;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class NewsInteractionSeeder extends Seeder
{
    public function run(): void
    {
        $articles = News::with('school:id,code,name')->orderBy('id')->get();
        if ($articles->isEmpty()) {
            $this->command?->warn('Tidak ada data berita untuk diisi like & komentar.');

            return;
        }

        $superAdmin = User::where('role', 'super_admin')->first();
        $adminsBySchool = User::with('school:id,code,name')
            ->where('role', 'admin_bkk')
            ->get()
            ->keyBy('school_id');

        // Ambil sampel alumni dari database (termasuk hasil MassAlumniPwtSeeder)
        $alumniPool = User::with('school:id,code')
            ->where('role', 'alumni')
            ->inRandomOrder()
            ->limit(250)
            ->get();

        $guestNames = [
            'Rian Pratama', 'Siti Rahmawati', 'Bagus Saputra', 'Nadia Kusuma',
            'Fajar Nugroho', 'Dewi Anggraini', 'Rizki Ramadhan', 'Putri Lestari',
            'Dimas Kurniawan', 'Ayu Puspita', 'Hendra Wijaya', 'Intan Permata',
            'Galih Pradana', 'Lutfi Hakim', 'Mei Wulandari', 'Yusuf Maulana',
        ];

        $commentTemplates = [
            [
                'q' => 'Min, untuk lulusan tahun 2024 apakah masih boleh ikut mendaftar atau khusus lulusan terbaru saja?',
                'a' => 'Halo! Lulusan 2024 tetap diperbolehkan mendaftar selama memenuhi batas usia dan kualifikasi posisi yang tertera. Pastikan profil dan CV terbaru sudah dilengkapi di akun Lacak.app ya.',
            ],
            [
                'q' => 'Berkas yang dibawa pas tes nanti cukup fotokopi ijazah dan SKCK atau perlu bawa dokumen asli juga min?',
                'a' => 'Silakan bawa fotokopi berkas lengkap (CV, KTP, Ijazah/SKL, transkrip, pas foto) dalam map rapi, serta siapkan dokumen asli untuk verifikasi cepat di meja panitia bila diminta.',
            ],
            [
                'q' => 'Alhamdulillah infonya sangat membantu, baru tahu kalau pengajuan rekomendasi BKK sekarang lebih cepat lewat portal.',
                'a' => 'Terima kasih atas tanggapannya! Semoga proses melamarnya lancar dan segera mendapatkan pekerjaan yang sesuai bidang keahlian.',
            ],
            [
                'q' => 'Izin bertanya min, kalau belum dapat ijazah asli karena baru lulus bisa pakai SKL dulu kah?',
                'a' => 'Bisa sekali, silakan lampirkan SKL resmi yang dilegalisir sekolah sambil menunggu ijazah asli diterbitkan.',
            ],
            [
                'q' => 'Tips CV-nya mantap banget, barusan langsung saya rapikan ulang pakai format satu halaman tanpa banyak tabel.',
                'a' => null,
            ],
            [
                'q' => 'Min, jadwal sesi wawancara gelombang kedua kira-kira diumumkan lewat email atau halaman lamaran?',
                'a' => 'Pembaruan status seleksi akan tampil langsung di menu Lamaran Saya dan diinformasikan melalui kontak resmi BKK sekolah. Pantau secara berkala ya.',
            ],
            [
                'q' => 'Apakah kegiatan ini terbuka untuk alumni SMK lintas sekolah di wilayah Purwokerto & Banyumas?',
                'a' => 'Untuk lowongan dan informasi terbuka di portal publik dapat diakses oleh seluruh alumni SMK mitra. Tetap perhatikan syarat khusus di masing-masing pengumuman ya.',
            ],
            [
                'q' => 'Terima kasih BKK atas pendampingannya, kemarin ikut pembekalan sangat terasa manfaatnya waktu interview HRD.',
                'a' => null,
            ],
            [
                'q' => 'Pak/Bu admin, kalau nomor WA di profil sudah ganti apakah perlu update ulang sebelum ikut seleksi?',
                'a' => null,
            ],
            [
                'q' => 'Keren banget ceritanya, jadi makin semangat daftar magang dan bangun portofolio dari sekarang.',
                'a' => null,
            ],
        ];

        $totalLikesInserted = 0;
        $totalRootComments = 0;
        $totalReplies = 0;

        foreach ($articles as $idx => $article) {
            // 1. Seed Likes (20 - 55 like per berita: kombinasi alumni login & pengunjung tamu)
            $likeTarget = 20 + (($article->id * 7) % 36);
            $userLikeCount = min((int) floor($likeTarget * 0.75), $alumniPool->count());
            $guestLikeCount = max(0, $likeTarget - $userLikeCount);

            $likeRows = [];
            $selectedAlumni = $alumniPool->isNotEmpty()
                ? $alumniPool->random($userLikeCount)
                : collect();

            foreach ($selectedAlumni as $u) {
                $ts = Carbon::now()->subHours(random_int(1, 360));
                $likeRows[] = [
                    'news_id' => $article->id,
                    'user_id' => $u->id,
                    'visitor_key' => 'u:'.$u->id,
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ];
            }

            for ($g = 1; $g <= $guestLikeCount; $g++) {
                $ts = Carbon::now()->subHours(random_int(1, 360));
                $likeRows[] = [
                    'news_id' => $article->id,
                    'user_id' => null,
                    'visitor_key' => sprintf('g:seed-%d-%03d', $article->id, $g),
                    'created_at' => $ts,
                    'updated_at' => $ts,
                ];
            }

            if ($likeRows !== []) {
                $totalLikesInserted += DB::table('news_likes')->insertOrIgnore($likeRows);
            }

            // 2. Seed Komentar (hindari duplikat jika berita ini sudah punya komentar)
            if (NewsComment::where('news_id', $article->id)->whereNull('parent_id')->exists()) {
                continue;
            }

            $commentCount = 4 + ($idx % 4); // 4 s/d 7 komentar utama per berita
            $responder = $article->school_id !== null
                ? ($adminsBySchool->get($article->school_id) ?? $superAdmin)
                : $superAdmin;

            for ($c = 0; $c < $commentCount; $c++) {
                $tpl = $commentTemplates[($idx * 3 + $c) % count($commentTemplates)];
                $useAlumni = $alumniPool->isNotEmpty() && ($c % 4 !== 3);

                if ($useAlumni) {
                    $commenter = $alumniPool->random();
                    $authorName = $commenter->name;
                    $authorBadge = 'Alumni'.($commenter->school ? ' · '.$commenter->school->code : '');
                    $userId = $commenter->id;
                } else {
                    $authorName = $guestNames[($idx * 5 + $c) % count($guestNames)];
                    $authorBadge = 'Pengunjung';
                    $userId = null;
                }

                $commentedAt = Carbon::now()->subHours(random_int(4, 240));

                $rootComment = new NewsComment([
                    'news_id' => $article->id,
                    'parent_id' => null,
                    'user_id' => $userId,
                    'author_name' => $authorName,
                    'author_badge' => $authorBadge,
                    'content' => $tpl['q'],
                ]);
                $rootComment->created_at = $commentedAt;
                $rootComment->updated_at = $commentedAt;
                $rootComment->save();
                $totalRootComments++;

                // Sekitar setengah komentar sudah dibalas admin, sisanya menunggu balasan agar siap diuji di halaman admin
                $shouldReply = $responder !== null && $tpl['a'] !== null && ($c % 2 === 0);
                if ($shouldReply) {
                    $badge = $responder->isSuperAdmin()
                        ? 'Super Admin'
                        : ($responder->roleLabel().($responder->school ? ' · '.$responder->school->code : ''));

                    $repliedAt = (clone $commentedAt)->addMinutes(random_int(15, 180));
                    if ($repliedAt->isFuture()) {
                        $repliedAt = Carbon::now()->subMinutes(5);
                    }

                    $reply = new NewsComment([
                        'news_id' => $article->id,
                        'parent_id' => $rootComment->id,
                        'user_id' => $responder->id,
                        'author_name' => $responder->name,
                        'author_badge' => $badge,
                        'content' => $tpl['a'],
                    ]);
                    $reply->created_at = $repliedAt;
                    $reply->updated_at = $repliedAt;
                    $reply->save();
                    $totalReplies++;
                }
            }
        }

        $this->command?->info("NewsInteractionSeeder selesai: +{$totalLikesInserted} like, +{$totalRootComments} komentar utama, +{$totalReplies} balasan admin.");
    }
}
