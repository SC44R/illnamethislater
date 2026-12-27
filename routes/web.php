<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuddyController;
use App\Http\Controllers\CharacterController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\DenController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\GearController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\SkillTreeController;
use App\Http\Controllers\WorkshopController;
use App\Http\Controllers\HandController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// The room (login happens on the laptop screen inside it)
Route::get('/', [RoomController::class, 'index']);
Route::get('/state', [RoomController::class, 'state']);
Route::get('/login', fn () => redirect('/'))->name('login');   // where the auth middleware sends guests

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/character', [CharacterController::class, 'store']);

    Route::post('/tasks', [TaskController::class, 'store']);
    Route::post('/planner/blocks', [PlannerController::class, 'setBlock']);
    Route::post('/planner/end-day', [PlannerController::class, 'endDay']);

    Route::post('/blocks/{index}/start', [SessionController::class, 'start'])->whereNumber('index');
    Route::post('/hand', [HandController::class, 'update']);
    Route::post('/deck/pairs', [DeckController::class, 'store']);
    Route::delete('/deck/pairs/{id}', [DeckController::class, 'destroy'])->whereNumber('id');
    Route::post('/explore', [ExploreController::class, 'store']);
    Route::post('/gear/equip', [GearController::class, 'equip']);
    Route::post('/gear/unequip', [GearController::class, 'unequip']);
    Route::post('/workshop/upgrade', [WorkshopController::class, 'upgrade']);
    Route::post('/workshop/fuse', [WorkshopController::class, 'fuse']);
    Route::post('/workshop/shards', [WorkshopController::class, 'shards']);
    Route::post('/buddy/request', [BuddyController::class, 'request'])->middleware('throttle:20,1');
    Route::post('/buddy/respond', [BuddyController::class, 'respond']);
    Route::post('/buddy/cheer', [BuddyController::class, 'cheer']);
    Route::post('/practice/start', [PracticeController::class, 'start']);
    Route::post('/practice/{id}/finish', [PracticeController::class, 'finish'])->whereNumber('id');
    Route::post('/den/place', [DenController::class, 'place']);
    Route::post('/den/remove', [DenController::class, 'remove']);
    Route::post('/skills/level', [SkillTreeController::class, 'levelUp']);
    Route::post('/shop/buy', [ShopController::class, 'buy']);
    Route::post('/sessions/{session}/tool', [SessionController::class, 'tool']);
    Route::post('/sessions/{session}/odds', [SessionController::class, 'odds']);
    Route::post('/sessions/{session}/roll', [SessionController::class, 'roll']);
    Route::post('/sessions/{session}/round', [SessionController::class, 'round']);
    Route::post('/sessions/{session}/dismiss', [SessionController::class, 'dismiss']);
    Route::post('/sessions/{session}/abandon', [SessionController::class, 'abandon']);
});

// Developer helpers (local only): set the level to try higher distraction tiers, or reset the day.
if (app()->isLocal()) {
    Route::middleware('auth')->group(function () {
        // Gives you every card (so you can try all of them without waiting for loot in Sprint 3).
        Route::get('/dev/cards', function () {
            foreach (\App\Models\Card::all() as $card) {
                \App\Models\UserCard::firstOrCreate(['user_id' => auth()->id(), 'card_id' => $card->id], ['level' => 1]);
            }
            return redirect('/');
        });
        // Gives you coins and one of every gear item (so you can try the shop, workshop and gear without waiting for loot).
        Route::get('/dev/coins/{n}', function (int $n) {
            auth()->user()->forceFill(['coins' => max(0, $n)])->save();
            return redirect('/');
        });
        Route::get('/dev/gear', function () {
            foreach (\App\Models\GearItem::all() as $gear) {
                \App\Models\UserGear::firstOrCreate(['user_id' => auth()->id(), 'gear_id' => $gear->id]);
            }
            return redirect('/');
        });
        // Makes a practice buddy (buddy@example.com) who is already your friend and has sent you a cheer.
        Route::get('/dev/buddy', function () {
            $bot = \App\Models\User::firstOrCreate(['email' => 'buddy@example.com'], ['name' => 'Sam', 'password' => \Illuminate\Support\Str::random(32)]);
            $bot->forceFill(['procrastinator_type_id' => $bot->procrastinator_type_id ?? 1])->save();
            $buddies = app(\App\Services\NudgeService::class);
            if (!in_array($bot->id, $buddies->friendIds(auth()->user()), true)) {
                $buddies->request($bot, auth()->user()->email);
                $buddies->request(auth()->user(), $bot->email);
            }
            try {
                $buddies->cheer($bot, auth()->id(), 'star');
            } catch (\App\Exceptions\GameRuleException) {
                // Sam already cheered today
            }
            return redirect('/');
        });
        // The next Fate Roll shows this number (for example /dev/d20/20 for Flow).
        Route::get('/dev/d20/{n}', function (int $n) {
            session(['dev_d20' => max(1, min(20, $n))]);
            return redirect('/');
        });
        // Sets how often a task reveals a second cause (/dev/complication/100 = always).
        Route::get('/dev/complication/{n}', function (int $n) {
            \Illuminate\Support\Facades\DB::table('balance_config')->updateOrInsert(['config_key' => 'complication.chance'], ['config_value' => (string) max(0, min(100, $n))]);
            return redirect('/');
        });
        Route::get('/dev/den', function () {
            foreach (\App\Models\DenItem::all() as $den) {
                \App\Models\UserDenItem::firstOrCreate(['user_id' => auth()->id(), 'den_item_id' => $den->id]);
            }
            return redirect('/');
        });
        Route::get('/dev/points/{n}', function (int $n) {
            auth()->user()->forceFill(['skill_points' => max(0, $n)])->save();
            return redirect('/');
        });
        Route::get('/dev/level/{n}', function (int $n) {
            auth()->user()->forceFill(['level' => max(1, min(10, $n))])->save();
            return redirect('/');
        });
    });
}
