<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'content' => $this->content,
            'part' => [
                'id' => $this->part->id,
                'number' => $this->part->mondai_no,
                'instruction' => $this->part->instruction,
            ],
            'has_audio' => filled($this->audio_path),
            'passage' => $this->passage ? [
                'id' => $this->passage->id,
                'content' => $this->passage->content,
                'has_audio' => filled($this->passage->audio_path),
            ] : null,
            'options' => $this->options->map(fn ($option) => [
                'id' => $option->id,
                'label' => $option->label,
                'content' => $option->content,
            ])->values()->all(),
        ];
    }
}
