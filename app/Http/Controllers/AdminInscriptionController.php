<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AdminTelethon;
use App\Support\CodesAdmin;
use App\Support\Historique;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Création d'un compte organisateur avec un code d'invitation (codes générés par `php artisan telethon:codes`)
class AdminInscriptionController extends Controller
{
    private const CODE_INVALIDE = "ce code n'est pas valable.";

    public function formulaire()
    {
        return view('telethon.organisateur_inscription');
    }

    public function enregistrer(Request $request)
    {
        $valide = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'prenom' => ['required', 'string', 'max:255'],
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'code.required' => 'le code est obligatoire.',
            'prenom.required' => 'le prénom est obligatoire.',
            'nom.required' => 'le nom est obligatoire.',
            'email.required' => "l'e-mail est obligatoire.",
            'email.email' => "l'e-mail n'est pas valide.",
            'password.required' => 'le mot de passe est obligatoire.',
            'password.min' => 'le mot de passe doit faire au moins 8 caractères.',
            'password.confirmed' => 'les deux mots de passe ne sont pas identiques.',
            'max' => 'un champ est trop long.',
        ]);

        $email = mb_strtolower(trim($valide['email']));

        if (!CodesAdmin::estUtilisable($valide['code'])) {
            throw ValidationException::withMessages(['code' => self::CODE_INVALIDE]);
        }
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => 'un compte existe déjà avec cet e-mail.']);
        }

        $admin = DB::transaction(function () use ($valide, $email) {
            $admin = User::create([
                'prenom' => trim($valide['prenom']),
                'nom' => trim($valide['nom']),
                'email' => $email,
                'password' => Hash::make($valide['password']),
            ]);

            // Revérifié ici : le même code a pu servir entre-temps (annule la création du compte)
            if (!CodesAdmin::consommer($valide['code'], $admin)) {
                throw ValidationException::withMessages(['code' => self::CODE_INVALIDE]);
            }

            AdminTelethon::donnerRole($admin);

            return $admin;
        });

        Auth::login($admin, true);
        $request->session()->regenerate();

        Historique::noter('admin.inscription', "Compte créé : {$admin->prenom} {$admin->nom} ({$admin->email})");

        return redirect()->route('telethon.dashboard')
            ->with('success', 'Bienvenue ' . $admin->prenom . ' ! Ton compte organisateur est prêt.');
    }
}
