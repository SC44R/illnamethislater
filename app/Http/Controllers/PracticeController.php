<?php

namespace App\Http\Controllers;

use App\Services\PracticeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Club practice: start a run, then report what happened. */
class PracticeController extends Controller
{
    public function __construct(private PracticeService $practice)
    {
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate(['minigame' => ['required', 'string']]);

        return $this->guard(fn () => $this->practice->start($request->user(), $data['minigame']));
    }

    public function finish(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'results' => ['present', 'array', 'max:200'],
            'results.*' => ['string', 'in:PERFECT,GOOD,MISS,STAGE,MATCH,MISMATCH'],
        ]);

        return $this->guard(fn () => $this->practice->finish($request->user(), $id, $data['results']));
    }
}
