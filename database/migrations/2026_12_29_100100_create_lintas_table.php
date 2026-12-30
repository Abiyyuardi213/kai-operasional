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
        Schema::create('lintas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daop_id')->constrained('daops')->cascadeOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('track_type', 20)->default('double');
            $table->decimal('length_km', 8, 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lintas');
    }
};
