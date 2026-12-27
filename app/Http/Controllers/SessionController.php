<?php

namespace App\Http\Controllers;

use App\Http\Requests\CardsRequest;
use App\Http\Requests\DismissRequest;
use App\Http\Requests\RoundRequest;
use App\Models\TaskSession;
use App\Services\CardService;
use App\Services\DiceService;
use App\Services\DismissService;
use App\Services\MinigameService;
use App\Services\OutcomeService;
use App\Services\ToolService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Thin controller: it checks the input and the owner, then asks a service to do the work. */
class SessionController extends Controller
{
    public function __construct(
        private MinigameService $minigames,
        private DiceService $dice,
        private OutcomeService $outcomes,
        private DismissService $dismissals,
        private CardService $cards,
        private ToolService $tools
    ) {
    }

    /** POST /blocks/{index}/start : create a session and show the odds. */
    public function start(Request $request, int $index): JsonResponse
    {
        return $this->guard(function () use ($request, $index) {
            $user = $request->user();
            $session = $this->minigames->startSession($user, $index);
            return [
                'session_id' => $session->id,
                'minigame' => $session->minigame,
                'cause_id' => $session->task->cause_id,
                'complication_cause_id' => $session->complication_cause_id,
                'preview' => $this->dice->preview($user, $session->task, []),
                'hand' => $this->cards->handView($user, $session->task, $session->complication_cause_id),
                'max_play' => (int) \App\Support\Balance::get('card.max_play', 3),
            ];
        });
    }

    /** POST /sessions/{session}/odds : the odds for the cards laid down so far (grades the player has not learned stay hidden). */
    public function odds(CardsRequest $request, TaskSession $session): JsonResponse
    {
        Gate::authorize('play', $session);

        return $this->guard(function () use ($request, $session) {
            if ($session->state !== 'prep') {
                throw new \App\Exceptions\GameRuleException('already_rolled');
            }
            return $this->dice->preview($request->user(), $session->task, $request->validated()['card_ids'] ?? [], $session->complication_cause_id);
        });
    }

    /** POST /sessions/{session}/roll : the server rolls the d20 (with the played cards) and applies the outcome. */
    public function roll(CardsRequest $request, TaskSession $session): JsonResponse
    {
        Gate::authorize('play', $session);

        return $this->guard(function () use ($request, $session) {
            if ($session->state !== 'prep' || $session->roll()->exists()) {
                throw new \App\Exceptions\GameRuleException('already_rolled');
            }
            $roll = $this->dice->roll($session, $request->validated()['card_ids'] ?? []);
            $outcome = $this->outcomes->apply($session, $roll);

            return [
                'roll' => ['d20' => $roll['d20'], 'modifiers' => $roll['modifiers'], 'total' => $roll['total'], 'band' => $roll['band'], 'notes' => $roll['notes']],
                'outcome' => $outcome,
            ];
        });
    }

    /** POST /sessions/{session}/round : one Beat Click result. */
    public function round(RoundRequest $request, TaskSession $session): JsonResponse
    {
        Gate::authorize('play', $session);

        return $this->guard(fn () => $this->minigames->applyRound($session, $request->validated()['result']));
    }

    /** POST /sessions/{session}/dismiss : the player reacted to a distraction pop-up. */
    public function dismiss(DismissRequest $request, TaskSession $session): JsonResponse
    {
        Gate::authorize('play', $session);
        $d = $request->validated();

        return $this->guard(fn () => $this->dismissals->resolve($session, (int) $d['event_id'], (bool) $d['success'], (int) $d['elapsed_ms']));
    }

    /** POST /sessions/{session}/tool : use a gear tool (the Eraser). */
    public function tool(Request $request, TaskSession $session): JsonResponse
    {
        Gate::authorize('play', $session);
        $tool = $request->validate(['tool' => ['required', 'in:eraser']])['tool'];

        return $this->guard(fn () => $this->tools->use($session, $tool));
    }

    /** POST /sessions/{session}/abandon : quit a session. */
    public function abandon(TaskSession $session): JsonResponse
    {
        Gate::authorize('play', $session);

        return $this->guard(function () use ($session) {
            $this->minigames->abandon($session);
            return ['ok' => true];
        });
    }
}
