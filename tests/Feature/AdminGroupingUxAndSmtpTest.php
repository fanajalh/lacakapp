<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\School;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\MailConfigService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminGroupingUxAndSmtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_grouping_and_school_filters_work_without_lazy_loading(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $school1 = School::where('code', 'SMKN1PWT')->firstOrFail();
        $school2 = School::where('code', 'SMKTELKOM')->firstOrFail();
        $alumni1 = User::where('email', 'alumni1@smk.sch.id')->firstOrFail();

        $event = Event::active()->firstOrFail();
        EventParticipant::firstOrCreate(
            ['event_id' => $event->id, 'user_id' => $alumni1->id],
            ['school_id' => $school1->id, 'status' => 'registered']
        );

        $job = JobVacancy::active()->firstOrFail();
        JobApplication::firstOrCreate(
            ['job_vacancy_id' => $job->id, 'user_id' => $alumni1->id],
            ['school_id' => $school1->id, 'cv_url' => 'job_applications/cv/sample-cv.pdf', 'status' => 'pending']
        );

        Model::preventLazyLoading(true);
        try {
            // Pengelompokan User berdasarkan sekolah & role
            $this->actingAs($superAdmin)
                ->get(route('admin.users.index', ['role' => 'admin_bkk']))
                ->assertOk()
                ->assertSee('Admin BKK')
                ->assertSee('Kelompok:');

            $filteredUsers = $this->actingAs($superAdmin)
                ->get(route('admin.users.index', ['school_id' => $school1->id]));
            $filteredUsers->assertOk()
                ->assertSee($school1->name)
                ->assertDontSee('bkk2@smk.sch.id');
            $this->assertTrue($filteredUsers->viewData('users')->every(fn (User $u): bool => $u->school_id === $school1->id));

            // Peserta Job Fair per kegiatan & sekolah
            $this->actingAs($superAdmin)
                ->get(route('admin.participants.index', ['event_id' => $event->id, 'school_id' => $school1->id]))
                ->assertOk()
                ->assertSee($alumni1->name)
                ->assertSee($school1->code);

            // Lamaran kerja & filter sekolah + pratinjau CV
            $this->actingAs($superAdmin)
                ->get(route('admin.applications.index', ['job_id' => $job->id, 'school_id' => $school1->id]))
                ->assertOk()
                ->assertSee($alumni1->name)
                ->assertSee('Pratinjau CV');

            // Master Jurusan filter sekolah
            $this->actingAs($superAdmin)
                ->get(route('admin.majors.index', ['school_id' => $school1->id]))
                ->assertOk()
                ->assertSee($school1->code);

            // Master Alumni filter sekolah & tampilan asal sekolah jelas
            $this->actingAs($superAdmin)
                ->get(route('admin.alumni.index', ['school_id' => $school1->id]))
                ->assertOk()
                ->assertSee($alumni1->name)
                ->assertSee($school1->code)
                ->assertSee($school1->name);
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_auth_password_toggle_reusable_modals_and_ux_loading_hooks_exist(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lihat kata sandi', false)
            ->assertSee('images/logo-lacak.svg', false)
            ->assertSee('lacak-page-loader', false)
            ->assertSee('lacak-status-modal', false)
            ->assertSee('lacak-confirm-modal', false)
            ->assertSee('js/ux-helpers.js', false)
            ->assertSee('data-loading-text', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Lihat kata sandi', false);

        $this->assertFileExists(public_path('js/ux-helpers.js'));
        $this->assertFileExists(resource_path('views/components/ui/modal.blade.php'));
        $this->assertFileExists(resource_path('views/components/ui/password-input.blade.php'));
    }

    public function test_super_admin_can_manage_smtp_settings_and_admin_bkk_is_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $adminBkk = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();

        $this->actingAs($adminBkk)
            ->get(route('admin.smtp.edit'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($superAdmin)
            ->get(route('admin.smtp.edit'))
            ->assertOk()
            ->assertSee('Pengaturan SMTP Email');

        $this->actingAs($superAdmin)
            ->put(route('admin.smtp.update'), [
                'enabled' => '1',
                'mailer' => 'log',
                'host' => 'smtp.sekolah.sch.id',
                'port' => '587',
                'encryption' => 'tls',
                'username' => 'bkk@sekolah.sch.id',
                'password' => 'RahasiaSmtp#2026',
                'from_address' => 'noreply@sekolah.sch.id',
                'from_name' => 'BKK Sekolah Center',
            ])
            ->assertRedirect();

        $row = SiteSetting::where('key', SiteSetting::KEY_SMTP)->firstOrFail();
        $this->assertStringNotContainsString('RahasiaSmtp#2026', $row->content);

        app(MailConfigService::class)->applyRuntimeConfig(true);
        $this->assertSame('smtp.sekolah.sch.id', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('RahasiaSmtp#2026', config('mail.mailers.smtp.password'));
        $this->assertSame('noreply@sekolah.sch.id', config('mail.from.address'));

        Mail::fake();
        $this->actingAs($superAdmin)
            ->post(route('admin.smtp.test'), ['test_email' => 'uji@sekolah.sch.id'])
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
