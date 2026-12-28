<?php

namespace App\Http\Controllers;

use App\Services\SkillTreeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The skill tree: level up a card with a skill point. */
class SkillTreeController extends Controller
{
    public function __construct(private SkillTreeService $tree)
    {
    }

    public function levelUp(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        return $this->guard(fn () => $this->tree->levelUp($request->user(), (int) $data['id']));
    }
}
