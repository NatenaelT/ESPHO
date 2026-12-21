<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Resource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_public_pages_render(): void
    {
        foreach (['/', '/about', '/membership', '/news', '/events', '/events?when=past', '/resources', '/programs', '/contact', '/login', '/register', '/forgot-password', '/sitemap.xml', '/robots.txt', '/up'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_contact_form_stores_message_and_validates(): void
    {
        $this->post('/contact', [])->assertSessionHasErrors(['name', 'email', 'subject', 'message']);
        $this->post('/contact', ['name' => 'A', 'email' => 'a@example.org', 'subject' => 'Hi', 'message' => 'Hello'])->assertSessionHas('success');
        $this->assertSame(1, ContactMessage::count());
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/contact', ['name' => 'A', 'email' => 'a@example.org', 'subject' => 'Hi', 'message' => 'Hello', 'website' => 'spam'])->assertSessionHasErrors('website');
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_scheduled_and_draft_content_is_hidden(): void
    {
        Post::create(['title' => 'Draft', 'slug' => 'draft', 'locale' => 'en', 'status' => 'draft', 'visibility' => 'public', 'type' => 'news']);
        Post::create(['title' => 'Future', 'slug' => 'future', 'locale' => 'en', 'status' => 'published', 'visibility' => 'public', 'type' => 'news', 'published_at' => now()->addDay()]);
        Post::create(['title' => 'Live', 'slug' => 'live', 'locale' => 'en', 'status' => 'published', 'visibility' => 'public', 'type' => 'news', 'published_at' => now()->subDay()]);
        $this->get('/news/draft')->assertNotFound();
        $this->get('/news/future')->assertNotFound();
        $this->get('/news/live')->assertOk()->assertSee('Live');
    }

    public function test_markdown_escapes_html(): void
    {
        Post::create(['title' => 'X', 'slug' => 'x', 'locale' => 'en', 'status' => 'published', 'visibility' => 'public', 'type' => 'news', 'published_at' => now()->subDay(), 'body' => '<script>alert(1)</script>']);
        $this->get('/news/x')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_members_only_resource_download_requires_active_membership(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('resources/a.pdf', 'pdf');
        $r = Resource::create(['title' => 'Guide', 'slug' => 'guide', 'locale' => 'en', 'type' => 'guideline', 'status' => 'published', 'visibility' => 'members', 'published_at' => now()->subDay(), 'file_key' => 'resources/a.pdf', 'file_name' => 'a.pdf']);
        $signed = URL::temporarySignedRoute('resources.download', now()->addMinutes(5), ['resource' => $r->id]);

        $this->get($signed)->assertForbidden();
        $this->get(route('resources.download', $r))->assertForbidden(); // unsigned
        $this->actingAs($this->memberWithProfile())->get($signed)->assertForbidden(); // not an active member
    }

    public function test_private_storage_is_not_web_accessible(): void
    {
        $this->get('/storage/app/private/anything')->assertNotFound();
        $this->get('/../.env')->assertNotFound();
    }
}
