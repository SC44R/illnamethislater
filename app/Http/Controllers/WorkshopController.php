<?php

namespace App\Http\Controllers;

use App\Services\CraftingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The workshop: upgrade gear from duplicates, fuse spare gear into a higher rarity, turn card shards into a skill point. */
class WorkshopController extends Controller
{
    public function __construct(private CraftingService $crafting)
    {
    }

    public function upgrade(Request $request): JsonResponse
    {
        $id = $request->validate(['id' => ['required', 'integer']])['id'];

        return $this->guard(fn () => $this->crafting->upgrade($request->user(), (int) $id));
    }

    public function fuse(Request $request): JsonResponse
    {
        $rarity = $request->validate(['rarity' => ['required', 'in:common,uncommon']])['rarity'];

        return $this->guard(fn () => $this->crafting->fuse($request->user(), $rarity));
    }

    public function shards(Request $request): JsonResponse
    {
        $card = $request->validate(['card_id' => ['required', 'integer']])['card_id'];

        return $this->guard(fn () => $this->crafting->shards($request->user(), (int) $card));
    }
}
