<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AnalyticsAndSocialTest extends TestCase
{
    public function test_public_visits_are_counted_without_storing_ip_and_bots_are_ignored(): void
    {
        $this->get('/', ['Referer' => 'https://m.facebook.com/somepost', 'User-Agent' => 'Mozilla/5.0'])->assertOk();
        $this->get('/', ['User-Agent' => 'Mozilla/5.0'])->assertOk();
        $this->get('/', ['User-Agent' => 'Googlebot/2.1'])->assertOk();

        $this->assertSame(2, (int) DB::table('analytics_pages')->where('path', '/')->value('views'));
        $this->assertSame(1, DB::table('analytics_visitors')->count());
        $this->assertSame(1, (int) DB::table('analytics_sources')->where('source', 'Facebook')->value('visits'));
        $this->assertStringNotContainsString('127.0.0.1', json_encode(DB::table('analytics_visitors')->get()));
    }

    public function test_admin_pages_are_not_counted_and_dashboard_is_permissioned(): void
    {
        $this->actingAsStaff($this->staff('publisher'))->get(route('admin.analytics'))->assertOk()->assertSee('Site analytics');
        $this->assertSame(0, DB::table('analytics_pages')->count());
        $this->actingAsStaff($this->staff('finance_officer'))->get(route('admin.analytics'))->assertForbidden();
    }

    public function test_social_links_and_share_buttons_render(): void
    {
        Setting::put('social.telegram', 'https://t.me/example_channel');
        Setting::put('social.facebook', 'javascript:alert(1)');
        $post = Post::forceCreate(['slug' => 'hello', 'locale' => 'en', 'title' => 'Hello', 'type' => 'news', 'body' => 'x', 'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subHour()]);
        $this->get(route('news.show', $post->slug))->assertOk()
            ->assertSee('https://t.me/example_channel', false)->assertDontSee('javascript:alert', false)
            ->assertSee('t.me/share/url', false)->assertSee('og:type" content="article', false);
    }

    public function test_new_public_posts_are_shared_once_to_telegram(): void
    {
        config(['services.telegram.bot_token' => 'TEST', 'services.telegram.channel' => '@test']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $publisher = $this->staff('publisher');
        Post::forceCreate(['slug' => 'news-1', 'locale' => 'en', 'title' => 'Big news', 'type' => 'news', 'excerpt' => 'Short', 'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subMinute(), 'publisher_id' => $publisher->id]);
        Post::forceCreate(['slug' => 'members-only', 'locale' => 'en', 'title' => 'Private', 'type' => 'news', 'status' => 'published', 'visibility' => 'members', 'published_at' => now()->subMinute(), 'publisher_id' => $publisher->id]);
        Post::forceCreate(['slug' => 'seeded', 'locale' => 'en', 'title' => 'Seeded', 'type' => 'news', 'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subMinute()]);

        $this->artisan('social:share-due')->assertSuccessful();
        $this->artisan('social:share-due')->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => str_contains($r['text'], 'Big news') && str_contains($r['text'], 'utm_source=telegram'));
    }

    public function test_two_factor_setup_shows_qr_code_with_key_fallback(): void
    {
        $this->actingAs($this->staff('publisher')->forceFill(['mfa_secret' => null, 'mfa_enabled_at' => null]))
            ->get(route('mfa.setup'))->assertOk()->assertSee('data-qr="otpauth://', false)->assertSee('Enter the setup key instead');
    }

    public function test_several_pictures_upload_at_once_and_large_ones_are_shrunk(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAsStaff($this->staff('content_editor'))->post(route('admin.media.store'), [
            'files' => [\Illuminate\Http\UploadedFile::fake()->image('team-photo.jpg', 3000, 2000), \Illuminate\Http\UploadedFile::fake()->image('logo.png', 400, 400)],
            'consent_confirmed' => '1',
        ])->assertSessionHas('success', '2 pictures uploaded.');
        $big = \App\Models\Media::where('original_name', 'team-photo.jpg')->first();
        $this->assertSame('team photo', $big->alt_text);
        [$w] = getimagesize(\Illuminate\Support\Facades\Storage::disk('public')->path($big->path));
        $this->assertSame(2000, $w);
    }

    public function test_applicant_uploads_several_documents_at_once(): void
    {
        $app = $this->submittedApplication();
        $app->update(['state' => 'draft']);
        $this->actingAs($app->user)->post('/account/application/documents', ['document_type' => 'license', 'files' => [
            \Illuminate\Http\UploadedFile::fake()->create('a.pdf', 50, 'application/pdf'), \Illuminate\Http\UploadedFile::fake()->image('b.jpg', 800, 600),
        ]])->assertSessionHas('success', '2 documents uploaded.');
        $this->assertSame(2, $app->documents()->count());
    }
}
