<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 4 (F19): one row per club practice run. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('game_date');
            $t->string('minigame');
            $t->unsignedBigInteger('seed');
            $t->unsignedInteger('score')->default(0);
            $t->string('medal')->nullable();
            $t->unsignedTinyInteger('points_awarded')->default(0);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'game_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_runs');
    }
};
