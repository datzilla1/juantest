<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::factory()->create(['name' => 'Maya Rivera', 'username' => 'admin', 'email' => 'admin@torneos.test', 'password' => 'Admin123!', 'role' => 'admin', 'riot_id' => 'Maya#LAN', 'region' => 'LAN']);
        $players = collect([
            ['name' => 'Datzilla', 'riot_id' => 'Datzilla#LAN'], ['name' => 'Dotzilla', 'riot_id' => 'Dotzilla#LAN'],
            ['name' => 'Nox Arcana', 'riot_id' => 'Nox#LAN'], ['name' => 'Kiru', 'riot_id' => 'Kiru#LAN'],
            ['name' => 'Astra', 'riot_id' => 'Astra#LAN'], ['name' => 'Bruma', 'riot_id' => 'Bruma#LAN'],
        ])->map(fn ($player) => User::factory()->create($player + ['region' => 'LAN']));
        $tournament = \App\Models\Tournament::create([
            'created_by' => $admin->id, 'name' => 'Copa Aurora · 1v1',
            'description' => 'Duelo individual al mejor de una. Todos los cruces comparten el horario global.',
            'starts_at' => now()->addDays(5)->setTime(19, 0), 'player_limit' => 8, 'alternate_limit' => 4,
            'status' => 'open', 'region' => 'LAN',
        ]);
        $players->each(fn ($player, $index) => \App\Models\Registration::create(['tournament_id' => $tournament->id, 'user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1, 'checked_in_at' => $index < 4 ? now() : null]));
        app(\App\Services\BracketService::class)->generate($tournament);
        $tournament->matches()->where('round', 1)->whereNotNull('player_one_id')->whereNotNull('player_two_id')->orderBy('match_number')->first()?->update(['status' => 'in_progress']);
    }
}
