<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function publishing(Blueprint $table): void
    {
        $table->string('locale', 8)->default('en');
        $table->string('status', 20)->default('draft')->index(); // draft, in_review, published, unpublished
        $table->string('visibility', 20)->default('public'); // public | members
        $table->timestamp('published_at')->nullable()->index(); // future = scheduled
        $table->timestamp('unpublish_at')->nullable();
        $table->string('meta_description', 300)->nullable();
        $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('publisher_id')->nullable()->constrained('users')->nullOnDelete();
    }

    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 20)->default('public');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('alt_text')->nullable();
            $table->boolean('consent_confirmed')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120);
            $table->string('title');
            $table->string('section', 30)->default('general')->index(); // about, membership, programs, policies, general
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable(); // Markdown (HTML escaped on render)
            $table->json('sections')->nullable(); // reusable blocks: [{type, heading, body}]
            $table->boolean('show_in_nav')->default(false);
            $table->unsignedSmallInteger('nav_order')->default(0);
            $this->publishing($table);
            $table->timestamps();
            $table->unique(['slug', 'locale']);
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150);
            $table->string('type', 20)->default('news')->index(); // news | announcement
            $table->string('title');
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $this->publishing($table);
            $table->timestamps();
            $table->unique(['slug', 'locale']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150);
            $table->string('type', 20)->default('conference')->index(); // conference, workshop, webinar, meeting
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_online')->default(false);
            $table->string('registration_url', 500)->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $this->publishing($table);
            $table->timestamps();
            $table->unique(['slug', 'locale']);
        });

        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150);
            $table->string('type', 30)->index(); // publication, guideline, presentation, training, document
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('authors')->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('external_url', 500)->nullable();
            $table->string('file_key')->nullable(); // private disk
            $table->string('file_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->string('tags')->nullable();
            $this->publishing($table);
            $table->timestamps();
            $table->unique(['slug', 'locale']);
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('website', 300)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('logo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_approved')->default(false)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20)->default('contact'); // contact | support | privacy
            $table->string('name');
            $table->string('email');
            $table->string('subject');
            $table->text('message');
            $table->string('status', 20)->default('new')->index(); // new, in_progress, closed
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['contact_messages', 'partners', 'resources', 'events', 'posts', 'pages', 'media'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
