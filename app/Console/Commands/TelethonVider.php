<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Remise à zéro avant l'événement : ne garde que les équipes et les comptes spéciaux (sans leurs points)
class TelethonVider extends Command
{
    protected $signature = 'telethon:vider';

    protected $description = "Efface participants, admins, points, paliers, articles, dons, historique, codes et sessions (garde les équipes et les comptes spéciaux)";

    public function handle(): int
    {
        if (!$this->confirm('Tout effacer sauf les équipes et les comptes spéciaux ?')) {
            $this->warn('Rien n\'a été effacé.');

            return self::FAILURE;
        }

        DB::transaction(function () {
            foreach (['points_telethon', 'historique_admin', 'codes_admin', 'goals', 'item_ventes', 'donations',
                'sessions', 'password_reset_tokens', 'cache', 'cache_locks'] as $table) {
                DB::table($table)->delete();
            }

            // Participants et admins (leurs rôles et sessions partent en cascade, supprimés aussi par sûreté)
            $comptes = User::where('compte_special', false)->orWhereNull('compte_special')->pluck('uid');
            DB::table('roles')->whereIn('user_uid', $comptes)->delete();
            User::whereIn('uid', $comptes)->delete();
        });

        $this->info('Base vidée. Équipes : ' . DB::table('teams')->count() . ', comptes spéciaux : ' . User::count() . '.');

        return self::SUCCESS;
    }
}
