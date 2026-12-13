<?php

namespace App\Http\Controllers;

use App\Services\ShopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function __construct(private ShopService $shop)
    {
    }

    public function buy(Request $request): JsonResponse
    {
        $id = $request->validate(['id' => ['required', 'integer']])['id'];

        return $this->guard(fn () => $this->shop->buy($request->user(), (int) $id));
    }
}
