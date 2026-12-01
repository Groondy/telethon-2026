<?php

namespace App\Console\Commands;

use App\Support\CodesAdmin;
use Illuminate\Console\Command;

// Génère des codes d'invitation pour les organisateurs (à usage unique), ou annule ceux qui restent
class TelethonCodes extends Command
{
    protected $signature = 'telethon:codes {nombre? : nombre de codes à générer (1 à 200)} {--annuler : annule tous les codes non utilisés}';

    protected $description = "Génère des codes d'invitation pour créer des comptes organisateurs du Téléthon";

    public function handle(): int
    {
        if ($this->option('annuler')) {
            $this->info(CodesAdmin::annulerRestants() . ' code(s) annulé(s).');

            return self::SUCCESS;
        }

        $nombre = filter_var($this->argument('nombre'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
        if ($nombre === false) {
            $this->error('Indiquez un nombre de codes entre 1 et 200 (ex. : php artisan telethon:codes 50).');

            return self::FAILURE;
        }

        foreach (CodesAdmin::generer($nombre) as $code) {
            $this->line($code);
        }

        $this->newLine();
        $this->warn('Notez ces codes maintenant : ils ne seront plus jamais affichés.');
        $this->info('Inscription des organisateurs : ' . url('/organisateurs/inscription'));

        return self::SUCCESS;
    }
}
