<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Tournament extends Model {
    use HasFactory;
    protected $fillable = ['created_by', 'champion_id', 'name', 'description', 'starts_at', 'player_limit', 'alternate_limit', 'status', 'region', 'enabled_regions'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'enabled_regions' => 'array']; }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function champion(): BelongsTo { return $this->belongsTo(User::class, 'champion_id'); }
    public function registrations(): HasMany { return $this->hasMany(Registration::class); }
    public function matches(): HasMany { return $this->hasMany(MatchModel::class); }
}
