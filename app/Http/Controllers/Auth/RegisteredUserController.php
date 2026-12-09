<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Tournament;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        $enabledRegions = Tournament::query()->where('status', 'open')->latest('starts_at')->first()?->enabled_regions ?: ['LAN'];
        return Inertia::render('Auth/Register', ['enabledRegions' => $enabledRegions]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $enabledRegions = Tournament::query()->where('status', 'open')->latest('starts_at')->first()?->enabled_regions ?: ['LAN'];
        $request->merge(['region' => $request->input('region') ?: 'LAN']);
        $request->validate([
            'name' => 'required|string|max:255',
            'riot_id' => ['nullable', 'string', 'max:80', 'regex:/^.+#[^#]+$/'],
            'region' => ['required', 'string', 'in:'.implode(',', $enabledRegions)],
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'riot_id' => $request->riot_id,
            'region' => $request->region,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
