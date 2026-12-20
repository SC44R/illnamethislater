<?php

namespace App\Http\Controllers;

use App\Services\GearService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GearController extends Controller
{
    public function __construct(private GearService $gear)
    {
    }

    public function equip(Request $request): JsonResponse
    {
        $id = $request->validate(['id' => ['required', 'integer']])['id'];

        return $this->guard(function () use ($request, $id) {
            $this->gear->equip($request->user(), (int) $id);
            return ['ok' => true];
        });
    }

    public function unequip(Request $request): JsonResponse
    {
        $id = $request->validate(['id' => ['required', 'integer']])['id'];

        return $this->guard(function () use ($request, $id) {
            $this->gear->unequip($request->user(), (int) $id);
            return ['ok' => true];
        });
    }
}
