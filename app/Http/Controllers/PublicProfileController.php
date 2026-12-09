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
        });

        return Inertia::render('Players/Show', [
            'player' => $user->only(['id', 'name', 'riot_id', 'region', 'avatar_url', 'opgg_url']),
            'history' => $user->registrations()->with('tournament:id,name,starts_at,status')->latest()->get()->map(fn ($registration) => [
                'id' => $registration->id,
                'status' => $registration->status,
                'tournament' => $registration->tournament,
            ]),
            'stats' => [
                'matches' => (clone $matches)->where('status', 'finished')->count(),
                'wins' => (clone $matches)->where('status', 'finished')->where('winner_id', $user->id)->count(),
            ],
        ]);
    }
}
