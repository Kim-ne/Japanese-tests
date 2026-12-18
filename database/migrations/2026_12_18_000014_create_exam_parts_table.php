<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained('exam_sections')->cascadeOnDelete();
            $table->foreignId('score_group_id')->constrained('template_score_groups')->cascadeOnDelete();
            $table->unsignedSmallInteger('mondai_no');
            $table->string('type');
            $table->text('instruction');
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_parts');
    }
};
