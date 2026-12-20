<?php

namespace App\Services;

use App\Exceptions\GameRuleException;
use App\Models\TaskSession;

/** Gear tools used during a task. Built so far: the Eraser (undo your last Focus loss, once per task). The Planner is passive and only shows the next distraction. */
class ToolService
{
    public function __construct(private MinigameService $minigames)
    {
    }

    public function use(TaskSession $session, string $tool): array
    {
        if ($session->state !== 'playing') {
            throw new GameRuleException('session_not_playing');
        }
        $charges = $session->tool_charges ?? [];
        if ($tool !== 'eraser' || ($charges['eraser'] ?? 0) < 1) {
            throw new GameRuleException('no_tool_charges');
        }
        $event = $session->events()->where('result', 'failed')->where('focus_lost', '>', 0)->orderByDesc('id')->first();
        if (!$event) {
            throw new GameRuleException('nothing_to_undo');
        }

        $restored = (int) $event->focus_lost;
        $session->update([
            'focus_current' => min($session->focus_max, $session->focus_current + $restored),
            'tool_charges' => ['eraser' => $charges['eraser'] - 1] + $charges,
        ]);
        $event->update(['focus_lost' => 0]);

        return ['restored' => $restored, 'charges' => $session->refresh()->tool_charges, 'session' => $this->minigames->summary($session)];
    }
}
