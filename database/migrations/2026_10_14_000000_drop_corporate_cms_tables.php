<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Corporate CMS moved to the standalone tesgroup-corporate app.
 * Drop leftover tables from the monorepo install.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('corporate_contact_leads');
        Schema::dropIfExists('corporate_partners');
        Schema::dropIfExists('corporate_faqs');
        Schema::dropIfExists('corporate_posts');
        Schema::dropIfExists('corporate_site_settings');
    }

    public function down(): void
    {
        // Recreate is intentionally omitted — restore from tesgroup-corporate migrations if needed.
    }
};
