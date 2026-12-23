<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->updateDuration(60, 55);
    }

    public function down(): void
    {
        $this->updateDuration(55, 60);
    }

    private function updateDuration(int $previous, int $minutes): void
    {
        $templates = DB::table('exam_templates')
            ->join('levels', 'levels.id', '=', 'exam_templates.level_id')
            ->where('levels.code', 'N1')
            ->where('exam_templates.name', 'JLPT N1')
            ->select('exam_templates.id');

        DB::table('exam_sections')
            ->whereIn('template_id', $templates)
            ->where('name', 'Nghe hiểu')
            ->where('has_audio', true)
            ->where('duration_min', $previous)
            ->update(['duration_min' => $minutes]);
    }
};
