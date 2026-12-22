<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->index(['user_id', 'started_at', 'id'], 'exam_attempts_user_history_index');
        });

        Schema::table('attempt_sections', function (Blueprint $table) {
            $table->index(['submitted_at', 'expires_at'], 'attempt_sections_open_expiration_index');
        });
    }

    public function down(): void
    {
        Schema::table('attempt_sections', function (Blueprint $table) {
            $table->dropIndex('attempt_sections_open_expiration_index');
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex('exam_attempts_user_history_index');
        });
    }
};
