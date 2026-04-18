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
        // Add subject_id to live_classes
        Schema::table('live_classes', function (Blueprint $table) {
            if (!Schema::hasColumn('live_classes', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->after('course_id')->constrained('subjects')->onDelete('cascade');
            }
        });

        // Add subject_id to schedules
        Schema::table('schedules', function (Blueprint $table) {
            if (!Schema::hasColumn('schedules', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->after('course_id')->constrained('subjects')->onDelete('cascade');
            }
        });

        // Add subject_id to enrollments
        Schema::table('enrollments', function (Blueprint $table) {
            if (!Schema::hasColumn('enrollments', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->after('course_id')->constrained('subjects')->onDelete('cascade');
            }
        });

        // Add lesson_id to course_materials
        Schema::table('course_materials', function (Blueprint $table) {
            if (!Schema::hasColumn('course_materials', 'lesson_id')) {
                $table->foreignId('lesson_id')->nullable()->after('course_id')->constrained('lessons')->onDelete('cascade');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('live_classes', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->dropColumn('subject_id');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->dropColumn('subject_id');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropForeign(['subject_id']);
            $table->dropColumn('subject_id');
        });

        Schema::table('course_materials', function (Blueprint $table) {
            $table->dropForeign(['lesson_id']);
            $table->dropColumn('lesson_id');
        });
    }
};
