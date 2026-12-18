<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kanji_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kanji_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['on', 'kun']);
            $table->string('reading');
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kanji_readings');
    }
};
