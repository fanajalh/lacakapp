<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\School;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HrdAndEventTicketFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bulk_forward_hrd_review_portal_and_reject_remaining_flow(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $school1 = School::where('code', 'SMKN1PWT')->firstOrFail();
        $school2 = School::where('code', 'SMKTELKOM')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $adminBkk2 = User::where('email', 'bkk2@smk.sch.id')->firstOrFail();

        $job1 = JobVacancy::where('school_id', $school1->id)->firstOrFail();
        $job2 = JobVacancy::where('school_id', $school2->id)->firstOrFail();

        $alumniSchool1 = User::where('school_id', $school1->id)->where('role', 'alumni')->take(3)->get();
        $this->assertCount(3, $alumniSchool1);

        $cvPath = UploadedFile::fake()->create('cv-pelamar.pdf', 50, 'application/pdf')->store('job_applications/cv', 'public');

        $apps = $alumniSchool1->map(fn (User $alumni) => JobApplication::create([
            'job_vacancy_id' => $job1->id,
            'user_id' => $alumni->id,
            'cv_url' => $cvPath,
            'cover_letter' => 'Siap bekerja.',
            'status' => 'pending',
        ]));

        $alumniSchool2 = User::where('school_id', $school2->id)->where('role', 'alumni')->firstOrFail();
        $appSchool2 = JobApplication::create([
            'job_vacancy_id' => $job2->id,
            'user_id' => $alumniSchool2->id,
            'cv_url' => $cvPath,
            'status' => 'pending',
        ]);

        // Isolasi multi-tenant: Admin BKK 1 tidak boleh bulk update milik sekolah 2
        $this->actingAs($adminBkk1)
            ->patch(route('admin.applications.bulk-status'), [
                'application_ids' => [$appSchool2->id],
                'status' => 'forwarded',
            ])
            ->assertForbidden();

        // Admin BKK 1 menyerahkan 2 dari 3 pelamar ke HRD (1 masih pending di BKK)
        $this->actingAs($adminBkk1)
            ->patch(route('admin.applications.bulk-status'), [
                'application_ids' => [$apps[0]->id, $apps[1]->id],
                'status' => 'forwarded',
                'admin_notes' => 'Berkas diteruskan ke HRD.',
            ])
            ->assertRedirect();

        $this->assertSame('forwarded', $apps[0]->fresh()->status);
        $this->assertSame('forwarded', $apps[1]->fresh()->status);
        $this->assertSame('pending', $apps[2]->fresh()->status);

        // Admin BKK 2 tidak boleh mengaktifkan link HRD untuk lowongan sekolah 1
        $this->actingAs($adminBkk2)
            ->post(route('admin.jobs.hrd-link', $job1))
            ->assertForbidden();

        // Admin BKK 1 mengaktifkan link review HRD
        $this->actingAs($adminBkk1)
            ->post(route('admin.jobs.hrd-link', $job1))
            ->assertRedirect();

        $job1->refresh();
        $this->assertTrue($job1->hrd_token_enabled);
        $this->assertNotEmpty($job1->hrd_token);

        // Portal HRD dapat diakses tanpa login menggunakan token rahasia
        $this->get(route('hrd.review.show', $job1->hrd_token))
            ->assertOk()
            ->assertSee($alumniSchool1[0]->name)
            ->assertSee($alumniSchool1[1]->name)
            ->assertDontSee($alumniSchool1[2]->name); // yang masih pending tidak muncul di HRD

        // HRD dapat melihat CV kandidat yang diserahkan, tapi tidak untuk yang masih pending
        $this->get(route('hrd.review.cv', [$job1->hrd_token, $apps[0]]))->assertOk();
        $this->get(route('hrd.review.cv', [$job1->hrd_token, $apps[2]]))->assertNotFound();

        // HRD menerima kandidat pertama
        $this->patch(route('hrd.review.status', [$job1->hrd_token, $apps[0]]), [
            'status' => 'accepted',
            'admin_notes' => 'Selamat bergabung.',
        ])->assertRedirect();

        $this->assertSame('accepted', $apps[0]->fresh()->status);

        // HRD menandai sisa pelamar yang belum diputus menjadi Tidak Lolos
        $this->post(route('hrd.review.reject-remaining', $job1->hrd_token), [
            'admin_notes' => 'Kuota posisi sudah terpenuhi.',
        ])->assertRedirect();

        $this->assertSame('accepted', $apps[0]->fresh()->status);
        $this->assertSame('rejected', $apps[1]->fresh()->status);
        $this->assertSame('Kuota posisi sudah terpenuhi.', $apps[1]->fresh()->admin_notes);
        $this->assertSame('pending', $apps[2]->fresh()->status);

        // Alumni melihat status terbaru di menu Tracking Lamaran
        $this->actingAs($alumniSchool1[1])
            ->get(route('alumni.applications'))
            ->assertOk()
            ->assertSee('Tidak Lolos');

        // Jika link HRD dinonaktifkan, akses ke portal HRD mengembalikan 404
        $this->actingAs($adminBkk1)
            ->post(route('admin.jobs.hrd-link', $job1))
            ->assertRedirect();

        $this->get(route('hrd.review.show', $job1->hrd_token))->assertNotFound();
    }

    public function test_event_ticket_qr_generation_and_admin_scanner_checkin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $school1 = School::where('code', 'SMKN1PWT')->firstOrFail();
        $school2 = School::where('code', 'SMKTELKOM')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $alumni1 = User::where('school_id', $school1->id)->where('role', 'alumni')->firstOrFail();
        $alumni2 = User::where('school_id', $school2->id)->where('role', 'alumni')->firstOrFail();

        $event1 = Event::where('school_id', $school1->id)->firstOrFail();
        $event2 = Event::where('school_id', $school2->id)->firstOrFail();

        // Bersihkan partisipasi bawaan seeder untuk event1 agar test murni daftar baru
        EventParticipant::where('event_id', $event1->id)->where('user_id', $alumni1->id)->delete();

        $this->actingAs($alumni1)
            ->post(route('alumni.events.register', $event1->slug))
            ->assertRedirect(route('alumni.events.mine'));

        $participant1 = EventParticipant::where('event_id', $event1->id)->where('user_id', $alumni1->id)->firstOrFail();
        $this->assertSame('registered', $participant1->status);
        $this->assertStringStartsWith('LCK-', (string) $participant1->ticket_code);

        // Alumni dapat membuka tiket miliknya, tetapi tidak tiket alumni lain
        $this->actingAs($alumni1)
            ->get(route('alumni.events.ticket', $participant1->ticket_code))
            ->assertOk()
            ->assertSee($participant1->ticket_code);

        $this->actingAs($alumni2)
            ->get(route('alumni.events.ticket', $participant1->ticket_code))
            ->assertNotFound();

        // Admin BKK 1 membuka halaman scanner dan memindai tiket alumni1
        $this->actingAs($adminBkk1)->get(route('admin.participants.scan'))->assertOk();

        $this->actingAs($adminBkk1)
            ->postJson(route('admin.participants.scan.submit'), [
                'ticket_code' => strtolower((string) $participant1->ticket_code),
                'event_id' => $event1->id,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'checked_in')
            ->assertJsonPath('participant.ticket_code', $participant1->ticket_code);

        $participant1->refresh();
        $this->assertSame('attended', $participant1->status);
        $this->assertNotNull($participant1->checked_in_at);

        // Scan ulang tiket yang sama mengembalikan already_attended
        $this->actingAs($adminBkk1)
            ->postJson(route('admin.participants.scan.submit'), [
                'ticket_code' => $participant1->ticket_code,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'already_attended');

        // Scan dengan filter event lain mengembalikan 422
        $this->actingAs($adminBkk1)
            ->postJson(route('admin.participants.scan.submit'), [
                'ticket_code' => $participant1->ticket_code,
                'event_id' => $event2->id,
            ])
            ->assertStatus(422);

        // Admin BKK 1 tidak boleh scan tiket alumni sekolah 2
        $participant2 = EventParticipant::firstOrCreate(
            ['event_id' => $event2->id, 'user_id' => $alumni2->id],
            ['status' => 'registered']
        );

        $this->actingAs($adminBkk1)
            ->postJson(route('admin.participants.scan.submit'), [
                'ticket_code' => $participant2->ticket_code,
            ])
            ->assertForbidden();
    }

    public function test_new_hrd_and_ticket_views_have_zero_lazy_loading_violations(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $school1 = School::findOrFail($adminBkk1->school_id);
        $job1 = JobVacancy::where('school_id', $school1->id)->firstOrFail();
        $job1->update(['hrd_token' => 'testhrdtoken123456', 'hrd_token_enabled' => true]);

        $participant1 = EventParticipant::where('school_id', $school1->id)->firstOrFail();
        $alumni1 = User::findOrFail($participant1->user_id);

        Model::preventLazyLoading(true);

        try {
            $this->actingAs($adminBkk1)->get(route('admin.applications.index', ['job_id' => $job1->id]))->assertOk();
            $this->actingAs($adminBkk1)->get(route('admin.participants.index'))->assertOk();
            $this->actingAs($adminBkk1)->get(route('admin.participants.scan'))->assertOk();
            $this->actingAs($alumni1)->get(route('alumni.events.ticket', $participant1->ticket_code))->assertOk();
            $this->get(route('hrd.review.show', $job1->hrd_token))->assertOk();
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_alumni_can_view_and_apply_to_jobs_from_any_school_and_hrd_sees_applicant_school(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $school1 = School::where('code', 'SMKN1PWT')->firstOrFail();
        $school2 = School::where('code', 'SMKTELKOM')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $adminBkk2 = User::where('email', 'bkk2@smk.sch.id')->firstOrFail();
        $alumni2 = User::where('school_id', $school2->id)->where('role', 'alumni')->firstOrFail();

        $job1 = JobVacancy::where('school_id', $school1->id)->active()->firstOrFail();

        // Alumni sekolah 2 dapat melihat & melamar lowongan milik sekolah 1
        $this->actingAs($alumni2)
            ->get(route('alumni.jobs.index'))
            ->assertOk()
            ->assertSee($job1->title);

        $this->actingAs($alumni2)
            ->get(route('alumni.jobs.show', $job1->slug))
            ->assertOk()
            ->assertSee($job1->title);

        $this->actingAs($alumni2)
            ->post(route('alumni.jobs.apply', $job1->slug), [
                'cv' => UploadedFile::fake()->create('cv-lintas-sekolah.pdf', 80, 'application/pdf'),
                'cover_letter' => 'Melamar lintas sekolah.',
            ])
            ->assertRedirect(route('alumni.applications'));

        $app = JobApplication::where('job_vacancy_id', $job1->id)
            ->where('user_id', $alumni2->id)
            ->firstOrFail();

        // BKK sekolah 2 meneruskan lamaran alumninya ke HRD, dan BKK sekolah 1 mengaktifkan link HRD
        $this->actingAs($adminBkk2)
            ->patch(route('admin.applications.status', $app), ['status' => 'forwarded'])
            ->assertRedirect();

        $this->actingAs($adminBkk1)
            ->post(route('admin.jobs.hrd-link', $job1))
            ->assertRedirect();

        $job1->refresh();

        // Portal HRD menampilkan kandidat beserta asal sekolahnya
        $this->get(route('hrd.review.show', $job1->hrd_token))
            ->assertOk()
            ->assertSee($alumni2->name)
            ->assertSee($school2->name);
    }
}
