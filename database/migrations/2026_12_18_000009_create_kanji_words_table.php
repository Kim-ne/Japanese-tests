<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kanji_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kanji_id')->constrained()->cascadeOnDelete();
            $table->string('word');
            $table->string('reading');
            $table->text('meaning_vi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kanji_words');
    }
};
