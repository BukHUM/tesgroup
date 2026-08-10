<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('corporate_posts')) {
            Schema::create('corporate_posts', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('slug')->unique();
                $table->string('excerpt', 500)->nullable();
                $table->longText('body')->nullable();
                $table->string('cover_path')->nullable();
                $table->string('status', 20)->default('draft'); // draft|published
                $table->timestamp('published_at')->nullable()->index();
                $table->foreignId('created_by')->nullable();
                $table->foreignId('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('corporate_faqs')) {
            Schema::create('corporate_faqs', function (Blueprint $table) {
                $table->id();
                $table->string('question');
                $table->text('answer');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('corporate_partners')) {
            Schema::create('corporate_partners', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('logo_path')->nullable();
                $table->string('url')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_published')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('corporate_contact_leads')) {
            Schema::create('corporate_contact_leads', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('organization')->nullable();
                $table->string('email');
                $table->string('phone')->nullable();
                $table->text('message');
                $table->string('ip', 45)->nullable();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('corporate_site_settings')) {
            Schema::create('corporate_site_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->json('value')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('corporate_site_settings');
        Schema::dropIfExists('corporate_contact_leads');
        Schema::dropIfExists('corporate_partners');
        Schema::dropIfExists('corporate_faqs');
        Schema::dropIfExists('corporate_posts');
    }
};
