<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trains', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gapeka_version_id')->constrained('gapeka_versions')->cascadeOnDelete();
            $table->string('train_number', 30);
            $table->string('train_name', 150);
            $table->string('category', 30)->default('INTERCITY');
            $table->string('service_class', 100)->nullable();
            $table->string('origin_code', 10)->nullable();
            $table->string('destination_code', 10)->nullable();
            $table->string('relation', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['gapeka_version_id', 'train_number']);
            $table->index(['gapeka_version_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trains');
    }
};
