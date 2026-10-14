<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Per-user UI preferences (e.g. key "sidebar" → {"expanded": ["sales"], "collapsed": false}).
| One row per user + key; FK targets tb_user (project auth table).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_user_preferences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('key', 100);
            $table->json('value');
            $table->timestamps();

            $table->unique(['user_id', 'key']);
            $table->foreign('user_id')->references('id')->on('tb_user')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_user_preferences');
    }
};
