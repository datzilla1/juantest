<?php

namespace Tests\Feature;

use App\Models\Tournament;
use App\Models\User;
use App\Services\BracketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_player_can_register_and_check_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Test 1v1', 'starts_at' => now()->addDay(), 'player_limit' => 8, 'alternate_limit' => 2, 'status' => 'open', 'region' => 'LAN']);

        $this->actingAs($player)->post(route('tournaments.register', $tournament))->assertRedirect();
        $this->assertDatabaseHas('registrations', ['tournament_id' => $tournament->id, 'user_id' => $player->id, 'status' => 'confirmed']);
        $this->assertDatabaseHas('matches', ['tournament_id' => $tournament->id, 'player_one_id' => $player->id]);
        $this->actingAs($player)->post(route('tournaments.check-in', $tournament))->assertRedirect();
        $this->assertDatabaseHas('registrations', ['tournament_id' => $tournament->id, 'user_id' => $player->id]);
    }

    public function test_bracket_uses_configured_capacity_and_fills_tbd_slots_as_players_register(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'TBD test', 'starts_at' => now()->addDay(), 'player_limit' => 8, 'alternate_limit' => 2, 'status' => 'open', 'region' => 'LAN']);

        app(BracketService::class)->generate($tournament);

        $matches = $tournament->matches()->where('round', 1)->get();
        $this->assertCount(4, $matches);
        $this->assertSame(8, $matches->whereNull('player_one_id')->count() + $matches->whereNull('player_two_id')->count());
        $this->assertTrue($matches->every(fn ($match) => $match->status === 'pending'));

        $players = User::factory()->count(2)->create();
        foreach ($players as $index => $player) {
            $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);
        }

        app(BracketService::class)->generate($tournament->fresh());

        $matches = $tournament->fresh()->matches()->where('round', 1)->get();
        $this->assertSame(2, $matches->pluck('player_one_id')->filter()->count() + $matches->pluck('player_two_id')->filter()->count());
        $this->assertTrue($matches->every(fn ($match) => $match->status === 'pending'));
    }

    public function test_generated_matches_have_stable_numbering_inside_each_round(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Ordering test', 'starts_at' => now()->addDay(), 'player_limit' => 8, 'alternate_limit' => 0, 'status' => 'open', 'region' => 'LAN']);

        app(BracketService::class)->generate($tournament);

        foreach ([1 => 4, 2 => 2, 3 => 1] as $round => $count) {
            $this->assertSame(range(1, $count), $tournament->matches()->where('round', $round)->orderBy('match_number')->pluck('match_number')->all());
        }
    }

    public function test_riot_id_generates_the_expected_opgg_url(): void
    {
        $player = User::factory()->create(['riot_id' => 'Datzi#50322', 'region' => 'LAN']);

        $this->assertSame('https://op.gg/es/lol/summoners/lan/Datzi-50322', $player->opgg_url);
    }

    public function test_public_player_profile_requires_the_player_to_appear_in_a_bracket(): void
    {
        $player = User::factory()->create();

        $this->get(route('players.show', $player))->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $opponent = User::factory()->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Profile test', 'starts_at' => now()->addDay(), 'player_limit' => 2, 'alternate_limit' => 0, 'status' => 'open', 'region' => 'LAN']);
        $tournament->registrations()->createMany([
            ['user_id' => $player->id, 'status' => 'confirmed', 'seed' => 1],
            ['user_id' => $opponent->id, 'status' => 'confirmed', 'seed' => 2],
        ]);
        app(BracketService::class)->generate($tournament);

        $this->get(route('players.show', $player))->assertOk();
    }

    public function test_bracket_persists_sources_and_propagates_byes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $players = User::factory()->count(7)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Bracket test', 'starts_at' => now()->subMinute(), 'player_limit' => 8, 'alternate_limit' => 2, 'status' => 'in_progress', 'region' => 'LAN']);

        foreach ($players as $index => $player) {
            $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);
        }

        app(BracketService::class)->generate($tournament);
        $byeMatch = $tournament->matches()->where('round', 1)->whereNull('player_two_id')->firstOrFail();
        $nextMatch = $tournament->matches()->where(function ($query) use ($byeMatch) {
            $query->where('source_match_one_id', $byeMatch->id)->orWhere('source_match_two_id', $byeMatch->id);
        })->firstOrFail();

        $this->assertSame('finished', $byeMatch->status);
        $this->assertContains($byeMatch->winner_id, [$nextMatch->player_one_id, $nextMatch->player_two_id]);
        $this->assertNotNull($nextMatch->source_match_one_id);

        $regularMatch = $tournament->matches()->where('round', 1)->whereIn('id', [$nextMatch->source_match_one_id, $nextMatch->source_match_two_id])->whereNotNull('player_one_id')->whereNotNull('player_two_id')->firstOrFail();
        $winnerSlot = (int) $nextMatch->source_match_one_id === (int) $regularMatch->id ? 'player_one_id' : 'player_two_id';
        app(BracketService::class)->updateResult($regularMatch, $regularMatch->player_one_id, 'finished');
        $regularMatch->refresh();
        $nextMatch->refresh();
        $this->assertSame($regularMatch->winner_id, $nextMatch->{$winnerSlot});

        app(BracketService::class)->updateResult($regularMatch, $regularMatch->player_two_id, 'finished');
        $regularMatch->refresh();
        $nextMatch->refresh();
        $this->assertSame($regularMatch->winner_id, $nextMatch->{$winnerSlot});
    }

    public function test_final_match_records_the_tournament_champion(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $players = User::factory()->count(2)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Champion test', 'starts_at' => now()->subMinute(), 'player_limit' => 2, 'alternate_limit' => 0, 'status' => 'in_progress', 'region' => 'LAN']);
        foreach ($players as $index => $player) $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);

        app(BracketService::class)->generate($tournament);
        $final = $tournament->fresh()->matches()->where('round', 1)->firstOrFail();
        app(BracketService::class)->updateResult($final, $final->player_one_id, 'finished');

        $this->assertSame($final->player_one_id, $tournament->fresh()->champion_id);
        $this->get(route('players.show', $final->player_one_id))
            ->assertInertia(fn ($page) => $page
                ->where('stats.championships', 1)
                ->where('stats.tournament_wins', 1)
                ->where('stats.tournament_losses', 0)
                ->where('stats.tournament_winrate', 100));
    }

    public function test_byes_remain_pending_before_tournament_start(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $players = User::factory()->count(3)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Prestart bracket', 'starts_at' => now()->subDay(), 'player_limit' => 8, 'alternate_limit' => 2, 'status' => 'open', 'region' => 'LAN']);
        foreach ($players as $index => $player) $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);

        app(BracketService::class)->generate($tournament);
        $bye = $tournament->matches()->where('round', 1)->whereNull('player_two_id')->firstOrFail();
        $this->assertSame('pending', $bye->status);
        $this->assertNull($bye->winner_id);
    }

    public function test_twelve_players_do_not_pair_bye_advances_against_each_other(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $players = User::factory()->count(12)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Twelve players', 'starts_at' => now()->addDay(), 'player_limit' => 12, 'alternate_limit' => 4, 'status' => 'open', 'region' => 'LAN']);

        foreach ($players as $index => $player) {
            $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);
        }

        app(BracketService::class)->generate($tournament);

        $roundOne = $tournament->matches()->where('round', 1)->orderBy('match_number')->get();
        $roundTwo = $tournament->matches()->where('round', 2)->orderBy('match_number')->get();
        $this->assertSame(4, $roundOne->whereNull('player_two_id')->count());
        $this->assertTrue($roundTwo->every(fn ($match) => !($match->player_one_id && $match->player_two_id && $match->winner_id === null)));
        $this->assertNull($roundTwo[0]->winner_id);
        $this->assertNotNull($roundTwo[0]->source_match_one_id);
        $this->assertNotNull($roundTwo[0]->source_match_two_id);
    }

    public function test_only_admin_can_open_the_admin_bracket(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create(['role' => 'user']);
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Admin test', 'starts_at' => now()->addDay(), 'player_limit' => 8, 'alternate_limit' => 2, 'status' => 'open', 'region' => 'LAN']);

        $this->actingAs($player)->get(route('admin.tournaments.show', $tournament))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.tournaments.show', $tournament))->assertOk();
    }

    public function test_admin_can_reclassify_eight_registrations_into_six_starters_and_two_substitutes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Cupo test', 'starts_at' => now()->addDay(), 'player_limit' => 8, 'alternate_limit' => 4, 'status' => 'open', 'region' => 'LAN']);
        $players = User::factory()->count(8)->create();
        foreach ($players as $player) $this->actingAs($player)->post(route('tournaments.register', $tournament))->assertRedirect();

        $this->actingAs($admin)->patch(route('admin.tournaments.update', $tournament), ['name' => $tournament->name, 'description' => '', 'starts_at' => $tournament->starts_at->format('Y-m-d H:i:s'), 'player_limit' => 6, 'alternate_limit' => 2, 'status' => 'open', 'region' => 'LAN', 'enabled_regions' => ['LAN']])->assertRedirect();
        $this->assertSame(6, $tournament->registrations()->where('status', 'confirmed')->count());
        $this->assertSame(2, $tournament->registrations()->where('status', 'substitute')->count());
    }

    public function test_registration_remains_pending_after_starter_and_substitute_limits_are_full(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Overflow test', 'starts_at' => now()->addDay(), 'player_limit' => 2, 'alternate_limit' => 1, 'status' => 'open', 'region' => 'LAN']);
        $players = User::factory()->count(4)->create();

        foreach ($players as $player) {
            $this->actingAs($player)->post(route('tournaments.register', $tournament))->assertRedirect();
        }

        $this->assertSame(2, $tournament->registrations()->where('status', 'confirmed')->count());
        $this->assertSame(1, $tournament->registrations()->where('status', 'substitute')->count());
        $this->assertSame(1, $tournament->registrations()->where('status', 'pending')->count());

        $this->actingAs($admin)->patch(route('admin.tournaments.update', $tournament), ['name' => $tournament->name, 'description' => '', 'starts_at' => $tournament->starts_at->format('Y-m-d H:i:s'), 'player_limit' => 3, 'alternate_limit' => 1, 'status' => 'open', 'region' => 'LAN', 'enabled_regions' => ['LAN']])->assertRedirect();
        $this->assertSame(3, $tournament->fresh()->registrations()->where('status', 'confirmed')->count());
        $this->assertSame(1, $tournament->fresh()->registrations()->where('status', 'substitute')->count());
        $this->assertSame(0, $tournament->fresh()->registrations()->where('status', 'pending')->count());
    }

    public function test_closing_or_starting_a_tournament_refreshes_its_bracket_automatically(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $players = User::factory()->count(3)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Automatic bracket test', 'starts_at' => now()->addDay(), 'player_limit' => 4, 'alternate_limit' => 1, 'status' => 'open', 'region' => 'LAN']);

        foreach ($players as $index => $player) {
            $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);
        }

        $payload = ['name' => $tournament->name, 'description' => '', 'starts_at' => $tournament->starts_at->format('Y-m-d H:i:s'), 'player_limit' => 4, 'alternate_limit' => 1, 'status' => 'closed', 'region' => 'LAN', 'enabled_regions' => ['LAN']];
        $this->actingAs($admin)->patch(route('admin.tournaments.update', $tournament), $payload)->assertRedirect();
        $this->assertSame(2, $tournament->fresh()->matches()->where('round', 1)->count());

        $payload['status'] = 'in_progress';
        $this->actingAs($admin)->patch(route('admin.tournaments.update', $tournament), $payload)->assertRedirect();
        $this->assertTrue($tournament->fresh()->matches()->where('round', 1)->where('status', 'finished')->exists());
    }

    public function test_admin_can_assign_a_moderator_and_only_that_moderator_can_update_the_match(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $moderator = User::factory()->create(['role' => 'mod']);
        $otherModerator = User::factory()->create(['role' => 'mod']);
        $players = User::factory()->count(2)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Moderation test', 'starts_at' => now()->addDay(), 'player_limit' => 2, 'alternate_limit' => 0, 'status' => 'open', 'region' => 'LAN']);
        foreach ($players as $index => $player) $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);
        app(BracketService::class)->generate($tournament);
        $match = $tournament->matches()->where('round', 1)->firstOrFail();

        $this->actingAs($admin)->patch(route('matches.moderator', $match), ['moderator_id' => $moderator->id])->assertRedirect();
        $this->assertDatabaseHas('matches', ['id' => $match->id, 'moderator_id' => $moderator->id]);
        $this->actingAs($otherModerator)->patch(route('matches.update', $match), ['status' => 'in_progress'])->assertForbidden();
        $this->actingAs($moderator)->patch(route('matches.update', $match), ['status' => 'in_progress'])->assertRedirect();
    }

    public function test_admin_or_assigned_moderator_can_replace_a_no_show_with_a_checked_in_substitute(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $moderator = User::factory()->create(['role' => 'mod']);
        $players = User::factory()->count(2)->create();
        $substitute = User::factory()->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Substitution test', 'starts_at' => now()->subMinute(), 'player_limit' => 2, 'alternate_limit' => 1, 'status' => 'in_progress', 'region' => 'LAN']);
        foreach ($players as $index => $player) $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1, 'checked_in_at' => now()]);
        $tournament->registrations()->create(['user_id' => $substitute->id, 'status' => 'substitute', 'checked_in_at' => now()]);
        app(BracketService::class)->generate($tournament);
        $match = $tournament->matches()->where('round', 1)->firstOrFail();
        $this->actingAs($admin)->patch(route('matches.moderator', $match), ['moderator_id' => $moderator->id])->assertRedirect();

        $this->actingAs($moderator)->post(route('matches.replace', $match), ['absent_user_id' => $players[0]->id, 'substitute_user_id' => $substitute->id])->assertRedirect();
        $match->refresh();
        $this->assertSame($substitute->id, $match->player_one_id);
        $this->assertDatabaseHas('registrations', ['tournament_id' => $tournament->id, 'user_id' => $players[0]->id, 'status' => 'withdrawn']);
        $this->assertDatabaseHas('registrations', ['tournament_id' => $tournament->id, 'user_id' => $substitute->id, 'status' => 'confirmed']);
    }

    public function test_replacing_a_player_updates_the_match_and_clears_its_downstream_branch(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $moderator = User::factory()->create(['role' => 'mod']);
        $players = User::factory()->count(4)->create();
        $substitute = User::factory()->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Replacement propagation test', 'starts_at' => now()->subMinute(), 'player_limit' => 4, 'alternate_limit' => 1, 'status' => 'in_progress', 'region' => 'LAN']);

        foreach ($players as $index => $player) {
            $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1, 'checked_in_at' => now()]);
        }
        $tournament->registrations()->create(['user_id' => $substitute->id, 'status' => 'substitute', 'checked_in_at' => now()]);

        app(BracketService::class)->generate($tournament);
        $match = $tournament->matches()->where('round', 1)->whereNotNull('player_one_id')->whereNotNull('player_two_id')->firstOrFail();
        $nextMatch = $tournament->matches()->where(function ($query) use ($match) {
            $query->where('source_match_one_id', $match->id)->orWhere('source_match_two_id', $match->id);
        })->firstOrFail();
        $absentId = $match->player_one_id;

        $this->actingAs($admin)->patch(route('matches.moderator', $match), ['moderator_id' => $moderator->id])->assertRedirect();
        $this->actingAs($moderator)->post(route('matches.replace', $match), ['absent_user_id' => $absentId, 'substitute_user_id' => $substitute->id])->assertRedirect();

        $match->refresh();
        $nextMatch->refresh();
        $this->assertSame($substitute->id, $match->player_one_id);
        $this->assertNotSame($absentId, $match->player_one_id);
        $this->assertNull($nextMatch->player_one_id);
        $this->assertNull($nextMatch->player_two_id);
        $this->assertSame('pending', $nextMatch->status);
    }

    public function test_moderators_can_edit_their_branch_once_it_reaches_the_next_round(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $moderator = User::factory()->create(['role' => 'mod']);
        $secondModerator = User::factory()->create(['role' => 'mod']);
        $players = User::factory()->count(4)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Branch permissions test', 'starts_at' => now()->addDay(), 'player_limit' => 4, 'alternate_limit' => 0, 'status' => 'open', 'region' => 'LAN']);

        foreach ($players as $index => $player) {
            $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1]);
        }

        app(BracketService::class)->generate($tournament);
        $roundOne = $tournament->matches()->where('round', 1)->get()->filter(fn ($match) => $match->player_one_id && $match->player_two_id)->values();
        $firstMatch = $roundOne->get(0);
        $secondMatch = $roundOne->get(1);
        $nextMatch = $tournament->matches()->where(function ($query) use ($firstMatch, $secondMatch) {
            $query->whereIn('source_match_one_id', [$firstMatch->id, $secondMatch->id])
                ->orWhereIn('source_match_two_id', [$firstMatch->id, $secondMatch->id]);
        })->firstOrFail();

        $this->actingAs($admin)->patch(route('matches.moderator', $firstMatch), ['moderator_id' => $moderator->id])->assertRedirect();
        $this->actingAs($admin)->patch(route('matches.moderator', $secondMatch), ['moderator_id' => $secondModerator->id])->assertRedirect();

        $this->actingAs($moderator)->patch(route('matches.update', $nextMatch), ['status' => 'in_progress'])->assertForbidden();

        $this->actingAs($moderator)->patch(route('matches.update', $firstMatch), ['status' => 'finished', 'winner_id' => $firstMatch->player_one_id])->assertRedirect();
        $this->actingAs($secondModerator)->patch(route('matches.update', $secondMatch), ['status' => 'finished', 'winner_id' => $secondMatch->player_one_id])->assertRedirect();

        $firstMatch->refresh();
        $secondMatch->refresh();
        $nextMatch->refresh();
        $this->assertContains($firstMatch->winner_id, [$nextMatch->player_one_id, $nextMatch->player_two_id]);
        $this->assertContains($secondMatch->winner_id, [$nextMatch->player_one_id, $nextMatch->player_two_id]);

        $this->actingAs($moderator)->patch(route('matches.update', $nextMatch), ['status' => 'finished', 'winner_id' => $firstMatch->winner_id])->assertRedirect();
        $this->actingAs($secondModerator)->patch(route('matches.update', $nextMatch), ['status' => 'in_progress'])->assertForbidden();
    }

    public function test_only_the_assigned_moderator_or_admin_can_replace_a_player(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $assigned = User::factory()->create(['role' => 'mod']);
        $other = User::factory()->create(['role' => 'mod']);
        $players = User::factory()->count(2)->create();
        $substitute = User::factory()->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Replacement permissions test', 'starts_at' => now()->subMinute(), 'player_limit' => 2, 'alternate_limit' => 1, 'status' => 'in_progress', 'region' => 'LAN']);
        foreach ($players as $index => $player) $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1, 'checked_in_at' => now()]);
        $tournament->registrations()->create(['user_id' => $substitute->id, 'status' => 'substitute', 'checked_in_at' => now()]);
        app(BracketService::class)->generate($tournament);
        $match = $tournament->matches()->where('round', 1)->firstOrFail();
        $this->actingAs($admin)->patch(route('matches.moderator', $match), ['moderator_id' => $assigned->id])->assertRedirect();

        $payload = ['absent_user_id' => $players[0]->id, 'substitute_user_id' => $substitute->id];
        $this->actingAs($other)->post(route('matches.replace', $match), $payload)->assertForbidden();
        $this->actingAs($assigned)->post(route('matches.replace', $match), $payload)->assertRedirect();
    }

    public function test_only_the_assigned_moderator_or_admin_can_revert_a_finished_match(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $assigned = User::factory()->create(['role' => 'mod']);
        $other = User::factory()->create(['role' => 'mod']);
        $players = User::factory()->count(2)->create();
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Reset permissions test', 'starts_at' => now()->subMinute(), 'player_limit' => 2, 'alternate_limit' => 0, 'status' => 'in_progress', 'region' => 'LAN']);

        foreach ($players as $index => $player) {
            $tournament->registrations()->create(['user_id' => $player->id, 'status' => 'confirmed', 'seed' => $index + 1, 'checked_in_at' => now()]);
        }

        app(BracketService::class)->generate($tournament);
        $match = $tournament->matches()->where('round', 1)->firstOrFail();
        $this->actingAs($admin)->patch(route('matches.moderator', $match), ['moderator_id' => $assigned->id])->assertRedirect();
        $this->actingAs($assigned)->patch(route('matches.update', $match), ['status' => 'finished', 'winner_id' => $match->player_one_id])->assertRedirect();

        $this->actingAs($other)->patch(route('matches.update', $match), ['status' => 'pending', 'winner_id' => null])->assertForbidden();
        $this->actingAs($assigned)->patch(route('matches.update', $match), ['status' => 'pending', 'winner_id' => null])->assertRedirect();

        $this->assertDatabaseHas('matches', ['id' => $match->id, 'status' => 'pending', 'winner_id' => null]);
    }

    public function test_tournament_regions_are_restricted_until_admin_enables_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $player = User::factory()->create(['region' => 'LAS']);
        $tournament = Tournament::create(['created_by' => $admin->id, 'name' => 'Region test', 'starts_at' => now()->addDay(), 'player_limit' => 8, 'alternate_limit' => 2, 'status' => 'open', 'region' => 'LAN', 'enabled_regions' => ['LAN']]);

        $this->actingAs($player)->post(route('tournaments.register', $tournament))->assertStatus(422);
        $this->actingAs($admin)->patch(route('admin.tournaments.update', $tournament), ['name' => $tournament->name, 'description' => '', 'starts_at' => $tournament->starts_at->format('Y-m-d H:i:s'), 'player_limit' => 8, 'alternate_limit' => 2, 'status' => 'open', 'region' => 'LAN', 'enabled_regions' => ['LAN', 'LAS']])->assertRedirect();
        $this->actingAs($player)->post(route('tournaments.register', $tournament))->assertRedirect();
    }

    public function test_admin_can_create_a_moderator_who_logs_in_with_username(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.moderators.store'), ['name' => 'Moderador Uno', 'username' => 'mod_uno', 'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'region' => 'LAN'])->assertRedirect();
        $this->assertDatabaseHas('users', ['username' => 'mod_uno', 'role' => 'mod']);
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login'), ['email' => 'mod_uno', 'password' => 'Password123!'])->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
        $this->assertSame('mod', auth()->user()->role);
        $this->assertSame('mod_uno', auth()->user()->username);
    }
}
