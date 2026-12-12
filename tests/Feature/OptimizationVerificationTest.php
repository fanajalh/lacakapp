<?php

namespace Tests\Feature;

use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\News;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Models\User;
use App\Services\DashboardCacheService;
use App\Services\TracerExcelExporter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimizationVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_cache_reduces_queries_and_invalidates_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();

        // Warm Super Admin cache (miss) vs second hit
        $this->actingAs($superAdmin)->get('/admin')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($superAdmin)->get('/admin')->assertOk();
        $superHitQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(0, $superHitQueries, 'Super Admin dashboard cache hit harus 0 query.');

        // Warm Admin BKK 1 cache (miss) vs second hit
        $this->actingAs($adminBkk1)->get('/admin')->assertOk();

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($adminBkk1)->get('/admin')->assertOk();
        $bkkHitQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Hanya 1 query load school di layout sidebar untuk Admin BKK
        $this->assertLessThanOrEqual(1, $bkkHitQueries, 'Admin BKK dashboard cache hit maksimal 1 query relasi sekolah user.');

        // Tambah tracer baru di sekolah 1 -> invalidasi otomatis harus berjalan
        $school1 = School::findOrFail($adminBkk1->school_id);
        $alumni = User::create([
            'name' => 'Alumni Baru Cache',
            'email' => 'alumnicache@smk.sch.id',
            'role' => 'alumni',
            'school_id' => $school1->id,
            'password' => Hash::make('Password#123'),
            'email_verified_at' => now(),
        ]);
        $profile = AlumniProfile::create([
            'user_id' => $alumni->id,
            'graduation_year' => 2025,
            'phone_number' => '081234500001',
        ]);
        TracerSubmission::create([
            'alumni_profile_id' => $profile->id,
            'status' => 'bekerja',
            'submitted_at' => now(),
        ]);

        $freshStats = app(DashboardCacheService::class)->getAdminDashboardData($adminBkk1->fresh());
        $expectedAlumniCount = AlumniProfile::where('school_id', $school1->id)->count();
        $this->assertSame($expectedAlumniCount, $freshStats['kpis']['total_alumni']);

        // Tambah lowongan Pusat (school_id = null) -> invalidasi shared content ke dashboard sekolah
        $beforeJobs = $freshStats['kpis']['loker_aktif'];
        JobVacancy::create([
            'school_id' => null,
            'created_by' => $superAdmin->id,
            'title' => 'Lowongan Pusat Baru',
            'company_name' => 'PT Nusantara',
            'description' => 'Deskripsi singkat',
            'requirements' => 'Syarat singkat',
            'is_active' => true,
        ]);

        $afterJobsStats = app(DashboardCacheService::class)->getAdminDashboardData($adminBkk1->fresh());
        $this->assertSame($beforeJobs + 1, $afterJobsStats['kpis']['loker_aktif']);
    }

    public function test_file_cache_driver_handles_master_data_and_dashboard_with_serializable_classes_disabled(): void
    {
        $this->seed(DatabaseSeeder::class);

        $originalStore = config('cache.default');
        config(['cache.default' => 'file']);
        Cache::forgetDriver('file');
        Cache::store('file')->flush();

        try {
            $cacheService = app(DashboardCacheService::class);
            $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();

            // Panggilan 1 (miss) + Panggilan 2 (hit dari file store dengan serializable_classes = false)
            $cacheService->getActiveSchools();
            $schools = $cacheService->getActiveSchools();

            $this->assertNotEmpty($schools);
            $this->assertInstanceOf(School::class, $schools->first());

            $cacheService->getMajorsForSchool($schools->first()->id);
            $majors = $cacheService->getMajorsForSchool($schools->first()->id);
            $this->assertNotEmpty($majors);
            $this->assertInstanceOf(MasterMajor::class, $majors->first());

            $cacheService->getAdminDashboardData($superAdmin);
            $dash = $cacheService->getAdminDashboardData($superAdmin);
            $this->assertTrue($dash['isSuper']);
            $this->assertGreaterThan(0, $dash['kpis']['total_schools']);
        } finally {
            Cache::store('file')->flush();
            config(['cache.default' => $originalStore]);
        }
    }

    public function test_all_public_alumni_and_admin_pages_have_zero_lazy_loading_violations(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $alumni = User::where('email', 'alumni1@smk.sch.id')->firstOrFail();
        $article = News::firstOrFail();
        $job = JobVacancy::active()->firstOrFail();
        $event = Event::active()->firstOrFail();

        Model::preventLazyLoading(true);

        try {
            // Publik
            $this->get('/')->assertOk();
            $this->get('/berita')->assertOk();
            $this->get('/berita/'.$article->slug)->assertOk();
            $this->get('/lowongan-kerja')->assertOk();
            $this->get('/lowongan-kerja/'.$job->slug)->assertOk();
            $this->get('/job-fair')->assertOk();
            $this->get('/job-fair/'.$event->slug)->assertOk();

            // Alumni
            $this->actingAs($alumni)->get('/dashboard')->assertOk();
            $this->actingAs($alumni)->get('/profil')->assertOk();
            $this->actingAs($alumni)->get('/tracer')->assertOk();
            $this->actingAs($alumni)->get('/lowongan')->assertOk();
            $this->actingAs($alumni)->get('/lamaran')->assertOk();
            $this->actingAs($alumni)->get('/kegiatan')->assertOk();
            $this->actingAs($alumni)->get('/kegiatan-saya')->assertOk();

            // Super Admin
            $this->actingAs($superAdmin)->get('/admin')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/schools')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/majors')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/users')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/jobs')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/applications')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/events')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/participants')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/news')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/alumni')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/tracers')->assertOk();
            $this->actingAs($superAdmin)->get('/admin/export/tracer')->assertOk();

            // Admin BKK Sekolah 1
            $this->actingAs($adminBkk1)->get('/admin')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/majors')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/users')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/jobs')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/applications')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/events')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/participants')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/news')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/alumni')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/tracers')->assertOk();
            $this->actingAs($adminBkk1)->get('/admin/export/tracer')->assertOk();

            // Pastikan export Excel pakai batch eager loading (lazy), bukan N+1 per baris
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(TracerExcelExporter::class)->download($superAdmin);
            $exportQueries = count(DB::getQueryLog());
            DB::disableQueryLog();

            $this->assertLessThanOrEqual(8, $exportQueries, 'Export Tracer Excel tidak boleh memicu N+1 query per baris.');
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_denormalized_school_id_auto_populates_syncs_and_enforces_tenant_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $school1 = School::where('code', 'SMKN1PWT')->firstOrFail();
        $school2 = School::where('code', 'SMKTELKOM')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $adminBkk2 = User::where('email', 'bkk2@smk.sch.id')->firstOrFail();

        // Buat alumni baru di sekolah 2 tanpa mengisi school_id secara manual di model anak
        $alumniUser = User::create([
            'name' => 'Siswa Sekolah 2',
            'email' => 'siswa2@smk.sch.id',
            'role' => 'alumni',
            'school_id' => $school2->id,
            'password' => Hash::make('Password#123'),
            'email_verified_at' => now(),
        ]);

        $profile = AlumniProfile::create([
            'user_id' => $alumniUser->id,
            'graduation_year' => 2025,
            'phone_number' => '081299990000',
        ]);
        $tracer = TracerSubmission::create([
            'alumni_profile_id' => $profile->id,
            'status' => 'bekerja',
            'submitted_at' => now(),
        ]);
        $job = JobVacancy::whereNull('school_id')->firstOrFail();
        $application = JobApplication::create([
            'job_vacancy_id' => $job->id,
            'user_id' => $alumniUser->id,
            'cv_url' => 'job_applications/cv/sample-cv.pdf',
            'status' => 'pending',
        ]);
        $event = Event::whereNull('school_id')->firstOrFail();
        $participant = EventParticipant::create([
            'event_id' => $event->id,
            'user_id' => $alumniUser->id,
            'status' => 'registered',
        ]);

        // Pastikan school_id terisi otomatis pada 4 tabel operasional
        $this->assertSame($school2->id, $profile->school_id);
        $this->assertSame($school2->id, $tracer->school_id);
        $this->assertSame($school2->id, $application->school_id);
        $this->assertSame($school2->id, $participant->school_id);

        // Isolasi multi-tenant: Admin BKK 1 tidak boleh mengubah/menghapus data milik Sekolah 2
        $this->actingAs($adminBkk1)
            ->patch(route('admin.applications.status', $application), ['status' => 'accepted'])
            ->assertForbidden();
        $this->actingAs($adminBkk1)
            ->patch(route('admin.participants.status', $participant), ['status' => 'attended'])
            ->assertForbidden();
        $this->actingAs($adminBkk1)
            ->delete(route('admin.tracers.destroy', $tracer))
            ->assertForbidden();
        $this->actingAs($adminBkk1)
            ->delete(route('admin.alumni.destroy', $profile))
            ->assertForbidden();

        // Admin BKK 1 juga tidak melihat data Siswa Sekolah 2 di halaman indeks
        $this->actingAs($adminBkk1)->get('/admin/alumni')->assertOk()->assertDontSee('Siswa Sekolah 2');
        $this->actingAs($adminBkk1)->get('/admin/applications')->assertOk()->assertDontSee('Siswa Sekolah 2');
        $this->actingAs($adminBkk1)->get('/admin/participants')->assertOk()->assertDontSee('Siswa Sekolah 2');
        $this->actingAs($adminBkk1)->get('/admin/tracers')->assertOk()->assertDontSee('Siswa Sekolah 2');

        // Jika sekolah user dipindahkan ke Sekolah 1, semua tabel turunan ikut tersinkron
        $alumniUser->update(['school_id' => $school1->id]);

        $this->assertSame($school1->id, $profile->fresh()->school_id);
        $this->assertSame($school1->id, $tracer->fresh()->school_id);
        $this->assertSame($school1->id, $application->fresh()->school_id);
        $this->assertSame($school1->id, $participant->fresh()->school_id);

        // Sekarang Admin BKK 2 yang kehilangan akses, dan Admin BKK 1 memiliki akses
        $this->actingAs($adminBkk2)
            ->patch(route('admin.applications.status', $application), ['status' => 'accepted'])
            ->assertForbidden();
        $this->actingAs($adminBkk1)
            ->patch(route('admin.applications.status', $application), ['status' => 'reviewed'])
            ->assertRedirect();
    }

    public function test_spa_navigation_script_and_layout_hooks_are_present(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertFileExists(public_path('js/spa-nav.js'));

        $this->get('/')
            ->assertOk()
            ->assertSee('js/spa-nav.js', false)
            ->assertSee('data-spa-layout="app"', false)
            ->assertSee('data-spa-content', false)
            ->assertSee('data-spa-nav', false);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('js/spa-nav.js', false)
            ->assertSee('data-spa-layout="dashboard"', false)
            ->assertSee('data-spa-content', false)
            ->assertSee('data-spa-nav', false)
            ->assertSee('data-spa-title', false);

        $this->actingAs($superAdmin)
            ->get('/admin/tracers')
            ->assertOk()
            ->assertSee('data-no-spa', false);
    }
}
