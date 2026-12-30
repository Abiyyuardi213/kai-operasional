<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('train_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_id')->constrained('trains')->cascadeOnDelete();
            $table->foreignId('station_id')->nullable()->constrained('stations')->nullOnDelete();
            $table->string('station_code', 10);
            $table->string('station_name', 150);
            $table->unsignedSmallInteger('stop_order');
            $table->unsignedSmallInteger('max_speed_kmh')->nullable();
            $table->time('arrival_time')->nullable();
            $table->time('departure_time')->nullable();
            $table->boolean('is_pass_through')->default(false);
            $table->unsignedTinyInteger('day_offset')->default(0);
            $table->string('crossing_note', 255)->nullable();
            $table->timestamps();

            $table->index(['train_id', 'stop_order']);
            $table->index(['station_id', 'departure_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('train_schedules');
    }
};
