<?php
namespace App\Http\Controllers;
use App\Models\Registration;
use App\Models\Tournament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use App\Services\BracketService;
use Inertia\Inertia;
use Inertia\Response;
class TournamentController extends Controller {
    public function index(): Response { return Inertia::render('Tournament/Index', ['tournaments' => Tournament::withCount(['registrations', 'matches'])->latest('starts_at')->get()]); }
    public function generateBracket(Request $request, Tournament $tournament): RedirectResponse { abort_unless($request->user()->role === 'admin', 403); app(BracketService::class)->generate($tournament); return back()->with('success', 'Bracket generado con todos los espacios disponibles.'); }
    public function show(Tournament $tournament, BracketService $brackets): Response { $brackets->resolveByes($tournament); return Inertia::render('Tournament/Show', ['tournament' => $tournament->fresh()->load(['registrations.user', 'matches' => fn ($query) => $query->orderBy('round')->orderBy('match_number'), 'matches.playerOne', 'matches.playerTwo', 'matches.moderator'])]); }
    public function register(Request $request, Tournament $tournament, BracketService $brackets): RedirectResponse {
        if ($tournament->status !== 'open') {
            throw ValidationException::withMessages(['registration' => 'Las inscripciones todavía no están abiertas para este torneo.']);
        }
        $playerRegion = $request->user()->region ?: ($tournament->region ?: 'LAN');
        abort_unless(in_array($playerRegion, $tournament->enabled_regions ?: ['LAN'], true), 422, 'Tu región todavía no está habilitada para este torneo.');
        $existing = Registration::where('tournament_id', $tournament->id)->where('user_id', $request->user()->id)->first();
        if ($existing) return back()->with('success', 'Ya estabas inscrito.');
        $confirmed = $tournament->registrations()->where('status', 'confirmed')->count();
        $substitutes = $tournament->registrations()->where('status', 'substitute')->count();
        $status = $confirmed < $tournament->player_limit
            ? 'confirmed'
            : ($substitutes < $tournament->alternate_limit ? 'substitute' : 'pending');
        $registration = Registration::create(['tournament_id' => $tournament->id, 'user_id' => $request->user()->id, 'status' => $status, 'seed' => $status === 'confirmed' ? $confirmed + 1 : null]);
        $freshTournament = $tournament->fresh();
        if ($freshTournament->matches()->doesntExist()) {
            $brackets->generate($freshTournament);
        } else {
            $brackets->fillRegisteredSlots($freshTournament);
        }
        $message = match ($status) {
            'confirmed' => 'Inscripción confirmada como titular.',
            'substitute' => 'Inscripción guardada como suplente.',
            default => 'Inscripción recibida: los titulares y suplentes están completos. El administrador decidirá si aumenta las plazas; registrarte no garantiza participación.',
        };
        return back()->with('success', $message);
    }
    public function checkIn(Request $request, Tournament $tournament): RedirectResponse {
        $registration = Registration::where('tournament_id', $tournament->id)->where('user_id', $request->user()->id)->firstOrFail();
        $registration->update(['checked_in_at' => now()]);
        return back()->with('success', 'Check-in registrado.');
    }
}
