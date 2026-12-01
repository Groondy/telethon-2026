<?php

namespace App\Support;

use App\Models\HistoriqueAdmin;
use Illuminate\Support\Facades\Auth;

// Journal des actions des admins (page /telethon/historique)
final class Historique
{
    /** Enregistre une action de l'admin connecté. $action : une clé de HistoriqueAdmin::LIBELLES. */
    public static function noter(string $action, string $description): void
    {
        $admin = Auth::user();

        HistoriqueAdmin::create([
            'admin_uid' => $admin?->uid,
            'admin_nom' => $admin ? trim($admin->prenom . ' ' . $admin->nom) : 'inconnu',
            'action' => $action,
            'description' => $description,
        ]);
    }

    /** 1500 → « 1 500 € » ; 1.5 → « 1,50 € » ; null → « 0 € ». */
    public static function euros(int|float|string|null $montant): string
    {
        $montant = (float) $montant;
        $decimales = floor($montant) == $montant ? 0 : 2;

        return number_format($montant, $decimales, ',', ' ') . ' €';
    }
}
