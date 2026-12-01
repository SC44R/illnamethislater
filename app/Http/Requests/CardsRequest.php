<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** A list of user_card ids: the cards played before a roll, or the cards chosen for the hand. */
class CardsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'card_ids' => ['nullable', 'array', 'max:5'],
            'card_ids.*' => ['integer'],
        ];
    }
}
