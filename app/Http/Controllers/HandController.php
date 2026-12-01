<?php

namespace App\Http\Controllers;

use App\Http\Requests\CardsRequest;
use App\Services\CardService;
use Illuminate\Http\JsonResponse;

/** Choosing which owned cards go into the hand. */
class HandController extends Controller
{
    public function __construct(private CardService $cards)
    {
    }

    public function update(CardsRequest $request): JsonResponse
    {
        return $this->guard(function () use ($request) {
            $this->cards->setHand($request->user(), $request->validated()['card_ids'] ?? []);
            return ['ok' => true];
        });
    }
}
