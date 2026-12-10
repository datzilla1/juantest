<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tournaments')->orderBy('id')->eachById(function ($tournament) {
            if ($tournament->champion_id) return;

            $finalRound = DB::table('matches')
                ->where('tournament_id', $tournament->id)
                ->max('round');

            if (!$finalRound) return;

            $final = DB::table('matches')
                ->where('tournament_id', $tournament->id)
                ->where('round', $finalRound)
                ->where('status', 'finished')
                ->whereNotNull('winner_id')
                ->orderByDesc('id')
                ->first();

            if ($final) {
                DB::table('tournaments')
                    ->where('id', $tournament->id)
                    ->update(['champion_id' => $final->winner_id]);
            }
        });
    }

    public function down(): void
    {
        // Champion records are intentionally retained if this repair migration is rolled back.
    }
};
