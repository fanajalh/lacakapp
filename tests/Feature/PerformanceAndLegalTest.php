<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\JobApplication;
use App\Models\JobVacancy;
use App\Models\News;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PerformanceAndLegalTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_alumni_feeds_load_neatly_and_support_partial_load_more(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $alumni = User::where('email', 'alumni1@smk.sch.id')->firstOrFail();

        // Tambahkan 9 berita ekstra agar total > 9 (memicu halaman 2 load-more 3x3)
        for ($i = 1; $i <= 9; $i++) {
            News::create([
                'school_id' => null,
                'created_by' => $superAdmin->id,
                'title' => "Berita BKK Ekstra {$i}",
                'slug' => "berita-bkk-ekstra-{$i}",
                'category' => 'berita',
                'summary' => 'Ringkasan berita BKK terbaru.',
                'content' => 'Isi berita BKK terbaru untuk alumni SMK.',
                'is_published' => true,
                'published_at' => now()->subMinutes($i),
            ]);
        }

        $newsPage1 = $this->get(route('public.news.index'));
        $newsPage1->assertOk()
            ->assertSee('md:grid-cols-3', false)
            ->assertSee('data-feed-more', false)
            ->assertCookie('lacak_feed_v');

        $newsPage2 = $this->getJson(route('public.news.index', ['page' => 2, 'partial' => 1]));
        $newsPage2->assertOk()
            ->assertJsonStructure(['html', 'next_url'])
            ->assertJsonPath('next_url', null);
        $this->assertNotEmpty($newsPage2->json('html'));

        // Tambahkan 9 lowongan ekstra agar total > 9 (memicu halaman 2 load-more 3x3)
        for ($i = 1; $i <= 9; $i++) {
            JobVacancy::create([
                'school_id' => null,
                'created_by' => $superAdmin->id,
                'title' => "Lowongan Ekstra {$i}",
                'company_name' => "PT Mitra {$i}",
                'location' => 'Purwokerto',
                'description' => 'Deskripsi lowongan ekstra.',
                'requirements' => 'Lulusan SMK.',
                'is_active' => true,
            ]);
        }

        // Halaman 1 publik menampilkan grid 3 kolom, tombol load-more + cookie versi cache
        $page1 = $this->get(route('public.jobs.index'));
        $page1->assertOk()
            ->assertSee('md:grid-cols-3', false)
            ->assertSee('data-feed-more', false)
            ->assertCookie('lacak_feed_v');
        $this->assertStringContainsString('max-age=60', (string) $page1->headers->get('Cache-Control'));

        // Halaman 2 partial JSON mengembalikan fragmen HTML & next_url = null
        $page2 = $this->getJson(route('public.jobs.index', ['page' => 2, 'partial' => 1]));
        $page2->assertOk()
            ->assertJsonStructure(['html', 'next_url'])
            ->assertJsonPath('next_url', null);
        $this->assertNotEmpty($page2->json('html'));

        // Portal alumni lowongan juga mendukung grid 3 kolom & partial load-more
        $this->actingAs($alumni)
            ->get(route('alumni.jobs.index'))
            ->assertOk()
            ->assertSee('lg:grid-cols-3', false);

        $this->actingAs($alumni)
            ->getJson(route('alumni.jobs.index', ['page' => 2, 'partial' => 1]))
            ->assertOk()
            ->assertJsonStructure(['html', 'next_url']);

        // Tambah 9 kegiatan ekstra & uji partial jobfair publik + alumni
        for ($i = 1; $i <= 9; $i++) {
            Event::create([
                'school_id' => null,
                'created_by' => $superAdmin->id,
                'title' => "Agenda Job Fair {$i}",
                'description' => 'Deskripsi kegiatan.',
                'event_type' => 'job_fair',
                'location_type' => 'offline',
                'location_details' => 'GOR Satria',
                'start_date' => now()->addDays(20 + $i),
                'is_active' => true,
            ]);
        }

        $this->get(route('public.jobfair.index'))
            ->assertOk()
            ->assertSee('md:grid-cols-3', false);

        $this->getJson(route('public.jobfair.index', ['page' => 2, 'partial' => 1]))
            ->assertOk()
            ->assertJsonStructure(['html', 'next_url']);

        $this->actingAs($alumni)
            ->get(route('alumni.events.index'))
            ->assertOk()
            ->assertSee('lg:grid-cols-3', false);

        $this->actingAs($alumni)
            ->getJson(route('alumni.events.index', ['page' => 2, 'partial' => 1]))
            ->assertOk()
            ->assertJsonStructure(['html', 'next_url']);

        // Tambah lamaran ekstra & uji partial admin applications + alumni applications
        $jobs = JobVacancy::active()->take(12)->get();
        foreach ($jobs as $job) {
            JobApplication::firstOrCreate(
                ['job_vacancy_id' => $job->id, 'user_id' => $alumni->id],
                ['cv_url' => 'job_applications/cv/sample-cv.pdf', 'status' => 'pending']
            );
        }

        $adminPartial = $this->actingAs($superAdmin)
            ->getJson(route('admin.applications.index', ['page' => 2, 'partial' => 1]));
        $adminPartial->assertOk()
            ->assertJsonStructure(['html', 'next_url', 'ids']);
        $this->assertNotEmpty($adminPartial->json('ids'));

        $this->actingAs($alumni)
            ->getJson(route('alumni.applications', ['page' => 2, 'partial' => 1]))
            ->assertOk()
            ->assertJsonStructure(['html', 'next_url']);
    }

    public function test_super_admin_can_edit_privacy_policy_and_terms_while_bkk_admin_is_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();

        // Admin BKK tidak boleh mengakses pengaturan kebijakan Super Admin
        $this->actingAs($adminBkk1)
            ->get(route('admin.legal.edit'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($adminBkk1)
            ->put(route('admin.legal.update'), [
                'privacy_title' => 'Blocked',
                'privacy_content' => 'Blocked',
                'terms_title' => 'Blocked',
                'terms_content' => 'Blocked',
            ])
            ->assertRedirect(route('admin.dashboard'));

        // Warm cache halaman publik
        $this->get(route('public.legal.privacy'))->assertOk()->assertSee('Kebijakan Privasi');
        $this->get(route('public.legal.terms'))->assertOk()->assertSee('Syarat dan Ketentuan');

        // Super Admin memperbarui isi kebijakan & ketentuan
        $this->actingAs($superAdmin)
            ->get(route('admin.legal.edit'))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->put(route('admin.legal.update'), [
                'privacy_title' => 'Kebijakan Privasi BKK 2026',
                'privacy_content' => 'Data alumni dijaga ketat sesuai aturan sekolah.',
                'terms_title' => 'Ketentuan Layanan Lacak.app',
                'terms_content' => 'Pendaftaran lowongan kerja BKK sepenuhnya gratis.',
            ])
            ->assertRedirect();

        // Perubahan langsung muncul di halaman publik (cache otomatis ter-invalidasi)
        Model::preventLazyLoading(true);
        try {
            $this->get(route('public.legal.privacy'))
                ->assertOk()
                ->assertSee('Kebijakan Privasi BKK 2026')
                ->assertSee('Data alumni dijaga ketat sesuai aturan sekolah.');

            $this->get(route('public.legal.terms'))
                ->assertOk()
                ->assertSee('Ketentuan Layanan Lacak.app')
                ->assertSee('Pendaftaran lowongan kerja BKK sepenuhnya gratis.');
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
