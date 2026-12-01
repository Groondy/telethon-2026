<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\AdminTelethon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Crée un organisateur du Téléthon (ou donne ce rôle à un compte existant, identifié par son e-mail)
class TelethonAdmin extends Command
{
    protected $signature = 'telethon:admin {prenom} {nom} {email}';

    protected $description = "Crée un compte organisateur du Téléthon, donne ce rôle à un compte existant ou remet son mot de passe";

    public function handle(): int
    {
        // En minuscules, comme à l'inscription : « Lea.Martin@… » retrouve le compte « lea.martin@… »
        $email = mb_strtolower(trim($this->argument('email')));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Adresse e-mail invalide.');
            return self::FAILURE;
        }

        $motDePasse = (string) $this->secret('Mot de passe (8 caractères minimum)');

        if (mb_strlen($motDePasse) < 8) {
            $this->error('Le mot de passe doit faire au moins 8 caractères.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $motDePasse) {
            $admin = User::whereRaw('lower(email) = ?', [$email])->first() ?? new User(['email' => $email]);
            $admin->prenom = $this->argument('prenom');
            $admin->nom = $this->argument('nom');
            $admin->password = Hash::make($motDePasse);
            $admin->save();

            AdminTelethon::donnerRole($admin);
        });

        $this->info("Organisateur prêt : $email (connexion sur /login).");

        return self::SUCCESS;
    }
}
