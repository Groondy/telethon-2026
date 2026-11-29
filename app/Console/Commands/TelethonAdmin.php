<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Crée un organisateur du Téléthon (ou donne ce rôle à un compte existant, identifié par son e-mail)
class TelethonAdmin extends Command
{
    protected $signature = 'telethon:admin {prenom} {nom} {email}';

    protected $description = "Crée un compte organisateur du Téléthon (ou donne ce rôle à un compte existant)";

    private const ROLE = 'orga telethon';

    public function handle(): int
    {
        $email = $this->argument('email');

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
            // Entité "telethon" (aucun seeder ne la crée). Seule la table "roles" sert à reconnaître un admin.
            DB::table('entites')->insertOrIgnore([
                'uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            // Rôle organisateur
            $role = DB::table('roles_list')->where('name', self::ROLE)->value('uid');
            if (!$role) {
                $role = (string) Str::uuid();
                DB::table('roles_list')->insert(['uid' => $role, 'name' => self::ROLE, 'ordre' => 0]);
            }

            $admin = User::firstOrNew(['email' => $email]);
            $admin->prenom = $this->argument('prenom');
            $admin->nom = $this->argument('nom');
            $admin->password = Hash::make($motDePasse);
            $admin->save();

            DB::table('roles')->insertOrIgnore(['entite_uid' => 'telethon', 'user_uid' => $admin->uid, 'role_uid' => $role]);
        });

        $this->info("Organisateur prêt : $email (connexion sur /login).");

        return self::SUCCESS;
    }
}
