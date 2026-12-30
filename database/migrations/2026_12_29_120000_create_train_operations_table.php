<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('train_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_id')->constrained('trains')->cascadeOnDelete();
            $table->date('operational_date');
            $table->string('status', 30)->default('SCHEDULED');
            $table->string('last_station_code', 10)->nullable();
            $table->string('last_station_name', 150)->nullable();
            $table->string('last_event_type', 20)->nullable();
            $table->integer('last_delay_minutes')->default(0);
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->unique(['train_id', 'operational_date']);
            $table->index(['operational_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('train_operations');
    }
};
