<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LoginController extends Controller
{
    /**
     * Handle an authentication attempt.
     */


    public function deconnexion(Request $request) {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function loginPage()
    {
        $user = Auth::user();
        return view('login', compact('user'));
    }

    public function login(Request $request): RedirectResponse
    {

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Les e-mails des admins sont enregistrés en minuscules : « Lea.Martin@… » doit aussi marcher
        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        // 5 échecs par minute pour un même e-mail depuis une même IP : les admins qui partagent
        // le Wi-Fi de l'école ne se bloquent pas entre eux, quel que soit leur nombre
        $cle = 'connexion:' . $credentials['email'] . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            return back()->withErrors([
                'email' => 'Trop de tentatives de connexion : réessaie dans une minute.',
            ])->onlyInput('email');
        }

        if (Auth::attempt($credentials,true)) {
            RateLimiter::clear($cle);
            $request->session()->regenerate();
            return redirect('/');
        }

        RateLimiter::hit($cle, 60);

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function registerPage()
    {
        return view('register');
    }

    public function register(Request $request)
    {
        Auth::logout();

        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'prenoms' => 'nullable|string|max:255',
            'pronoms' => 'nullable|string|max:100',
            'date_naissance' => 'nullable|date',
            'email' => 'required|string|email|max:255|unique:users,email|ends_with:@etu.imt-nord-europe.fr',
            'num_tel' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'accept_cgu' => 'required|accepted',
        ]);

        // Création de l'utilisateur
        $user = User::create([
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'prenoms' => $validated['prenoms'] ?? null,
            'pronoms' => $validated['pronoms'] ?? null,
            'date_naissance' => $validated['date_naissance'] ?? null,
            'email' => $validated['email'],
            'num_tel' => $validated['num_tel'] ?? null,
            'password' => Hash::make($validated['password']),
        ]);

        // Connexion automatique
        Auth::login($user, true);
        $user->team_uid = Team::getSmallestTeams()->first()->uid;
        $user->save();

        return redirect('/telethon/questions');
        //return redirect('/');
    }
}
