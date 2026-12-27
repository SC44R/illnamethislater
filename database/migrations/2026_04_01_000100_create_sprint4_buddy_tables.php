<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 4 (F18): friendships, cheers, the Encouraged buff and IOUs. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('friendships', function (Blueprint $t) {
            $t->id();
            // one row per pair: user_low_id is always the smaller id
            $t->foreignId('user_low_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('user_high_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $t->string('status')->default('pending');   // pending, accepted
            $t->timestamps();
            $t->unique(['user_low_id', 'user_high_id']);
        });

        Schema::create('nudges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedBigInteger('task_id')->default(0);   // 0 = a cheer that is not about one task
            $t->date('game_date');                           // the receiver's game day
            $t->string('icon');
            $t->timestamps();
            $t->unique(['from_user_id', 'to_user_id', 'task_id', 'game_date']);   // one cheer per task per day
        });

        Schema::create('buffs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('nudge_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('task_id')->default(0);
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('ious', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();            // who owes
            $t->foreignId('friend_id')->constrained('users')->cascadeOnDelete();   // who helped
            $t->timestamp('cleared_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ious', 'buffs', 'nudges', 'friendships'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
