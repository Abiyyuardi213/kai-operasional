<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('train_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('train_operation_id')->nullable()->constrained('train_operations')->nullOnDelete();
            $table->foreignId('train_id')->constrained('trains')->cascadeOnDelete();
            $table->date('incident_date');
            $table->string('station_code', 10)->nullable();
            $table->string('category', 30);
            $table->unsignedInteger('delay_minutes')->default(0);
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('OPEN');
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['incident_date', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('train_incidents');
    }
};
