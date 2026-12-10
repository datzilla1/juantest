<?php

namespace App\Services;

use App\Models\MatchModel;
use App\Models\Tournament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BracketService
{
    public function generate(Tournament $tournament): void
    {
        DB::transaction(function () use ($tournament) {
            $tournament->update(['champion_id' => null]);
            $tournament->matches()->delete();
            // The bracket is created from the configured capacity, not from the
            // current registrations. Empty positions remain available as TBD
            // and are filled as players register before the tournament starts.
            $bracketSize = $this->nextPowerOfTwo(max(2, (int) $tournament->player_limit));
            $roundCount = (int) log($bracketSize, 2);
            $roundMatches = [];

            for ($round = 1; $round <= $roundCount; $round++) {
                $matchCount = intdiv($bracketSize, 2 ** $round);
                for ($matchNumber = 1; $matchNumber <= $matchCount; $matchNumber++) {
                    $sourceOne = $round > 1 ? $roundMatches[$round - 2][($matchNumber - 1) * 2] : null;
                    $sourceTwo = $round > 1 ? $roundMatches[$round - 2][(($matchNumber - 1) * 2) + 1] : null;
                    $playerOne = null;
                    $playerTwo = null;
                    $match = MatchModel::create([
                        'tournament_id' => $tournament->id,
                        'round' => $round,
                        'match_number' => $matchNumber,
                        'source_match_one_id' => $sourceOne?->id,
                        'source_match_two_id' => $sourceTwo?->id,
                        'player_one_id' => $playerOne,
                        'player_two_id' => $playerTwo,
                        'status' => 'pending',
                    ]);
                    $roundMatches[$round - 1][] = $match;
                }
            }

            $this->fillRegisteredPlayers($tournament);

            if ($tournament->status === 'in_progress') {
                foreach ($roundMatches as $matches) foreach ($matches as $match) $this->resolveAutomaticAdvance($match->fresh());
            }
        });
    }

    public function fillRegisteredSlots(Tournament $tournament): void
    {
        DB::transaction(fn () => $this->fillRegisteredPlayers($tournament->fresh()));
    }

    private function fillRegisteredPlayers(Tournament $tournament): void
    {
        $firstRound = $tournament->matches()->where('round', 1)->get();
        if ($firstRound->isEmpty()) return;

        $assignedPlayerIds = $firstRound->flatMap(fn ($match) => [$match->player_one_id, $match->player_two_id])->filter()->unique()->values();
        $registrations = $tournament->registrations()
            ->whereIn('status', ['confirmed', 'active'])
            ->whereNotIn('user_id', $assignedPlayerIds)
            ->orderBy('seed')
            ->orderBy('id')
            ->get();

        foreach ($registrations as $registration) {
            $available = $tournament->matches()
                ->where('round', 1)
                ->where('status', 'pending')
                ->where(fn ($query) => $query->whereNull('player_one_id')->orWhereNull('player_two_id'))
                ->get();
            if ($available->isEmpty()) break;

            // Fill every match once before assigning a second player to one.
            $emptyMatches = $available->filter(fn ($match) => !$match->player_one_id && !$match->player_two_id);
            $match = ($emptyMatches->isNotEmpty() ? $emptyMatches : $available)->random();
            $slot = $match->player_one_id ? 'player_two_id' : 'player_one_id';
            $match->update([$slot => $registration->user_id]);
        }
    }

    public function resolveByes(Tournament $tournament): void
    {
        if ($tournament->status !== 'in_progress') return;
        DB::transaction(function () use ($tournament) {
            $tournament->matches()->where('round', 1)->get()->each(fn ($match) => $this->resolveAutomaticAdvance($match->fresh()));
        });
    }

    public function replacePlayer(MatchModel $match, int $absentUserId, int $substituteUserId): MatchModel
    {
        return DB::transaction(function () use ($match, $absentUserId, $substituteUserId) {
            $match = $match->fresh();
            if ($match->tournament->status !== 'in_progress') {
                throw ValidationException::withMessages(['absent_user_id' => 'Los reemplazos se habilitan al comenzar el torneo.']);
            }
            if ($match->status === 'finished') {
                throw ValidationException::withMessages(['absent_user_id' => 'No se puede reemplazar un jugador después de finalizar la partida.']);
            }
            if (!in_array($absentUserId, [(int) $match->player_one_id, (int) $match->player_two_id], true)) {
                throw ValidationException::withMessages(['absent_user_id' => 'El jugador seleccionado no pertenece a esta partida.']);
            }
            $substitute = $match->tournament->registrations()->where('user_id', $substituteUserId)->where('status', 'substitute')->whereNotNull('checked_in_at')->first();
            if (!$substitute) {
                throw ValidationException::withMessages(['substitute_user_id' => 'El suplente debe estar inscrito, con check-in y disponible.']);
            }
            $absent = $match->tournament->registrations()->where('user_id', $absentUserId)->first();
            $this->clearDownstream($match);
            $slot = (int) $match->player_one_id === $absentUserId ? 'player_one_id' : 'player_two_id';
            $match->update([$slot => $substituteUserId, 'winner_id' => null, 'status' => 'pending']);
            $absent?->update(['status' => 'withdrawn']);
            $substitute->update(['status' => 'confirmed', 'seed' => $absent?->seed]);
            if ($match->tournament->status === 'in_progress') $this->resolveAutomaticAdvance($match->fresh());
            return $match->fresh();
        });
    }

    public function updateResult(MatchModel $match, ?int $winnerId, string $status, ?string $vodUrl = null): MatchModel
    {
        return DB::transaction(function () use ($match, $winnerId, $status, $vodUrl) {
            $match = $match->fresh();
            if ($status === 'finished' && !$winnerId) throw ValidationException::withMessages(['winner_id' => 'Una partida finalizada debe tener un ganador.']);
            if ($winnerId && !in_array($winnerId, [$match->player_one_id, $match->player_two_id], true)) throw ValidationException::withMessages(['winner_id' => 'El ganador debe ser uno de los jugadores de la partida.']);
            $this->clearDownstream($match);
            $match->update(['winner_id' => $winnerId, 'status' => $status, 'vod_url' => $vodUrl]);
            if ($status === 'finished' && $winnerId) {
                $freshMatch = $match->fresh();
                $this->advanceWinner($freshMatch);
                $this->recordChampionIfFinal($freshMatch);
            } elseif ($status !== 'finished' && $match->round === $this->finalRound($match->tournament_id)) {
                $match->tournament()->update(['champion_id' => null]);
            }
            return $match->fresh();
        });
    }

    private function resolveAutomaticAdvance(MatchModel $match): void
    {
        if ($match->round === 1) {
            if ($match->player_one_id && !$match->player_two_id) $match->update(['winner_id' => $match->player_one_id, 'status' => 'finished']);
            if (!$match->player_one_id && $match->player_two_id) $match->update(['winner_id' => $match->player_two_id, 'status' => 'finished']);
        }
        if ($match->fresh()->winner_id) {
            $freshMatch = $match->fresh();
            $this->advanceWinner($freshMatch);
            $this->recordChampionIfFinal($freshMatch);
        }
    }

    private function advanceWinner(MatchModel $match): void
    {
        $next = MatchModel::query()->where(function ($query) use ($match) {
            $query->where('source_match_one_id', $match->id)->orWhere('source_match_two_id', $match->id);
        })->first();
        if (!$next) return;
        $field = (int) $next->source_match_one_id === (int) $match->id ? 'player_one_id' : 'player_two_id';
        $next->update([$field => $match->winner_id]);
        $this->resolveAutomaticAdvance($next->fresh());
    }

    private function clearDownstream(MatchModel $match): void
    {
        $next = MatchModel::query()->where(function ($query) use ($match) {
            $query->where('source_match_one_id', $match->id)->orWhere('source_match_two_id', $match->id);
        })->first();
        if (!$next) return;
        $this->clearDownstream($next);
        $field = (int) $next->source_match_one_id === (int) $match->id ? 'player_one_id' : 'player_two_id';
        $next->update([$field => null, 'winner_id' => null, 'status' => 'pending']);
    }

    private function nextPowerOfTwo(int $value): int
    {
        $size = 1;
        while ($size < $value) $size *= 2;
        return $size;
    }

    private function finalRound(int $tournamentId): int
    {
        return (int) MatchModel::query()->where('tournament_id', $tournamentId)->max('round');
    }

    private function recordChampionIfFinal(MatchModel $match): void
    {
        if ($match->winner_id && $match->round === $this->finalRound($match->tournament_id)) {
            $match->tournament()->update(['champion_id' => $match->winner_id]);
        }
    }

}
