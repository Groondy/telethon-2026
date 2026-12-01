<?php

namespace App\Support;

use App\Models\CodeAdmin;
use App\Models\User;

// Codes d'invitation des organisateurs : 8 caractères sans caractères ambigus (0 O 1 I L), affichés XXXX-XXXX.
// Seul le SHA-256 du code normalisé est stocké : le code en clair n'est visible qu'à sa génération.
final class CodesAdmin
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** @return list<string> les codes en clair, à noter tout de suite */
    public static function generer(int $nombre): array
    {
        $codes = [];

        while (count($codes) < $nombre) {
            $brut = '';
            for ($i = 0; $i < 8; $i++) {
                $brut .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            $hash = self::hacher($brut);
            if (isset($codes[$hash]) || CodeAdmin::where('code_hash', $hash)->exists()) {
                continue; // collision (très improbable) : on retire
            }

            CodeAdmin::create(['code_hash' => $hash]);
            $codes[$hash] = substr($brut, 0, 4) . '-' . substr($brut, 4);
        }

        return array_values($codes);
    }

    /** « k7p2 xm9q » ou « K7P2-XM9Q » → « K7P2XM9Q » */
    public static function normaliser(string $saisie): string
    {
        return strtoupper(preg_replace('/[\s\-]+/u', '', $saisie));
    }

    public static function hacher(string $saisie): string
    {
        return hash('sha256', self::normaliser($saisie));
    }

    public static function estUtilisable(string $saisie): bool
    {
        return CodeAdmin::utilisables()->where('code_hash', self::hacher($saisie))->exists();
    }

    /**
     * Marque le code comme utilisé par $user. Renvoie false s'il n'est pas (ou plus) utilisable.
     * Une seule requête conditionnelle : deux inscriptions simultanées avec le même code ne passent pas toutes les deux.
     */
    public static function consommer(string $saisie, User $user): bool
    {
        return CodeAdmin::utilisables()
            ->where('code_hash', self::hacher($saisie))
            ->update(['utilise_le' => now(), 'user_uid' => $user->uid, 'updated_at' => now()]) === 1;
    }

    /** Annule tous les codes non utilisés ; renvoie leur nombre. */
    public static function annulerRestants(): int
    {
        return CodeAdmin::utilisables()->update(['annule_le' => now(), 'updated_at' => now()]);
    }
}
