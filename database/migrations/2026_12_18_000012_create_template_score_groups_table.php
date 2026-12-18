<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_score_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('exam_templates')->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->unsignedSmallInteger('max_score');
            $table->unsignedSmallInteger('min_score');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_score_groups');
    }
};
