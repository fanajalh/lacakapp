<?php

namespace Tests\Feature;

use App\Models\AlumniProfile;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\OtpCode;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Models\User;
use App\Services\OtpService;
use App\Services\PrivateDocumentStorage;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwaspSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_cv_and_resume_are_stored_on_private_local_disk_not_public(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $alumni = User::where('role', 'alumni')->whereHas('alumniProfile')->firstOrFail();
        $major = MasterMajor::where('school_id', $alumni->school_id)->firstOrFail();
        $job = JobVacancy::active()->firstOrFail();

        JobApplication::where('job_vacancy_id', $job->id)->where('user_id', $alumni->id)->delete();

        $this->actingAs($alumni)
            ->post(route('alumni.jobs.apply', $job->slug), [
                'cv' => UploadedFile::fake()->create('rahasia-cv.pdf', 100, 'application/pdf'),
                'cover_letter' => 'Melamar pekerjaan.',
            ])
            ->assertRedirect(route('alumni.applications'));

        $app = JobApplication::where('job_vacancy_id', $job->id)->where('user_id', $alumni->id)->firstOrFail();
        Storage::disk('local')->assertExists($app->cv_url);
        Storage::disk('public')->assertMissing($app->cv_url);

        $cvRes = $this->actingAs($alumni)->get(route('documents.cv', $app));
        $cvRes->assertOk();
        $cvRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $cvRes->headers->get('Cache-Control'));

        // Resume profil juga disimpan di disk privat
        $this->actingAs($alumni)
            ->post(route('alumni.profile.update'), [
                'name' => $alumni->name,
                'major_id' => $major->id,
                'graduation_year' => 2025,
                'phone_number' => '081234567890',
                'resume' => UploadedFile::fake()->create('resume-privat.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $profile = $alumni->fresh()->alumniProfile;
        Storage::disk('local')->assertExists($profile->resume_url);
        Storage::disk('public')->assertMissing($profile->resume_url);

        // Path traversal ditolak oleh PrivateDocumentStorage
        $storage = app(PrivateDocumentStorage::class);
        $this->assertNull($storage->resolveFullPath('../../.env'));
        $this->assertNull($storage->resolveFullPath('/etc/passwd'));
    }

    public function test_otp_is_invalidated_after_five_failed_attempts(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $user = User::where('role', 'alumni')->firstOrFail();
        $otpService = app(OtpService::class);
        $validCode = $otpService->send($user, 'reset');

        $wrongCode = $validCode === '000000' ? '111111' : '000000';

        for ($i = 0; $i < OtpService::MAX_VERIFY_ATTEMPTS; $i++) {
            $this->assertFalse($otpService->verify($user, $wrongCode, 'reset'));
        }

        // Setelah 5 percobaan gagal, OTP harus otomatis hangus meski kode benar dimasukkan
        $this->assertSame(0, OtpCode::where('user_id', $user->id)->where('context', 'reset')->count());
        $this->assertFalse($otpService->verify($user, $validCode, 'reset'));
    }

    public function test_auth_endpoints_prevent_account_enumeration_and_enforce_login_lockout(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        // Forgot password untuk email tidak terdaftar tidak membocorkan error "tidak terdaftar"
        $this->post(route('password.email'), ['email' => 'tidak-ada@example.test'])
            ->assertRedirect(route('password.reset.form', ['email' => 'tidak-ada@example.test']))
            ->assertSessionHasNoErrors();
        Mail::assertNothingQueued();

        // Resend OTP untuk email tidak terdaftar tetap merespons generik
        $this->post(route('otp.resend'), [
            'email' => 'tidak-ada@example.test',
            'context' => 'verify',
        ])->assertRedirect()->assertSessionHasNoErrors();
        Mail::assertNothingQueued();

        // Login lockout setelah 5 kali gagal pada identifier yang sama
        $alumni = User::where('email', 'alumni1@smk.sch.id')->firstOrFail();
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), [
                'identifier' => $alumni->email,
                'password' => 'SalahPassword#999',
            ])->assertSessionHasErrors('identifier');
        }

        $lockedRes = $this->post(route('login.post'), [
            'identifier' => $alumni->email,
            'password' => 'Alumni#123',
        ]);
        $lockedRes->assertSessionHasErrors('identifier');
        $this->assertGuest();

        // Pendaftaran ke sekolah nonaktif ditolak
        $inactiveSchool = School::create([
            'name' => 'SMK Nonaktif',
            'code' => 'SMKOFF',
            'is_active' => false,
        ]);

        $this->post(route('register.post'), [
            'name' => 'Budi Test',
            'email' => 'budi-off@test.id',
            'school_id' => $inactiveSchool->id,
            'password' => 'Password#123',
            'password_confirmation' => 'Password#123',
        ])->assertSessionHasErrors('school_id');
    }

    public function test_password_reset_rotates_remember_token(): void
    {
        Mail::fake();
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'alumni2@smk.sch.id')->firstOrFail();
        $user->forceFill(['remember_token' => 'old-remember-token-value'])->save();

        $code = app(OtpService::class)->send($user, 'reset');

        $this->post(route('password.update'), [
            'email' => $user->email,
            'otp' => $code,
            'password' => 'NewSecure#123',
            'password_confirmation' => 'NewSecure#123',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertNotSame('old-remember-token-value', $user->remember_token);
        $this->assertTrue(Hash::check('NewSecure#123', $user->password));
    }

    public function test_security_headers_and_hrd_no_referrer_headers_are_present(): void
    {
        $this->seed(DatabaseSeeder::class);

        $homeRes = $this->get('/');
        $homeRes->assertOk();
        $homeRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $homeRes->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $homeRes->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $homeRes->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        $job = JobVacancy::firstOrFail();
        $job->update(['hrd_token' => 'secret-hrd-token-owasp-test', 'hrd_token_enabled' => true]);

        $hrdRes = $this->get(route('hrd.review.show', $job->hrd_token));
        $hrdRes->assertOk();
        $hrdRes->assertHeader('Referrer-Policy', 'no-referrer');
        $hrdRes->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', (string) $hrdRes->headers->get('Cache-Control'));
    }

    public function test_tracer_export_neutralizes_spreadsheet_formula_injection_and_profile_rejects_bad_urls(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $alumni = User::where('role', 'alumni')->whereHas('alumniProfile')->firstOrFail();
        $major = MasterMajor::where('school_id', $alumni->school_id)->firstOrFail();

        // Uji validasi skema URL & nomor HP pada profil alumni
        $this->actingAs($alumni)
            ->post(route('alumni.profile.update'), [
                'name' => $alumni->name,
                'major_id' => $major->id,
                'graduation_year' => 2025,
                'phone_number' => 'not-a-phone!!!',
                'linkedin_url' => 'ftp://malicious.example/file',
                'portfolio_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors(['phone_number', 'linkedin_url', 'portfolio_url']);

        // Uji sanitasi formula injection pada ekspor tracer
        $profile = AlumniProfile::where('user_id', $alumni->id)->firstOrFail();
        TracerSubmission::where('alumni_profile_id', $profile->id)->delete();
        TracerSubmission::create([
            'alumni_profile_id' => $profile->id,
            'school_id' => $alumni->school_id,
            'status' => 'belum_bekerja',
            'notes' => '=SUM(A1:A2)',
            'submitted_at' => now(),
        ]);

        $exportRes = $this->actingAs($superAdmin)->get(route('admin.tracers.export'));
        $exportRes->assertOk();
        $exportRes->assertHeader('X-Content-Type-Options', 'nosniff');
        $xlsxContent = $exportRes->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $xlsxContent);
        $this->assertStringContainsString('&apos;=SUM(A1:A2)', $xlsxContent);
        $this->assertStringNotContainsString('<t xml:space="preserve">=SUM(A1:A2)</t>', $xlsxContent);
    }

    public function test_deep_owasp_hardening_covers_hrd_token_case_sensitivity_smtp_ssrf_windows_paths_and_cache_headers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $job = JobVacancy::active()->firstOrFail();
        $job->hrd_token = 'AbCdEfGh1234567890IjKlMnOpQrStUvWxYz1234';
        $job->hrd_token_enabled = true;
        $job->save();

        // hrd_token tidak ikut bocor saat serialisasi model ke array/JSON
        $this->assertArrayNotHasKey('hrd_token', $job->toArray());

        // Token HRD wajib exact case-sensitive (flip huruf besar/kecil harus 404 meski collation MySQL ci)
        $this->get(route('hrd.review.show', $job->hrd_token))->assertOk();
        $this->get(route('hrd.review.show', strtolower($job->hrd_token)))->assertNotFound();
        $this->get(route('hrd.review.show', 'short-invalid'))->assertNotFound();

        // PrivateDocumentStorage menolak drive-letter Windows & null byte
        $storage = app(PrivateDocumentStorage::class);
        $this->assertNull($storage->resolveFullPath('C:/Windows/win.ini'));
        $this->assertNull($storage->resolveFullPath("job_applications/cv/test.pdf\0.png"));

        // Header keamanan: halaman terautentikasi wajib no-store + COOP, halaman publik tidak public-cache HTML ber-CSRF
        $dashRes = $this->actingAs($superAdmin)->get(route('admin.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $dashRes->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $this->assertStringContainsString('no-store', (string) $dashRes->headers->get('Cache-Control'));

        $homeRes = $this->get(route('home'));
        $homeRes->assertOk();
        $this->assertStringContainsString('private', (string) $homeRes->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('public', (string) $homeRes->headers->get('Cache-Control'));

        // SMTP menolak alamat metadata/link-local (anti-SSRF) dan karakter skema tidak valid
        $this->actingAs($superAdmin)
            ->put(route('admin.smtp.update'), [
                'enabled' => 1,
                'mailer' => 'smtp',
                'host' => '169.254.169.254',
                'port' => 587,
                'encryption' => 'tls',
                'from_address' => 'noreply@lacak.app',
                'from_name' => 'BKK Lacak',
            ])
            ->assertSessionHasErrors(['host']);

        // Filter tanggal tidak valid pada analitik tidak memicu error 500 SQL strict mode
        $this->actingAs($superAdmin)
            ->get(route('admin.analytics.index', ['date_from' => 'bukan-tanggal', 'date_to' => '9999-99-99']))
            ->assertOk();
    }

    public function test_response_gzip_compression_and_cached_home_and_sitemap_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $compressedRes = $this->withHeader('Accept-Encoding', 'gzip')
            ->get(route('home'));

        $compressedRes->assertOk();
        $compressedRes->assertHeader('Content-Encoding', 'gzip');
        $this->assertStringContainsString('Accept-Encoding', (string) $compressedRes->headers->get('Vary'));

        $decoded = gzdecode($compressedRes->getContent());
        $this->assertIsString($decoded);
        $this->assertStringContainsString('Lacak.app', $decoded);

        // Sitemap ter-cache dengan header XML & public cache (tanpa CSRF)
        $this->flushHeaders();
        $sitemapRes = $this->get(route('public.sitemap'));
        $sitemapRes->assertOk();
        $this->assertStringContainsString('application/xml', (string) $sitemapRes->headers->get('Content-Type'));
        $this->assertStringContainsString('<urlset', $sitemapRes->getContent());

        // Guest Page Cache: request 1 MISS -> request 2 HIT, tetapi bypass untuk user login
        $first = $this->get(route('public.jobs.index'));
        $first->assertOk()->assertHeader('X-Page-Cache', 'MISS');

        $second = $this->get(route('public.jobs.index'));
        $second->assertOk()->assertHeader('X-Page-Cache', 'HIT');

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $authRes = $this->actingAs($superAdmin)->get(route('public.jobs.index'));
        $authRes->assertOk();
        $this->assertNull($authRes->headers->get('X-Page-Cache'));
    }

    public function test_public_search_anti_flood_rate_limiter_blocks_excessive_bursts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $hit429 = false;
        for ($i = 0; $i < 30; $i++) {
            $res = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
                ->get(route('public.jobs.index', ['search' => 'developer']));

            if ($res->getStatusCode() === 429) {
                $hit429 = true;
                break;
            }
            $res->assertOk();
        }

        $this->assertTrue($hit429, 'Flood pencarian publik dari 1 IP harus diblokir dengan HTTP 429.');
    }
}
