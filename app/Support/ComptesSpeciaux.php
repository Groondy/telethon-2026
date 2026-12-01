<?php

namespace App\Support;

use App\Models\Team;
use App\Models\User;

/**
 * Comptes qui ne sont pas des personnes : « Téléthon » (sans équipe, pour les événements hors campus)
 * et « Équipe <nom> » (récompenses de groupe). Leurs points comptent pour la cagnotte et l'équipe,
 * mais ils ne sont jamais classés et ne peuvent être ni modifiés ni supprimés depuis le dashboard.
 */
class ComptesSpeciaux
{
    /** Crée les comptes manquants (relançable). Rien tant qu'aucune équipe n'existe. */
    public static function creer(): void
    {
        $equipes = Team::all();
        if ($equipes->isEmpty()) {
            return;
        }

        self::assurer('Téléthon', '', null);
        foreach ($equipes as $equipe) {
            self::assurer('Équipe', $equipe->label, $equipe->uid);
        }
    }

    private static function assurer(string $prenom, string $nom, ?string $equipe): void
    {
        $existe = User::where('compte_special', true)->where('team_uid', $equipe)->exists();
        if (!$existe) {
            $compte = new User();
            $compte->prenom = $prenom;
            $compte->nom = $nom;
            $compte->team_uid = $equipe;
            $compte->compte_special = true;
            $compte->save();
        }
    }
}
