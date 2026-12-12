<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NewsComment;
use App\Models\School;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DropdownBatchAnalyticsAndNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_searchable_dropdown_and_configurable_student_batch_load_more_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();

        Model::preventLazyLoading(true);
        try {
            // Dropdown dengan >= 5 opsi otomatis punya search input, atau searchable pada form
            $this->actingAs($superAdmin)
                ->get(route('admin.alumni.index', ['per_page' => 25]))
                ->assertOk()
                ->assertSee('Ambil 25')
                ->assertSee('Semua Data')
                ->assertSee('Cari pilihan...');

            // Opsi Semua Data (per_page=all) di seluruh 5 halaman daftar admin
            foreach ([
                'admin.applications.index',
                'admin.participants.index',
                'admin.alumni.index',
                'admin.users.index',
                'admin.tracers.index',
            ] as $routeName) {
                $this->actingAs($superAdmin)
                    ->get(route($routeName, ['per_page' => 'all']))
                    ->assertOk()
                    ->assertSee('Semua Data');

                $this->actingAs($superAdmin)
                    ->getJson(route($routeName, ['per_page' => 'all', 'partial' => 1]))
                    ->assertOk()
                    ->assertJsonPath('next_url', null);
            }

            // Partial batch endpoint di admin alumni, users, participants, dan tracers
            $this->actingAs($superAdmin)
                ->getJson(route('admin.alumni.index', ['per_page' => 10, 'page' => 1, 'partial' => 1]))
                ->assertOk()
                ->assertJsonStructure(['html', 'next_url']);

            $this->actingAs($superAdmin)
                ->getJson(route('admin.users.index', ['per_page' => 10, 'page' => 1, 'partial' => 1]))
                ->assertOk()
                ->assertJsonStructure(['html', 'next_url']);

            $this->actingAs($superAdmin)
                ->getJson(route('admin.participants.index', ['per_page' => 10, 'page' => 1, 'partial' => 1]))
                ->assertOk()
                ->assertJsonStructure(['html', 'next_url', 'ids']);

            $this->actingAs($superAdmin)
                ->getJson(route('admin.tracers.index', ['per_page' => 10, 'page' => 1, 'partial' => 1]))
                ->assertOk()
                ->assertJsonStructure(['html', 'next_url']);
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_admin_analytics_center_and_official_kop_reports_work_with_tenant_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $adminBkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $school1 = School::where('code', 'SMKN1PWT')->firstOrFail();
        $school2 = School::where('code', 'SMKTELKOM')->firstOrFail();

        Model::preventLazyLoading(true);
        try {
            $this->actingAs($superAdmin)
                ->get(route('admin.analytics.index'))
                ->assertOk()
                ->assertSee('Pusat Analitik & Ekspor Laporan')
                ->assertSee($school1->code)
                ->assertSee($school2->code);

            // Halaman Cetak / PDF Kop Resmi menampilkan Logo BKK di kiri & Logo Jateng di kanan
            $this->actingAs($superAdmin)
                ->get(route('admin.analytics.print', ['type' => 'summary']))
                ->assertOk()
                ->assertSee('images/logo-lacak.svg', false)
                ->assertSee('images/logo-jateng.png', false)
                ->assertSee('PEMERINTAH PROVINSI JAWA TENGAH');

            // Opsi "Semua Data" (limit=all) tersedia di halaman cetak tabel laporan
            $this->actingAs($superAdmin)
                ->get(route('admin.analytics.print', ['type' => 'alumni', 'limit' => 'all']))
                ->assertOk()
                ->assertSee('Semua Data')
                ->assertSee('Menampilkan seluruh data sesuai filter');

            // Admin BKK hanya bisa mencetak laporan sekolahnya sendiri meski mencoba filter school_id lain
            $bkkPrint = $this->actingAs($adminBkk1)
                ->get(route('admin.analytics.print', ['type' => 'summary', 'school_id' => $school2->id]));
            $bkkPrint->assertOk()
                ->assertSee($school1->name)
                ->assertDontSee($school2->name);

            // Ekspor Excel resmi menghasilkan berkas OpenXML (.xlsx) asli dengan PKZIP signature & tanggal terbaca
            $exportSummary = $this->actingAs($superAdmin)
                ->get(route('admin.analytics.export', ['type' => 'summary']));
            $exportSummary->assertOk();
            $this->assertStringContainsString(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                (string) $exportSummary->headers->get('Content-Type')
            );
            $this->assertStringContainsString('.xlsx', (string) $exportSummary->headers->get('Content-Disposition'));
            $this->assertStringStartsWith("PK\x03\x04", $exportSummary->getContent());

            $exportApplications = $this->actingAs($superAdmin)
                ->get(route('admin.analytics.export', ['type' => 'applications']));
            $exportApplications->assertOk();
            $this->assertStringStartsWith("PK\x03\x04", $exportApplications->getContent());
            $this->assertStringContainsString('Tanggal Lamar', $exportApplications->getContent());
            $this->assertStringContainsString(now()->format('Y'), $exportApplications->getContent());

            $exportTracers = $this->actingAs($superAdmin)
                ->get(route('admin.tracers.export'));
            $exportTracers->assertOk();
            $this->assertStringContainsString('.xlsx', (string) $exportTracers->headers->get('Content-Disposition'));
            $this->assertStringStartsWith("PK\x03\x04", $exportTracers->getContent());
            $this->assertStringContainsString('PEMERINTAH PROVINSI JAWA TENGAH', $exportTracers->getContent());
        } finally {
            Model::preventLazyLoading(false);
        }
    }

    public function test_news_supports_like_comment_and_share_with_moderation_authorization(): void
    {
        $this->seed(DatabaseSeeder::class);

        $article = News::published()->firstOrFail();
        $alumni1 = User::where('email', 'alumni1@smk.sch.id')->firstOrFail();
        $alumni2 = User::where('email', 'alumni2@smk.sch.id')->firstOrFail();
        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();

        // Halaman berita menampilkan tombol Suka, Komentar, dan Bagikan (WhatsApp / Salin Link)
        $this->get(route('public.news.show', $article->slug))
            ->assertOk()
            ->assertSee('Bagikan:')
            ->assertSee('WhatsApp')
            ->assertSee('Kirim Komentar');

        // Toggle Like & Unlike via JSON
        $this->actingAs($alumni1)
            ->postJson(route('public.news.like', $article->slug))
            ->assertOk()
            ->assertJson(['liked' => true, 'likes_count' => 1]);

        $this->actingAs($alumni1)
            ->postJson(route('public.news.like', $article->slug))
            ->assertOk()
            ->assertJson(['liked' => false, 'likes_count' => 0]);

        // Kirim komentar oleh alumni (aman dari XSS)
        $this->actingAs($alumni1)
            ->postJson(route('public.news.comment', $article->slug), [
                'content' => 'Info lowongan sangat membantu! <script>alert(1)</script>',
            ])
            ->assertOk()
            ->assertJsonPath('comments_count', 1);

        $comment = NewsComment::where('news_id', $article->id)->firstOrFail();
        $this->get(route('public.news.show', $article->slug))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);

        // Alumni lain dilarang menghapus komentar alumni1
        $this->actingAs($alumni2)
            ->delete(route('public.news.comment.destroy', $comment))
            ->assertForbidden();

        // Super Admin boleh menghapus komentar
        $this->actingAs($superAdmin)
            ->delete(route('public.news.comment.destroy', $comment))
            ->assertRedirect();

        $this->assertDatabaseMissing('news_comments', ['id' => $comment->id]);
    }

    public function test_admin_news_interactions_page_allows_school_scoped_bkk_and_all_access_for_super_admin(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::where('email', 'admin@lacak.app')->firstOrFail();
        $bkk1 = User::where('email', 'bkk1@smk.sch.id')->firstOrFail();
        $alumni1 = User::where('email', 'alumni1@smk.sch.id')->firstOrFail();
        $school1 = School::where('code', 'SMKN1PWT')->firstOrFail();
        $school2 = School::where('code', 'SMKTELKOM')->firstOrFail();

        $pusatNews = News::create([
            'school_id' => null,
            'created_by' => $superAdmin->id,
            'title' => 'Pengumuman BKK Pusat Jawa Tengah',
            'slug' => 'pengumuman-bkk-pusat-jateng',
            'category' => 'pengumuman',
            'summary' => 'Info resmi pusat',
            'content' => 'Konten berita pusat.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $smk1News = News::create([
            'school_id' => $school1->id,
            'created_by' => $bkk1->id,
            'title' => 'Rekrutmen Alumni SMKN 1 Purwokerto',
            'slug' => 'rekrutmen-smkn1-pwt',
            'category' => 'berita',
            'summary' => 'Info khusus SMKN 1',
            'content' => 'Konten berita SMKN 1.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $smk2News = News::create([
            'school_id' => $school2->id,
            'created_by' => $superAdmin->id,
            'title' => 'Agenda Karier SMK Telkom',
            'slug' => 'agenda-karier-smk-telkom',
            'category' => 'berita',
            'summary' => 'Info khusus SMK Telkom',
            'content' => 'Konten berita SMK Telkom.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $pusatComment = NewsComment::create([
            'news_id' => $pusatNews->id,
            'author_name' => 'Alumni Umum',
            'author_badge' => 'Alumni',
            'content' => 'Komentar pada berita pusat.',
        ]);

        $smk1Comment = NewsComment::create([
            'news_id' => $smk1News->id,
            'user_id' => $alumni1->id,
            'author_name' => $alumni1->name,
            'author_badge' => 'Alumni',
            'content' => 'Apakah berkas dibawa saat wawancara di SMKN 1?',
        ]);

        $smk2Comment = NewsComment::create([
            'news_id' => $smk2News->id,
            'author_name' => 'Alumni Telkom',
            'author_badge' => 'Alumni',
            'content' => 'Komentar khusus berita SMK Telkom.',
        ]);

        Model::preventLazyLoading(true);
        try {
            // Alumni dilarang mengakses halaman admin interaksi berita (dialihkan ke dashboard alumni)
            $this->actingAs($alumni1)
                ->get(route('admin.news.interactions'))
                ->assertRedirect(route('alumni.dashboard'));

            // Admin BKK SMKN 1 hanya melihat & membalas berita SMKN 1 (tidak melihat SMK 2 maupun Pusat)
            $this->actingAs($bkk1)
                ->get(route('admin.news.interactions'))
                ->assertOk()
                ->assertSee($smk1News->title)
                ->assertSee($smk1Comment->content)
                ->assertDontSee($smk2Comment->content)
                ->assertDontSee($pusatComment->content);

            // Admin BKK SMKN 1 membalas komentar & memberi like pada berita SMKN 1
            $this->actingAs($bkk1)
                ->postJson(route('admin.news.comments.reply', $smk1Comment), [
                    'content' => 'Betul, silakan bawa fotokopi ijazah dan CV terbaru.',
                ])
                ->assertOk()
                ->assertJsonPath('message', 'Balasan komentar berhasil dikirim.');

            $this->actingAs($bkk1)
                ->postJson(route('admin.news.like', $smk1News))
                ->assertOk()
                ->assertJson(['liked' => true, 'likes_count' => 1]);

            // Admin BKK SMKN 1 dilarang membalas, like, atau menghapus komentar berita SMK 2 dan BKK Pusat
            $this->actingAs($bkk1)
                ->post(route('admin.news.comments.reply', $smk2Comment), ['content' => 'Balas paksa'])
                ->assertForbidden();
            $this->actingAs($bkk1)
                ->post(route('admin.news.comments.reply', $pusatComment), ['content' => 'Balas paksa'])
                ->assertForbidden();
            $this->actingAs($bkk1)
                ->post(route('admin.news.like', $smk2News))
                ->assertForbidden();
            $this->actingAs($bkk1)
                ->delete(route('admin.news.comments.destroy', $smk2Comment))
                ->assertForbidden();

            // Super Admin dapat melihat, like, membalas, dan menghapus pada SEMUA berita (SMKN 1, SMK Telkom, Pusat)
            $this->actingAs($superAdmin)
                ->get(route('admin.news.interactions', ['per_page' => 'all']))
                ->assertOk()
                ->assertSee($smk1Comment->content)
                ->assertSee($smk2Comment->content)
                ->assertSee($pusatComment->content);

            $this->actingAs($superAdmin)
                ->postJson(route('admin.news.comments.reply', $smk2Comment), [
                    'content' => 'Balasan resmi Super Admin untuk SMK Telkom.',
                ])
                ->assertOk();

            $this->actingAs($superAdmin)
                ->postJson(route('admin.news.comments.reply', $pusatComment), [
                    'content' => 'Balasan resmi Super Admin untuk BKK Pusat.',
                ])
                ->assertOk();

            $this->actingAs($superAdmin)
                ->postJson(route('admin.news.like', $pusatNews))
                ->assertOk()
                ->assertJson(['liked' => true, 'likes_count' => 1]);

            // Balasan admin BKK tampil di halaman berita publik di bawah komentar terkait
            $this->get(route('public.news.show', $smk1News->slug))
                ->assertOk()
                ->assertSee('Apakah berkas dibawa saat wawancara di SMKN 1?')
                ->assertSee('Betul, silakan bawa fotokopi ijazah dan CV terbaru.');
        } finally {
            Model::preventLazyLoading(false);
        }
    }
}
