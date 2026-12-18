<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_lessons', function (Blueprint $table) {
            $table->boolean('video_public')->default(true)->after('video_url');
            $table->json('video_allowed_roles')->nullable()->after('video_public');
            $table->json('video_allowed_genders')->nullable()->after('video_allowed_roles');
        });
    }

    public function down(): void
    {
        Schema::table('course_lessons', function (Blueprint $table) {
            $table->dropColumn(['video_public', 'video_allowed_roles', 'video_allowed_genders']);
        });
    }
};
