<?php

namespace App\Console\Commands;

use App\Models\CodeAdmin;
use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\AdminTelethon;
use Illuminate\Console\Command;

// Liste les organisateurs (avec leur nombre d'actions) et le nombre de codes d'invitation encore utilisables
class TelethonAdmins extends Command
{
    protected $signature = 'telethon:admins';

    protected $description = 'Liste les organisateurs du Téléthon et les codes encore utilisables';

    public function handle(): int
    {
        $lignes = AdminTelethon::tous()->orderBy('prenom')->orderBy('nom')->get()
            ->map(fn (User $admin) => [
                trim($admin->prenom . ' ' . $admin->nom),
                $admin->email,
                $admin->created_at?->timezone('Europe/Paris')->format('d/m/Y H:i') ?? '',
                HistoriqueAdmin::where('admin_uid', $admin->uid)->count(),
            ]);

        $this->table(['Nom', 'E-mail', 'Créé le', 'Actions'], $lignes);
        $this->info('Codes encore utilisables : ' . CodeAdmin::utilisables()->count());

        return self::SUCCESS;
    }
}
