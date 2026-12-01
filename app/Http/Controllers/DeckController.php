<?php

namespace App\Http\Controllers;

use App\Exceptions\GameRuleException;
use App\Http\Requests\PairRequest;
use App\Models\MemoryPair;
use App\Support\Balance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The player's own Memory Match pairs (for example words from the subject they are studying). */
class DeckController extends Controller
{
    public function store(PairRequest $request): JsonResponse
    {
        return $this->guard(function () use ($request) {
            $user = $request->user();
            if (MemoryPair::where('owner_id', $user->id)->count() >= (int) Balance::get('memory.max_custom_pairs', 40)) {
                throw new GameRuleException('deck_full');
            }
            $pair = MemoryPair::create(['theme' => 'custom', 'owner_id' => $user->id] + $request->validated());
            return ['ok' => true, 'id' => $pair->id];
        });
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        MemoryPair::where('owner_id', $request->user()->id)->where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }
}
