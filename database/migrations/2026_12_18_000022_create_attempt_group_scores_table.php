<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attempt_group_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('exam_attempts')->cascadeOnDelete();
            $table->foreignId('score_group_id')->constrained('template_score_groups')->cascadeOnDelete();
            $table->unsignedInteger('earned_points');
            $table->unsignedInteger('total_points');
            $table->unsignedSmallInteger('scaled_score');
            $table->boolean('passed_group');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_group_scores');
    }
};
