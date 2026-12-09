<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class MatchModel extends Model {
    protected $table = 'matches';
    protected $fillable = ['tournament_id', 'round', 'match_number', 'source_match_one_id', 'source_match_two_id', 'player_one_id', 'player_two_id', 'winner_id', 'moderator_id', 'status', 'vod_url'];
    protected $casts = [
        'tournament_id' => 'integer',
        'round' => 'integer',
        'match_number' => 'integer',
        'source_match_one_id' => 'integer',
        'source_match_two_id' => 'integer',
        'player_one_id' => 'integer',
        'player_two_id' => 'integer',
        'winner_id' => 'integer',
        'moderator_id' => 'integer',
    ];
    public function tournament(): BelongsTo { return $this->belongsTo(Tournament::class); }
    public function playerOne(): BelongsTo { return $this->belongsTo(User::class, 'player_one_id'); }
    public function playerTwo(): BelongsTo { return $this->belongsTo(User::class, 'player_two_id'); }
    public function winner(): BelongsTo { return $this->belongsTo(User::class, 'winner_id'); }
    public function moderator(): BelongsTo { return $this->belongsTo(User::class, 'moderator_id'); }
    public function sourceMatchOne(): BelongsTo { return $this->belongsTo(self::class, 'source_match_one_id'); }
    public function sourceMatchTwo(): BelongsTo { return $this->belongsTo(self::class, 'source_match_two_id'); }
}
