<?php

namespace Tests\Feature;

use App\Mail\OtpNotificationMail;
use App\Models\AlumniProfile;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\MasterMajor;
use App\Models\News;
use App\Models\OtpCode;
use App\Models\School;
use App\Models\TracerSubmission;
use App\Models\User;
use App\Services\OtpService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LacakAppFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_page_renders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertOk()->assertSee('Lacak.app')->assertSee('Lowongan Kerja Terbaru');
        $this->get('/berita')->assertOk()->assertSee('Berita, Tips Karier');
        $this->get('/lowongan-kerja')->assertOk()->assertSee('Lowongan Kerja BKK SMK');
        $this->get('/job-fair')->assertOk()->assertSee('Job Fair');

        $article = News::firstOrFail();
        $this->get('/berita/'.$article->slug)->assertOk()->assertSee($article->title);

        $job = JobVacancy::firstOrFail();
        $this->get('/lowongan-kerja/'.$job->slug)->assertOk()->assertSee($job->title);

        $event = Event::firstOrFail();
        $this->get('/job-fair/'.$event->slug)->assertOk()->assertSee($event->title);
    }

    public function test_alumni_register_otp_verify_profile_tracer_job_and_event_flow(): void
    {
        Mail::fake();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $school = School::firstOrFail();
        $major = MasterMajor::where('school_id', $school->id)->firstOrFail();

        // 1. Register
        $res = $this->post('/register', [
            'name' => 'Andi Alumni',
            'nisn' => '0099887766',
            'email' => 'andi@alumni.test',
            'school_id' => $school->id,
            'password' => 'Password#123',
            'password_confirmation' => 'Password#123',
        ]);
        $res->assertRedirect(route('otp.verify.form', ['email' => 'andi@alumni.test']));

        $user = User::where('email', 'andi@alumni.test')->firstOrFail();
        $otp = OtpCode::where('user_id', $user->id)->where('context', 'verify')->firstOrFail();

        Mail::assertQueued(OtpNotificationMail::class, function (OtpNotificationMail $mail) use ($otp): bool {
            return $mail->hasTo('andi@alumni.test')
                && $mail->context === 'verify'
                && $mail->otpCode === $otp->code;
        });
        Mail::assertNotSent(OtpNotificationMail::class);

        // 2. Verify OTP -> auto login
        $verifyRes = $this->post('/verify-otp', [
            'email' => 'andi@alumni.test',
            'otp' => $otp->code,
        ]);
        $verifyRes->assertRedirect(route('alumni.profile.edit'));
        $this->assertAuthenticatedAs($user);

        // 3. Update Profile + add experience
        $this->post('/profil', [
            'name' => 'Andi Alumni',
            'nisn' => '0099887766',
            'major_id' => $major->id,
            'graduation_year' => 2025,
            'phone_number' => '081299998888',
            'about_me' => 'Siap bekerja di bidang IT.',
            'skills_text' => 'Laravel, PHP, MySQL',
        ])->assertRedirect();

        $this->post('/profil/pengalaman', [
            'company_name' => 'PT Demo',
            'position' => 'Intern',
            'start_date' => '2024-01-01',
            'end_date' => '2024-06-01',
            'is_current' => 0,
        ])->assertRedirect();

        // 4. Tracer Study: Belum Bekerja -> lalu pindah ke Bekerja
        $this->post('/tracer', [
            'status' => 'belum_bekerja',
            'notes' => 'Sedang melamar di posisi Web Developer.',
        ])->assertRedirect();

        $this->assertDatabaseHas('tracer_submissions', [
            'alumni_profile_id' => $user->fresh()->alumniProfile->id,
            'status' => 'belum_bekerja',
        ]);

        $this->post('/tracer', [
            'status' => 'bekerja',
            'company_name' => 'PT Griyasoft',
            'position' => 'Web Dev',
            'field_of_work' => 'IT',
            'start_date' => '2025-07-01',
            'location_scale' => 'dalam_kota',
            'location_country' => 'dalam_negeri',
            'salary_range' => 'umr_-_5_juta',
            'is_linear' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('tracer_works', ['company_name' => 'PT Griyasoft']);

        // 5. Lamar Lowongan + Tracking
        $job = JobVacancy::active()->visibleTo($user)->firstOrFail();
        $cv = UploadedFile::fake()->create('cv-andi.pdf', 120, 'application/pdf');

        $this->post(route('alumni.jobs.apply', $job->slug), [
            'cv' => $cv,
            'cover_letter' => 'Mohon dipertimbangkan.',
        ])->assertRedirect(route('alumni.applications'));

        $this->assertDatabaseHas('job_applications', [
            'job_vacancy_id' => $job->id,
            'user_id' => $user->id,
            'status' => 'pending',
        ]);

        $this->get(route('alumni.applications'))
            ->assertOk()
            ->assertSee($job->title)
            ->assertSee('Menunggu');

        // 6. Daftar Event
        $event = Event::active()->visibleTo($user)->firstOrFail();
        $this->post(route('alumni.events.register', $event->slug))
            ->assertRedirect(route('alumni.events.mine'));

        $this->assertDatabaseHas('event_participants', [
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => 'registered',
        ]);
    }

    public function test_admin_multi_tenant_isolation_and_excel_export(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();

        // Super Admin can access dashboard, schools, and export xlsx
        $this->actingAs($superAdmin)->get('/admin')->assertOk()->assertSee('Analitik Global');
        $this->actingAs($superAdmin)->get('/admin/schools')->assertOk();
        $exportRes = $this->actingAs($superAdmin)->get('/admin/export/tracer');
        $exportRes->assertOk();

        // Admin BKK 1 can access dashboard & export, but NOT /admin/schools
        $this->actingAs($adminBkk1)->get('/admin')->assertOk();
        $this->actingAs($adminBkk1)->get('/admin/schools')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($adminBkk1)->get('/admin/tracers')->assertOk();
        $this->actingAs($adminBkk1)->get('/admin/export/tracer')->assertOk();

        // Admin BKK 1 updates application status of an alumni from their school
        $appSchool1 = JobApplication::whereHas('user', fn ($q) => $q->where('school_id', $adminBkk1->school_id))->firstOrFail();
        $this->actingAs($adminBkk1)
            ->patch(route('admin.applications.status', $appSchool1), [
                'status' => 'accepted',
                'admin_notes' => 'Lolos wawancara.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('job_applications', [
            'id' => $appSchool1->id,
            'status' => 'accepted',
            'admin_notes' => 'Lolos wawancara.',
        ]);

        // Admin BKK 1 cannot edit a Pusat (school_id = null) job
        $globalJob = JobVacancy::whereNull('school_id')->firstOrFail();
        $this->actingAs($adminBkk1)
            ->patch(route('admin.jobs.toggle', $globalJob))
            ->assertForbidden();
    }

    public function test_admin_full_crud_across_modules_with_tenant_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $school1 = School::findOrFail($adminBkk1->school_id);
        $school2 = School::where('id', '!=', $school1->id)->firstOrFail();

        // Super Admin: update school
        $this->actingAs($superAdmin)->put(route('admin.schools.update', $school1), [
            'name' => $school1->name.' Updated',
            'code' => $school1->code,
            'email' => $school1->email,
            'phone' => $school1->phone,
            'address' => $school1->address,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('schools', ['id' => $school1->id, 'name' => $school1->name.' Updated']);

        // Major update & tenant check
        $major1 = MasterMajor::where('school_id', $school1->id)->firstOrFail();
        $major2 = MasterMajor::where('school_id', $school2->id)->firstOrFail();
        $this->actingAs($adminBkk1)->put(route('admin.majors.update', $major1), [
            'code' => $major1->code,
            'name' => 'Jurusan Updated BKK1',
        ])->assertRedirect();
        $this->assertDatabaseHas('master_majors', ['id' => $major1->id, 'name' => 'Jurusan Updated BKK1']);
        $this->actingAs($adminBkk1)->put(route('admin.majors.update', $major2), [
            'code' => $major2->code,
            'name' => 'Blocked',
        ])->assertForbidden();

        // User update & tenant check
        $alumni1 = User::where('school_id', $school1->id)->where('role', 'alumni')->firstOrFail();
        $alumni2 = User::where('school_id', $school2->id)->where('role', 'alumni')->firstOrFail();
        $this->actingAs($adminBkk1)->put(route('admin.users.update', $alumni1), [
            'name' => 'Alumni Updated Name',
            'email' => $alumni1->email,
            'nisn' => $alumni1->nisn,
            'role' => 'alumni',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $alumni1->id, 'name' => 'Alumni Updated Name']);
        $this->actingAs($adminBkk1)->put(route('admin.users.update', $alumni2), [
            'name' => 'Blocked',
            'email' => $alumni2->email,
            'role' => 'alumni',
        ])->assertForbidden();

        // Job update & tenant check
        $job1 = JobVacancy::where('school_id', $school1->id)->firstOrFail();
        $globalJob = JobVacancy::whereNull('school_id')->firstOrFail();
        $this->actingAs($adminBkk1)->put(route('admin.jobs.update', $job1), [
            'title' => 'Posisi Updated BKK1',
            'company_name' => $job1->company_name,
            'location' => 'Purwokerto',
            'description' => 'Deskripsi terbaru',
            'requirements' => 'Syarat terbaru',
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('job_vacancies', ['id' => $job1->id, 'title' => 'Posisi Updated BKK1']);
        $this->actingAs($adminBkk1)->put(route('admin.jobs.update', $globalJob), [
            'title' => 'Blocked',
            'company_name' => $globalJob->company_name,
            'description' => 'x',
            'requirements' => 'y',
        ])->assertForbidden();

        // Event update & News update
        $event1 = Event::where('school_id', $school1->id)->firstOrFail();
        $this->actingAs($adminBkk1)->put(route('admin.events.update', $event1), [
            'title' => 'Event Updated BKK1',
            'description' => 'Deskripsi event baru',
            'event_type' => 'job_fair',
            'location_type' => 'offline',
            'location_details' => 'Aula SMKN 1',
            'start_date' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('events', ['id' => $event1->id, 'title' => 'Event Updated BKK1']);

        $news1 = News::firstOrFail();
        $this->actingAs($superAdmin)->put(route('admin.news.update', $news1), [
            'school_id' => $news1->school_id,
            'title' => 'Berita Updated Super',
            'category' => 'pengumuman',
            'summary' => 'Ringkasan diperbarui',
            'content' => 'Konten berita lengkap diperbarui.',
            'is_published' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('news', ['id' => $news1->id, 'title' => 'Berita Updated Super']);

        // Alumni profile update & Tracer delete
        $profile1 = AlumniProfile::whereHas('user', fn ($q) => $q->where('school_id', $school1->id))->firstOrFail();
        $this->actingAs($adminBkk1)->put(route('admin.alumni.update', $profile1), [
            'major_id' => $major1->id,
            'graduation_year' => 2025,
            'phone_number' => '081234567890',
            'about_me' => 'Profil diperbarui admin BKK',
        ])->assertRedirect();
        $this->assertDatabaseHas('alumni_profiles', ['id' => $profile1->id, 'phone_number' => '081234567890']);

        // Delete application, participant, tracer
        $app1 = JobApplication::whereHas('user', fn ($q) => $q->where('school_id', $school1->id))->firstOrFail();
        $this->actingAs($adminBkk1)->delete(route('admin.applications.destroy', $app1))->assertRedirect();
        $this->assertDatabaseMissing('job_applications', ['id' => $app1->id]);

        $participant1 = EventParticipant::whereHas('user', fn ($q) => $q->where('school_id', $school1->id))->firstOrFail();
        $this->actingAs($adminBkk1)->delete(route('admin.participants.destroy', $participant1))->assertRedirect();
        $this->assertDatabaseMissing('event_participants', ['id' => $participant1->id]);

        $tracer1 = TracerSubmission::whereHas('alumniProfile.user', fn ($q) => $q->where('school_id', $school1->id))->firstOrFail();
        $this->actingAs($adminBkk1)->delete(route('admin.tracers.destroy', $tracer1))->assertRedirect();
        $this->assertDatabaseMissing('tracer_submissions', ['id' => $tracer1->id]);
    }

    public function test_alumni_crud_update_and_cancel_actions(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $alumni = User::where('role', 'alumni')->whereHas('alumniProfile')->firstOrFail();
        $profile = $alumni->alumniProfile;

        // Add & Update experience
        $this->actingAs($alumni)->post(route('alumni.experiences.store'), [
            'company_name' => 'PT Awal',
            'position' => 'Staff',
            'start_date' => '2024-01-01',
            'end_date' => '2024-05-01',
            'is_current' => 0,
        ])->assertRedirect();

        $exp = $profile->experiences()->latest('id')->firstOrFail();
        $this->actingAs($alumni)->put(route('alumni.experiences.update', $exp->id), [
            'company_name' => 'PT Baru Maju',
            'position' => 'Senior Staff',
            'start_date' => '2024-01-01',
            'is_current' => 1,
            'description' => 'Update deskripsi',
        ])->assertRedirect();
        $this->assertDatabaseHas('alumni_experiences', [
            'id' => $exp->id,
            'company_name' => 'PT Baru Maju',
            'position' => 'Senior Staff',
            'is_current' => 1,
        ]);

        // Apply to a new job, edit pending application, then cancel it
        $appliedJobIds = JobApplication::where('user_id', $alumni->id)->pluck('job_vacancy_id');
        $job = JobVacancy::active()->visibleTo($alumni)->whereNotIn('id', $appliedJobIds)->firstOrFail();

        $this->actingAs($alumni)->post(route('alumni.jobs.apply', $job->slug), [
            'cv' => UploadedFile::fake()->create('cv1.pdf', 100, 'application/pdf'),
            'cover_letter' => 'Surat awal',
        ])->assertRedirect(route('alumni.applications'));

        $app = JobApplication::where('user_id', $alumni->id)->where('job_vacancy_id', $job->id)->firstOrFail();

        // Owner & Super Admin can view CV (200), other school admin gets 403
        $this->actingAs($alumni)->get(route('documents.cv', $app))->assertOk();
        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $this->actingAs($superAdmin)->get(route('documents.cv', $app))->assertOk();
        $otherSchoolAdmin = User::where('role', 'admin_bkk')->where('school_id', '!=', $alumni->school_id)->firstOrFail();
        $this->actingAs($otherSchoolAdmin)->get(route('documents.cv', $app))->assertForbidden();

        $this->actingAs($alumni)->put(route('alumni.applications.update', $app->id), [
            'cv' => UploadedFile::fake()->create('cv2.pdf', 100, 'application/pdf'),
            'cover_letter' => 'Surat revisi terbaru',
        ])->assertRedirect();
        $this->assertDatabaseHas('job_applications', ['id' => $app->id, 'cover_letter' => 'Surat revisi terbaru']);

        $this->actingAs($alumni)->delete(route('alumni.applications.destroy', $app->id))->assertRedirect();
        $this->assertDatabaseMissing('job_applications', ['id' => $app->id]);

        // Register event & cancel registration
        $joinedEventIds = EventParticipant::where('user_id', $alumni->id)->pluck('event_id');
        $event = Event::active()->visibleTo($alumni)->whereNotIn('id', $joinedEventIds)->firstOrFail();

        $this->actingAs($alumni)->post(route('alumni.events.register', $event->slug))->assertRedirect(route('alumni.events.mine'));
        $participant = EventParticipant::where('user_id', $alumni->id)->where('event_id', $event->id)->firstOrFail();

        $this->actingAs($alumni)->delete(route('alumni.events.cancel', $participant->id))->assertRedirect();
        $this->assertDatabaseMissing('event_participants', ['id' => $participant->id]);

        // Delete own tracer submission
        $this->actingAs($alumni)->delete(route('alumni.tracer.destroy'))->assertRedirect();
        $this->assertDatabaseMissing('tracer_submissions', ['alumni_profile_id' => $profile->id]);
    }

    public function test_otp_emails_for_verify_and_reset_are_queued_asynchronously(): void
    {
        Queue::fake();
        $this->seed(DatabaseSeeder::class);

        $user = User::where('role', 'alumni')->firstOrFail();
        $otpService = app(OtpService::class);

        $verifyCode = $otpService->send($user, 'verify');
        $resetCode = $otpService->send($user, 'reset');

        $this->assertTrue(is_subclass_of(OtpNotificationMail::class, ShouldQueue::class));

        Queue::assertPushed(SendQueuedMailable::class, 2);
        Queue::assertPushed(SendQueuedMailable::class, function (SendQueuedMailable $job) use ($verifyCode): bool {
            return $job->mailable instanceof OtpNotificationMail
                && $job->mailable->context === 'verify'
                && $job->mailable->otpCode === $verifyCode;
        });
        Queue::assertPushed(SendQueuedMailable::class, function (SendQueuedMailable $job) use ($resetCode): bool {
            return $job->mailable instanceof OtpNotificationMail
                && $job->mailable->context === 'reset'
                && $job->mailable->otpCode === $resetCode;
        });
    }
}
