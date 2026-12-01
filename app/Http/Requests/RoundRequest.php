<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RoundRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Beat Click: PERFECT, GOOD, MISS. Focus Tuner: STAGE. Memory Match: MATCH, MISMATCH. (The service checks which one fits the minigame.) */
    public function rules(): array
    {
        return ['result' => ['required', 'in:PERFECT,GOOD,MISS,STAGE,MATCH,MISMATCH']];
    }
}
