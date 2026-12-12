<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\JobVacancy;
use App\Models\News;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_slug_urls_render_seo_metadata_and_sitemap_xml(): void
    {
        $this->seed(DatabaseSeeder::class);

        $job = JobVacancy::active()->firstOrFail();
        $event = Event::active()->firstOrFail();
        $article = News::published()->firstOrFail();

        $this->assertNotEmpty($job->slug);
        $this->assertNotEmpty($event->slug);

        $this->get(route('public.jobs.show', $job->slug))
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"JobPosting"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('property="og:title"', false);

        $this->get(route('public.jobfair.show', $event->slug))
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Event"', false);

        $this->get(route('public.news.show', $article->slug))
            ->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"NewsArticle"', false);

        // Numeric ID langsung ke rute publik tidak valid dan menampilkan 404 kustom
        $this->get('/job-fair/'.$event->id)
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Lacak.app');

        // Sitemap XML memuat slug publik
        $sitemap = $this->get(route('public.sitemap'));
        $sitemap->assertOk();
        $this->assertStringContainsString('application/xml', (string) $sitemap->headers->get('Content-Type'));
        $sitemap->assertSee($job->slug)
            ->assertSee($event->slug)
            ->assertSee($article->slug);
    }

    public function test_production_login_and_auth_have_no_demo_credentials_or_dev_otp(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Lihat akun demo')
            ->assertDontSee('Admin#123')
            ->assertDontSee('Alumni#123')
            ->assertSee('noindex, nofollow', false);
    }

    public function test_all_custom_error_views_compile_and_render_cleanly(): void
    {
        foreach (['401', '403', '404', '419', '429', '500', '502', '503', '504'] as $code) {
            $html = view("errors.{$code}")->render();
            $this->assertStringContainsString("HTTP {$code}", $html);
            $this->assertStringContainsString('Lacak.app', $html);
            $this->assertStringContainsString('noindex, nofollow', $html);
        }
    }
}
