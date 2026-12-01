<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'text_a' => ['required', 'string', 'max:40'],
            'text_b' => ['required', 'string', 'max:40', 'different:text_a'],
        ];
    }
}
