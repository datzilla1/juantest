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

        $playedMatches = $matches->where('status', 'finished')->filter(fn ($match) => $match->player_one_id && $match->player_two_id);
        $matchWins = $playedMatches->where('winner_id', $user->id)->count();
        $completedTournaments = $history->filter(fn ($entry) => $entry['tournament']->status === 'finished' || $entry['tournament']->champion_id);
        $tournamentWins = $history->where('won', true)->count();

        return Inertia::render('Players/Show', [
            'player' => $user->only(['id', 'name', 'riot_id', 'region', 'avatar_url', 'opgg_url']),
            'history' => $history,
            'stats' => [
                'matches' => $playedMatches->count(),
                'championships' => $tournamentWins,
                'match_wins' => $matchWins,
                'match_losses' => $playedMatches->count() - $matchWins,
                'match_winrate' => $playedMatches->count() ? round(($matchWins / $playedMatches->count()) * 100, 1) : 0,
                'tournament_wins' => $tournamentWins,
                'tournament_losses' => $completedTournaments->count() - $tournamentWins,
                'tournament_winrate' => $completedTournaments->count() ? round(($tournamentWins / $completedTournaments->count()) * 100, 1) : 0,
            ],
        ]);
    }
}
