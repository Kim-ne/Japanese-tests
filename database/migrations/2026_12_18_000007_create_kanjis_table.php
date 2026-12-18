<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kanjis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('character', 8);
            $table->string('han_viet')->nullable();
            $table->text('meaning_vi');
            $table->unsignedTinyInteger('stroke_count')->nullable();
            $table->unsignedSmallInteger('sort_order');
            $table->unique(['lesson_id', 'character']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kanjis');
    }
};
