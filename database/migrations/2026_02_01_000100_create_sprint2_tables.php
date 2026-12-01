<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 2 tables: method cards with hidden effectiveness, what the player has learned,
 * memory pairs, level unlocks. Also a few new columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedInteger('roll_count')->default(0);          // how many Fate Rolls the player has made (for card cooldowns)
        });

        Schema::table('task_sessions', function (Blueprint $t) {
            $t->json('reward_info')->nullable();                    // XP, level and unlock details for the results screen
        });

        Schema::table('fate_rolls', function (Blueprint $t) {
            $t->json('cards')->nullable();                          // the cards played in this roll and what they revealed
        });

        Schema::create('grade_modifiers', function (Blueprint $t) {
            $t->id();
            $t->string('grade')->unique();                           // Extremely Effective ... No effect
            $t->integer('modifier');
            $t->timestamps();
        });

        Schema::create('cards', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('technique');
            $t->string('rarity');                                    // common, uncommon, rare
            $t->string('branch');                                    // Starting, Sustaining, Recovering, Starter
            $t->boolean('starter')->default(false);
            $t->string('flavor');
            $t->string('hint_strong');
            $t->string('hint_weak');
            $t->string('icon');
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('card_effectiveness', function (Blueprint $t) {
            $t->id();
            $t->foreignId('card_id')->constrained()->cascadeOnDelete();
            $t->foreignId('cause_id')->constrained()->cascadeOnDelete();
            $t->string('grade');                                     // HIDDEN: never sent to the browser before the player learns it
            $t->timestamps();
            $t->unique(['card_id', 'cause_id']);
        });

        Schema::create('user_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('card_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('level')->default(1);
            $t->unsignedSmallInteger('shards')->default(0);
            $t->boolean('in_hand')->default(false);
            $t->unsignedTinyInteger('slot_index')->nullable();
            $t->unsignedInteger('cooldown_until')->default(0);       // the card is unavailable while the next roll number <= this
            $t->timestamps();
            $t->unique(['user_id', 'card_id']);
        });

        Schema::create('card_knowledge', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('card_id')->constrained()->cascadeOnDelete();
            $t->foreignId('cause_id')->constrained()->cascadeOnDelete();
            $t->string('grade');
            $t->timestamps();
            $t->unique(['user_id', 'card_id', 'cause_id']);
        });

        Schema::create('memory_pairs', function (Blueprint $t) {
            $t->id();
            $t->string('theme')->default('general');
            $t->string('text_a', 40);
            $t->string('text_b', 40);
            $t->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete();   // null = built in
            $t->timestamps();
        });

        Schema::create('unlocks', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('level');
            $t->string('unlock_type');                               // hand_slots, gear_slot, den_slot, area
            $t->string('value');
            $t->timestamps();
            $t->unique(['level', 'unlock_type', 'value']);
        });
    }

    public function down(): void
    {
        foreach (['unlocks', 'memory_pairs', 'card_knowledge', 'user_cards', 'card_effectiveness', 'cards', 'grade_modifiers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('fate_rolls', fn (Blueprint $t) => $t->dropColumn('cards'));
        Schema::table('task_sessions', fn (Blueprint $t) => $t->dropColumn('reward_info'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('roll_count'));
    }
};
