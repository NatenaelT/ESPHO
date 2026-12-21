<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\Membership;
use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CmsAndImportTest extends TestCase
{
    public function test_editor_drafts_and_submits_but_only_publisher_publishes(): void
    {
        $editor = $this->staff('content_editor');
        $this->actingAsStaff($editor)->post(route('admin.content.store', 'posts'), [
            'title' => 'Annual meeting', 'locale' => 'en', 'visibility' => 'public', 'type' => 'news', 'body' => 'Hello', 'workflow' => 'submit',
        ])->assertRedirect();
        $post = Post::firstOrFail();
        $this->assertSame('in_review', $post->status);
        $this->assertSame('annual-meeting', $post->slug);

        $this->post(route('admin.content.workflow', ['posts', $post->id]), ['action' => 'publish'])->assertForbidden();
        $this->get('/news/annual-meeting')->assertNotFound();

        $this->actingAsStaff($this->staff('publisher'))->post(route('admin.content.workflow', ['posts', $post->id]), ['action' => 'publish'])->assertRedirect();
        $this->assertSame('published', $post->fresh()->status);
        $this->get('/news/annual-meeting')->assertOk();

        // Editors cannot change published content.
        $this->actingAsStaff($editor)->put(route('admin.content.update', ['posts', $post->id]), ['title' => 'Changed', 'locale' => 'en', 'visibility' => 'public', 'type' => 'news'])->assertSessionHasErrors('title');
    }

    public function test_scheduled_publication_and_unpublish_command(): void
    {
        $pub = $this->staff('publisher');
        $this->actingAsStaff($pub)->post(route('admin.content.store', 'pages'), [
            'title' => 'Bylaws', 'locale' => 'en', 'visibility' => 'public', 'section' => 'about', 'body' => 'Text',
            'published_at' => now(config('society.timezone'))->addDay()->format('Y-m-d\TH:i'), 'workflow' => 'publish',
        ])->assertRedirect();
        $this->get('/p/bylaws')->assertNotFound();
        $this->travel(2)->days();
        $this->get('/p/bylaws')->assertOk();
    }

    public function test_member_register_import_preview_and_commit(): void
    {
        $cat = $this->category(100000, [], ['slug' => 'full']);
        $existing = $this->memberWithProfile(['member_no' => 'ESPHO-2020-00001']);
        $csv = "member_no,email,first_name,last_name,region,category,status,period_start,period_end\n"
            ."ESPHO-2021-00010,new@example.org,Hana,Tesfaye,Addis Ababa,full,active,2026-01-01,2026-12-31\n"
            ."ESPHO-2021-00011,NEW@example.org,Dup,Email,Addis Ababa,full,active,2026-01-01,2026-12-31\n"
            ."ESPHO-2020-00001,someone@example.org,Taken,Number,Addis Ababa,full,active,2026-01-01,2026-12-31\n"
            ."ESPHO-2021-00012,bad@example.org,Bad,Cat,Addis Ababa,nope,active,2026-01-01,2026-12-31\n";
        $officer = $this->staff('membership_officer');
        $this->actingAsStaff($officer)->post(route('admin.imports.upload'), ['file' => UploadedFile::fake()->createWithContent('register.csv', $csv)])->assertRedirect();
        $batch = ImportBatch::firstOrFail();
        $this->assertSame(4, $batch->row_count);
        $this->assertSame(1, $batch->valid_count);
        $this->assertSame(0, User::where('email', 'new@example.org')->count()); // nothing imported before commit

        $this->get(route('admin.imports.show', $batch))->assertOk()->assertSee('Duplicate e-mail');
        $this->post(route('admin.imports.commit', $batch), [])->assertSessionHasErrors('confirm');
        $this->post(route('admin.imports.commit', $batch), ['confirm' => '1'])->assertSessionHas('success');

        $u = User::where('email', 'new@example.org')->firstOrFail();
        $this->assertSame('ESPHO-2021-00010', $u->profile->member_no);
        $this->assertSame('import', $u->membership->periods()->first()->source);
        $this->assertSame(0, $u->invoices()->count()); // never fabricates paid records
        $this->post(route('admin.imports.commit', $batch), ['confirm' => '1'])->assertSessionHasErrors('confirm'); // not twice
    }

    public function test_public_verification_shows_limited_information(): void
    {
        $user = $this->memberWithProfile(['member_no' => 'ESPHO-2026-00001', 'license_number' => 'SECRET-LIC']);
        $m = Membership::create(['user_id' => $user->id, 'membership_category_id' => $this->category()->id, 'status' => 'active', 'starts_on' => now()->subMonth(), 'ends_on' => now()->addMonths(6), 'verification_token' => str_repeat('a', 40)]);
        $this->get(route('verify.member', $m->verification_token))->assertOk()->assertSee('Valid membership')->assertSee('ESPHO-2026-00001')
            ->assertDontSee('SECRET-LIC')->assertDontSee($user->email)->assertDontSee('+251911000000');
    }
}
