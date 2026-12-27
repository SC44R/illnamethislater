<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sprint 4 (F20): the second cause (complication) of a session, if there is one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_sessions', function (Blueprint $t) {
            $t->unsignedBigInteger('complication_cause_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('task_sessions', fn (Blueprint $t) => $t->dropColumn('complication_cause_id'));
    }
};
