<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Registration extends Model {
    protected $fillable = ['tournament_id', 'user_id', 'status', 'seed', 'checked_in_at'];
    protected function casts(): array { return ['checked_in_at' => 'datetime']; }
    public function tournament(): BelongsTo { return $this->belongsTo(Tournament::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
