<?php

namespace App\Http\Controllers;

use App\Models\Tournament;
use App\Models\User;
use App\Services\BracketService;
use App\Services\MatchPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class AdminTournamentController extends Controller
{
    public function index()
    {
        $withCounts = fn ($query) => $query->withCount(['registrations', 'matches'])->latest('starts_at')->get();
        return Inertia::render('Admin/Index', ['tournaments' => $withCounts(Tournament::query()->where('status', '!=', 'finished')), 'history' => $withCounts(Tournament::query()->where('status', 'finished')), 'users' => User::withCount('registrations')->latest('created_at')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:1000'], 'starts_at' => ['required', 'date'], 'player_limit' => ['required', 'integer', 'min:2', 'max:1024'], 'alternate_limit' => ['required', 'integer', 'min:0', 'max:1024'], 'region' => ['required', 'in:LAN,LAS,NA,BR,EUW,EUNE'], 'enabled_regions' => ['required', 'array', 'min:1'], 'enabled_regions.*' => ['in:LAN,LAS,NA,BR,EUW,EUNE']]);
        $data['starts_at'] = Carbon::parse($data['starts_at'])->startOfDay();
        abort_unless(in_array($data['region'], $data['enabled_regions'], true), 422, 'La región principal debe estar habilitada.');
        $tournament = Tournament::create([...$data, 'created_by' => $request->user()->id, 'status' => 'open']);
        return redirect()->route('admin.tournaments.show', $tournament)->with('success', 'Torneo creado.');
    }

    public function update(Request $request, Tournament $tournament, BracketService $brackets): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:1000'], 'starts_at' => ['required', 'date'], 'player_limit' => ['required', 'integer', 'min:2', 'max:1024'], 'alternate_limit' => ['required', 'integer', 'min:0', 'max:1024'], 'status' => ['required', 'in:draft,open,closed,in_progress,finished'], 'region' => ['required', 'in:LAN,LAS,NA,BR,EUW,EUNE'], 'enabled_regions' => ['required', 'array', 'min:1'], 'enabled_regions.*' => ['in:LAN,LAS,NA,BR,EUW,EUNE']]);
        $data['starts_at'] = Carbon::parse($data['starts_at'])->startOfDay();
        abort_unless(in_array($data['region'], $data['enabled_regions'], true), 422, 'La región principal debe estar habilitada.');
        $limitChanged = $tournament->player_limit !== (int) $data['player_limit'];
        $statusChanged = $tournament->status !== $data['status'];
        $tournament->update($data);
        $this->reclassifyRegistrations($tournament);
        $shouldRefreshBracket = $limitChanged || ($statusChanged && in_array($data['status'], ['closed', 'in_progress'], true));
        if ($shouldRefreshBracket) $brackets->generate($tournament);
        return back()->with('success', 'Configuración y cupos actualizados.');
    }

    public function destroy(Tournament $tournament): RedirectResponse
    {
        $tournament->delete();
        return redirect()->route('admin.dashboard')->with('success', 'Torneo eliminado.');
    }

    public function updateUserRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', 'in:user,mod,admin']]);
        abort_if($user->is($request->user()) && $data['role'] !== 'admin', 422, 'No puedes quitarte tu propio acceso de administrador.');
        $user->update(['role' => $data['role']]);
        return back()->with('success', 'Rol de usuario actualizado.');
    }

    public function storeModerator(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'alpha_dash', 'min:3', 'max:40', 'unique:users,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'riot_id' => ['nullable', 'string', 'max:80', 'regex:/^.+#[^#]+$/'],
            'region' => ['required', 'in:LAN,LAS,NA,BR,EUW,EUNE'],
        ]);
        User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['username'].'@staff.local',
            'password' => Hash::make($data['password']),
            'role' => 'mod',
            'riot_id' => $data['riot_id'] ?? null,
            'region' => $data['region'],
        ]);
        return back()->with('success', 'Moderador creado. Puede iniciar sesión con su usuario.');
    }

    private function reclassifyRegistrations(Tournament $tournament): void
    {
        $registrations = $tournament->registrations()->where('status', '!=', 'withdrawn')->oldest('created_at')->oldest('id')->get();
        foreach ($registrations as $index => $registration) {
            $status = $index < $tournament->player_limit
                ? 'confirmed'
                : ($index < $tournament->player_limit + $tournament->alternate_limit ? 'substitute' : 'pending');
            $registration->update(['status' => $status, 'seed' => $status === 'confirmed' ? $index + 1 : null]);
        }
    }

    public function show(Request $request, Tournament $tournament, MatchPermissionService $permissions): Response
    {
        $tournament->load([
            'registrations.user',
            'matches' => fn ($query) => $query->orderBy('round')->orderBy('match_number'),
            'matches.playerOne',
            'matches.playerTwo',
            'matches.winner',
            'matches.moderator',
        ]);

        return Inertia::render('Admin/Tournament', [
            'tournament' => $tournament,
            'moderators' => User::query()->whereIn('role', ['admin', 'mod'])->orderByRaw('role = \'admin\' desc')->orderByRaw('LOWER(name)')->orderBy('id')->get(['id', 'name', 'riot_id', 'role']),
            'substitutes' => $tournament->registrations()->where('status', 'substitute')->with('user:id,name,riot_id')->orderBy('created_at')->get(),
            'canRegenerate' => $request->user()->role === 'admin',
            'editableMatchIds' => $permissions->editableMatchIds($request->user(), $tournament),
            'isAdmin' => $request->user()->role === 'admin',
        ]);
    }

    public function manage(Tournament $tournament): Response
    {
        return Inertia::render('Admin/Manage', ['tournament' => $tournament->load(['registrations.user'])]);
    }
}
