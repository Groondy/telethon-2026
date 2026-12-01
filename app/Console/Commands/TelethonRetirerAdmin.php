<?php

namespace App\Console\Commands;

use App\Support\AdminTelethon;
use Illuminate\Console\Command;

// Retire l'accès d'un organisateur ; son compte et ses actions restent dans l'historique
class TelethonRetirerAdmin extends Command
{
    protected $signature = 'telethon:retirer-admin {email}';

    protected $description = "Retire l'accès d'un organisateur du Téléthon (l'historique est conservé)";

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $admin = AdminTelethon::tous()->whereRaw('lower(email) = ?', [$email])->first();

        if (!$admin) {
            $this->error('Aucun organisateur avec cet e-mail.');

            return self::FAILURE;
        }

        AdminTelethon::retirer($admin);

        $this->info("{$admin->prenom} {$admin->nom} n'est plus organisateur. Ses actions restent dans l'historique.");
        $this->line("Pour lui rendre l'accès : php artisan telethon:admin \"{$admin->prenom}\" \"{$admin->nom}\" {$admin->email}");

        return self::SUCCESS;
    }
}
