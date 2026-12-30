<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('train_realizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_operation_id')->constrained('train_operations')->cascadeOnDelete();
            $table->foreignId('train_schedule_id')->constrained('train_schedules')->cascadeOnDelete();
            $table->foreignId('station_id')->nullable()->constrained('stations')->nullOnDelete();
            $table->string('station_code', 10);
            $table->dateTime('actual_arrival_at')->nullable();
            $table->dateTime('actual_departure_at')->nullable();
            $table->integer('arrival_delay_minutes')->nullable();
            $table->integer('departure_delay_minutes')->nullable();
            $table->string('status', 20)->default('ON_TIME');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['train_operation_id', 'train_schedule_id']);
            $table->index(['station_code', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('train_realizations');
    }
};
