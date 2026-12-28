<?php

namespace App\Http\Controllers;

use App\Services\DenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Placing and removing den items. */
class DenController extends Controller
{
    public function __construct(private DenService $den)
    {
    }

    public function place(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer'], 'slot' => ['required', 'integer', 'min:0']]);

        return $this->guard(function () use ($request, $data) {
            $this->den->place($request->user(), (int) $data['id'], (int) $data['slot']);
            return ['ok' => true];
        });
    }

    public function remove(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        return $this->guard(function () use ($request, $data) {
            $this->den->remove($request->user(), (int) $data['id']);
            return ['ok' => true];
        });
    }
}
