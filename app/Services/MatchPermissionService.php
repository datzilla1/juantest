<?php

namespace App\Services;

use App\Models\MatchModel;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Support\Collection;

class MatchPermissionService
{
    public function canEdit(User $user, MatchModel $match): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($match->status === 'finished') {
            return false;
        }

        if ((int) $match->moderator_id === (int) $user->id) {
            return true;
        }

        $assignedWinners = $this->assignedWinners($user, $match->tournament_id);

        return $assignedWinners->contains($match->player_one_id)
            || $assignedWinners->contains($match->player_two_id);
    }

    public function canReplace(User $user, MatchModel $match): bool
    {
        return $user->role === 'admin'
            || ((int) $match->moderator_id === (int) $user->id);
    }

    public function canReset(User $user, MatchModel $match): bool
    {
        return $match->status === 'finished'
            && ($user->role === 'admin'
            || ((int) $match->moderator_id === (int) $user->id));
    }

    public function editableMatchIds(User $user, Tournament $tournament): array
    {
        if ($user->role === 'admin') {
            return $tournament->matches->pluck('id')->all();
        }

        $assignedWinners = $this->assignedWinners($user, $tournament->id);

        return $tournament->matches
            ->filter(function (MatchModel $match) use ($user, $assignedWinners) {
                if ($match->status === 'finished') {
                    return false;
                }

                return (int) $match->moderator_id === (int) $user->id
                    || $assignedWinners->contains($match->player_one_id)
                    || $assignedWinners->contains($match->player_two_id);
            })
            ->pluck('id')
            ->values()
            ->all();
    }

    private function assignedWinners(User $user, int $tournamentId): Collection
    {
        return MatchModel::query()
            ->where('tournament_id', $tournamentId)
            ->where('moderator_id', $user->id)
            ->whereNotNull('winner_id')
            ->pluck('winner_id');
    }
}
