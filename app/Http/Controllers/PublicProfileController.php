<?php

namespace App\Http\Controllers;

use App\Models\MatchModel;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class PublicProfileController extends Controller
{
    public function show(User $user): Response
    {
        $matches = MatchModel::query()->where(function ($query) use ($user) {
            $query->where('player_one_id', $user->id)->orWhere('player_two_id', $user->id);
        })->with('tournament:id,name,starts_at,status,champion_id')->get();

        abort_if($matches->isEmpty(), 404);

        $history = $matches->groupBy('tournament_id')->map(function ($tournamentMatches) use ($user) {
            $tournament = $tournamentMatches->first()->tournament;

            return [
                'id' => $tournament->id,
                'won' => (int) $tournament->champion_id === (int) $user->id,
                'tournament' => $tournament,
            ];
        })->sortByDesc(fn ($entry) => $entry['tournament']->starts_at)->values();

        return Inertia::render('Players/Show', [
            'player' => $user->only(['id', 'name', 'riot_id', 'region', 'avatar_url', 'opgg_url']),
            'history' => $history,
            'stats' => [
                'matches' => $matches->where('status', 'finished')->count(),
                'championships' => $history->where('won', true)->count(),
            ],
        ]);
    }
}
