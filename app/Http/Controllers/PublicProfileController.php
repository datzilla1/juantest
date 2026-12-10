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
        })->with('tournament:id,name,starts_at,status')->get();

        abort_if($matches->isEmpty(), 404);

        $finalRoundByTournament = $matches->groupBy('tournament_id')
            ->map(fn ($tournamentMatches) => $tournamentMatches->max('round'));
        $wonTournamentIds = $matches
            ->filter(fn ($match) => $match->winner_id === $user->id && $match->round === $finalRoundByTournament[$match->tournament_id])
            ->pluck('tournament_id')
            ->unique();

        $history = $matches->groupBy('tournament_id')->map(function ($tournamentMatches) use ($wonTournamentIds) {
            $tournament = $tournamentMatches->first()->tournament;

            return [
                'id' => $tournament->id,
                'won' => $wonTournamentIds->contains($tournament->id),
                'tournament' => $tournament,
            ];
        })->sortByDesc(fn ($entry) => $entry['tournament']->starts_at)->values();

        return Inertia::render('Players/Show', [
            'player' => $user->only(['id', 'name', 'riot_id', 'region', 'avatar_url', 'opgg_url']),
            'history' => $history,
            'stats' => [
                'matches' => $matches->where('status', 'finished')->count(),
                'wins' => $matches->where('status', 'finished')->where('winner_id', $user->id)->count(),
            ],
        ]);
    }
}
