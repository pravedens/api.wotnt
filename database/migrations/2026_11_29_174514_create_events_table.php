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
        Schema::create('events', function (Blueprint $table) {
             $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->text('content')->nullable();
            $table->dateTime('start_time')->index();
            $table->dateTime('end_time')->nullable();
            $table->string('location')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('color', 7)->nullable();

            // Приватность (как в проповедях)
            $table->boolean('is_public')->default(true);
            $table->json('allowed_roles')->nullable();
            $table->json('allowed_genders')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
