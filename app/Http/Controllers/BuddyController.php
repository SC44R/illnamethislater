<?php

namespace App\Http\Controllers;

use App\Services\NudgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The phone: friend requests and cheers. */
class BuddyController extends Controller
{
    public function __construct(private NudgeService $nudges)
    {
    }

    public function request(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);

        return $this->guard(fn () => ['status' => $this->nudges->request($request->user(), $data['email'])]);
    }

    public function respond(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'integer'], 'accept' => ['required', 'boolean']]);

        return $this->guard(function () use ($request, $data) {
            $this->nudges->respond($request->user(), (int) $data['id'], (bool) $data['accept']);
            return ['ok' => true];
        });
    }

    public function cheer(Request $request): JsonResponse
    {
        $data = $request->validate(['friend_id' => ['required', 'integer'], 'icon' => ['required', 'string'], 'task_id' => ['nullable', 'integer']]);

        return $this->guard(fn () => $this->nudges->cheer($request->user(), (int) $data['friend_id'], $data['icon'], (int) ($data['task_id'] ?? 0)));
    }
}
