<?php

namespace App\Http\Controllers;

use App\Services\LootService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Exploring: spend a free-time block in an area to find cards, gear and den items. */
class ExploreController extends Controller
{
    public function __construct(private LootService $loot)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['area' => ['required', 'in:library,cafe,park']]);

        return $this->guard(fn () => $this->loot->explore($request->user(), $data['area']));
    }
}
