<?php
namespace App\Http\Controllers;
use App\Events\MatchUpdated;
use App\Models\MatchModel;
use App\Services\BracketService;
use App\Services\MatchPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
class MatchController extends Controller {
    public function update(Request $request, MatchModel $match, BracketService $brackets, MatchPermissionService $permissions): RedirectResponse {
        $data = $request->validate(['status' => ['required', 'in:pending,inviting,in_progress,finished'], 'winner_id' => ['nullable', 'integer'], 'vod_url' => ['nullable', 'url', 'max:500']]);
        $isReset = $data['status'] === 'pending' && empty($data['winner_id']);
        abort_unless($isReset ? $permissions->canReset($request->user(), $match) : $permissions->canEdit($request->user(), $match), 403);
        $match = $brackets->updateResult($match, $data['winner_id'] ?? null, $data['status'], $data['vod_url'] ?? null);
        $match->tournament->matches()->with(['playerOne', 'playerTwo', 'winner', 'moderator'])->get()->each(fn ($changedMatch) => event(new MatchUpdated($changedMatch)));
        return back()->with('success', 'Partida actualizada.');
    }

    public function assignModerator(Request $request, MatchModel $match): RedirectResponse
    {
        abort_unless($request->user()->role === 'admin', 403);
        $data = $request->validate(['moderator_id' => ['nullable', 'integer', 'exists:users,id']]);
        if (!empty($data['moderator_id'])) {
            abort_unless(\App\Models\User::whereKey($data['moderator_id'])->whereIn('role', ['admin', 'mod'])->exists(), 422);
        }
        $match->update(['moderator_id' => $data['moderator_id'] ?? null]);
        event(new MatchUpdated($match->fresh()->load(['playerOne', 'playerTwo', 'winner', 'moderator'])));
        return back()->with('success', 'Moderador asignado a la partida.');
    }

    public function replacePlayer(Request $request, MatchModel $match, BracketService $brackets, MatchPermissionService $permissions): RedirectResponse
    {
        abort_unless($permissions->canReplace($request->user(), $match), 403);
        $data = $request->validate([
            'absent_user_id' => ['required', 'integer'],
            'substitute_user_id' => ['required', 'integer', 'different:absent_user_id'],
        ]);
        $changed = $brackets->replacePlayer($match, (int) $data['absent_user_id'], (int) $data['substitute_user_id']);
        // Replacing a player can also clear or repopulate downstream matches.
        // Broadcast the complete tournament state so every open bracket view
        // removes the absent player and receives the updated branch.
        $changed->tournament->matches()
            ->with(['playerOne', 'playerTwo', 'winner', 'moderator'])
            ->orderBy('round')
            ->orderBy('match_number')
            ->get()
            ->each(fn ($changedMatch) => event(new MatchUpdated($changedMatch)));
        return back()->with('success', 'Jugador reemplazado por el suplente seleccionado.');
    }
}
