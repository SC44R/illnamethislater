<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 3 tables: Bestiary, gear, den items (found as loot), free-time actions, the shop. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_sessions', function (Blueprint $t) {
            $t->json('tool_charges')->nullable();                    // tools you can still use in this session, for example {"eraser": 1}
            $t->boolean('forgiven')->default(false);                 // the Library set forgives the first failed dismissal of each task
        });

        Schema::create('bestiary_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('distraction_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('encounters')->default(0);
            $t->boolean('beaten')->default(false);
            $t->timestamp('first_beaten_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'distraction_id']);
        });

        Schema::create('gear_sets', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->json('bonus2');                                      // for example {"calm": 2}
            $t->json('bonus4');                                      // for example {"forgive": 1} or {"luck": 1}
            $t->timestamps();
        });

        Schema::create('gear_items', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('slot');                                      // desk, headphones, bag, watch
            $t->string('rarity');
            $t->foreignId('set_id')->nullable()->constrained('gear_sets')->nullOnDelete();
            $t->unsignedTinyInteger('willpower')->default(0);
            $t->unsignedTinyInteger('focus')->default(0);
            $t->unsignedTinyInteger('calm')->default(0);
            $t->unsignedTinyInteger('drive')->default(0);
            $t->unsignedTinyInteger('luck')->default(0);             // added to the Fate Roll
            $t->unsignedSmallInteger('window_ms')->default(0);       // longer time to dismiss a distraction
            $t->string('effect_code')->nullable();                   // tool_eraser, tool_planner, space_damage_1 ...
            $t->string('description');
            $t->string('icon');
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('user_gear', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('gear_id')->constrained('gear_items')->cascadeOnDelete();
            $t->unsignedSmallInteger('copies')->default(1);
            $t->unsignedTinyInteger('upgrade_level')->default(0);
            $t->boolean('equipped')->default(false);
            $t->timestamps();
            $t->unique(['user_id', 'gear_id']);
        });

        Schema::create('den_items', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('rarity');
            $t->string('description');                               // what it will do once placed in the den (Sprint 4)
            $t->string('icon');
            $t->timestamps();
        });

        Schema::create('user_den_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('den_item_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('copies')->default(1);
            $t->unsignedTinyInteger('slot_index')->nullable();       // placement arrives in Sprint 4
            $t->timestamps();
            $t->unique(['user_id', 'den_item_id']);
        });

        Schema::create('free_time_actions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('time_block_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type');                                      // explore
            $t->string('area')->nullable();
            $t->unsignedBigInteger('seed');
            $t->json('result');
            $t->timestamps();
        });

        Schema::create('shop_stock', function (Blueprint $t) {
            $t->id();
            $t->date('game_date');
            $t->string('item_type');                                 // card, gear, den
            $t->unsignedBigInteger('item_id');
            $t->unsignedInteger('price');
            $t->timestamps();
            $t->unique(['game_date', 'item_type', 'item_id']);
        });

        Schema::create('shop_purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('shop_stock_id')->constrained('shop_stock')->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'shop_stock_id']);
        });
    }

    public function down(): void
    {
        foreach (['shop_purchases', 'shop_stock', 'free_time_actions', 'user_den_items', 'den_items', 'user_gear', 'gear_items', 'gear_sets', 'bestiary_entries'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('task_sessions', fn (Blueprint $t) => $t->dropColumn(['tool_charges', 'forgiven']));
    }
};
