<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inverters', function (Blueprint $table) {
            $table->id();
            $table->string('brand');
            $table->string('model');
            $table->string('serial_number')->unique();
            $table->string('inverter_type');
            $table->decimal('power_rating', 8, 2);
            $table->decimal('input_voltage', 6, 1);
            $table->decimal('output_voltage', 6, 1);
            $table->decimal('frequency', 5, 1)->nullable();
            $table->decimal('efficiency', 5, 2)->nullable();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->string('department')->nullable();
            $table->text('location_detail')->nullable();
            $table->enum('status', ['active', 'maintenance', 'inactive'])->default('active');
            $table->string('qr_code')->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['brand', 'status']);
            $table->index('qr_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inverters');
    }
};
