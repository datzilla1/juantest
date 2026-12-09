<?php

namespace App\Events;

use App\Models\MatchModel;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public MatchModel $match)
    {
        $this->match->load(['playerOne', 'playerTwo', 'winner', 'moderator']);
    }

    public function broadcastOn(): array { return [new Channel('tournament.'.$this->match->tournament_id)]; }
    public function broadcastAs(): string { return 'match.updated'; }
    public function broadcastWith(): array { return ['match' => $this->match->toArray()]; }
}
