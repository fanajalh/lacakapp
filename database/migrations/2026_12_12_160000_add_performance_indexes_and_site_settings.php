<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->index(['is_active', 'created_at'], 'jv_active_created_idx');
            $table->index(['school_id', 'is_active', 'created_at'], 'jv_school_active_created_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'ja_user_created_idx');
            $table->index(['job_vacancy_id', 'status', 'created_at'], 'ja_job_status_created_idx');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->index(['is_active', 'start_date'], 'ev_active_start_idx');
            $table->index(['event_type', 'is_active', 'start_date'], 'ev_type_active_start_idx');
        });

        Schema::table('event_participants', function (Blueprint $table): void {
            $table->index(['user_id', 'created_at'], 'ep_user_created_idx');
            $table->index(['school_id', 'status', 'created_at'], 'ep_school_status_created_idx');
        });

        Schema::table('news', function (Blueprint $table): void {
            $table->index(['is_published', 'published_at'], 'news_pub_date_idx');
        });

        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('title');
            $table->longText('content');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        DB::table('site_settings')->insert([
            [
                'key' => 'privacy_policy',
                'title' => 'Kebijakan Privasi',
                'content' => "1. Data yang Kami Kumpulkan\nLacak.app mencatat data yang Anda masukkan saat mendaftar akun alumni, mengisi profil, melaporkan Tracer Study, melamar lowongan BKK, dan mendaftar kegiatan Job Fair. Data tersebut mencakup nama, NISN, asal sekolah, jurusan, tahun lulus, email, nomor WhatsApp, CV, serta riwayat pendidikan atau pekerjaan.\n\n2. Penggunaan Data\nData digunakan oleh Admin BKK sekolah dan pengelola pusat untuk rekap keterserapan lulusan, penyaluran kerja ke perusahaan mitra, serta pencatatan kehadiran kegiatan BKK. Berkas CV yang Anda kirim hanya dapat dilihat oleh Admin BKK terkait dan HRD perusahaan tujuan setelah lamaran diteruskan.\n\n3. Keamanan dan Penyimpanan\nBerkas CV dan resume disimpan pada ruang penyimpanan privat dan tidak dapat diakses publik tanpa otorisasi. Kata sandi disimpan dalam bentuk terenkripsi.\n\n4. Hak Pengguna\nAlumni dapat memperbarui biodata, menghapus riwayat Tracer Study, atau membatalkan lamaran yang masih berstatus Menunggu BKK langsung dari dashboard. Untuk permintaan penghapusan akun penuh, silakan hubungi Admin BKK sekolah masing-masing.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'terms_conditions',
                'title' => 'Syarat dan Ketentuan',
                'content' => "1. Ketentuan Umum\nDengan mendaftar dan menggunakan layanan Lacak.app, pengguna menyetujui aturan penggunaan portal BKK dan Tracer Study ini.\n\n2. Akun dan Keaslian Data\nPengguna wajib menggunakan identitas asli sesuai data sekolah (nama lengkap, asal SMK, email aktif, dan NISN). Penyalahgunaan akun, pemalsuan berkas CV, atau pengiriman data palsu dapat berakibat penonaktifan akun oleh Admin BKK.\n\n3. Layanan Lowongan dan Job Fair\nSeluruh lowongan kerja dan kegiatan Job Fair resmi di Lacak.app tidak dipungut biaya pendaftaran. Keputusan penerimaan kerja sepenuhnya menjadi kewenangan perusahaan mitra dan HRD terkait.\n\n4. Perubahan Ketentuan\nPengelola pusat berhak memperbarui isi Syarat dan Ketentuan maupun Kebijakan Privasi sewaktu-waktu sesuai kebutuhan operasional BKK sekolah.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');

        Schema::table('news', function (Blueprint $table): void {
            $table->dropIndex('news_pub_date_idx');
        });

        Schema::table('event_participants', function (Blueprint $table): void {
            $table->dropIndex('ep_user_created_idx');
            $table->dropIndex('ep_school_status_created_idx');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropIndex('ev_active_start_idx');
            $table->dropIndex('ev_type_active_start_idx');
        });

        Schema::table('job_applications', function (Blueprint $table): void {
            $table->dropIndex('ja_user_created_idx');
            $table->dropIndex('ja_job_status_created_idx');
        });

        Schema::table('job_vacancies', function (Blueprint $table): void {
            $table->dropIndex('jv_active_created_idx');
            $table->dropIndex('jv_school_active_created_idx');
        });
    }
};
