<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAttemptRequest extends FormRequest
{
    public function rules(): array
    {
        return ['filter' => ['sometimes', 'required', 'string', Rule::in(['wrong', 'all'])]];
    }

    protected function getRedirectUrl(): string
    {
        return route('attempts.review', $this->route('attempt'));
    }
}
