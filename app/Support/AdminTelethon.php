<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Un admin (organisateur) du Téléthon = un utilisateur ayant un rôle sur l'entité "telethon"
final class AdminTelethon
{
    private const ROLE = 'orga telethon';

    /** Donne le rôle organisateur (crée l'entité et le rôle s'ils manquent ; sans doublon). */
    public static function donnerRole(User $user): void
    {
        // Entité "telethon" (aucun seeder ne la crée). Seule la table "roles" sert à reconnaître un admin.
        DB::table('entites')->insertOrIgnore([
            'uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $role = DB::table('roles_list')->where('name', self::ROLE)->value('uid');
        if (!$role) {
            $role = (string) Str::uuid();
            DB::table('roles_list')->insert(['uid' => $role, 'name' => self::ROLE, 'ordre' => 0]);
        }

        DB::table('roles')->insertOrIgnore(['entite_uid' => 'telethon', 'user_uid' => $user->uid, 'role_uid' => $role]);
    }

    /**
     * Retire l'accès : plus de rôle, mot de passe et jeton « se souvenir de moi » remplacés.
     * Le compte est gardé pour que l'historique reste rattaché à lui.
     */
    public static function retirer(User $user): void
    {
        DB::table('roles')->where('entite_uid', 'telethon')->where('user_uid', $user->uid)->delete();
        $user->password = Hash::make(Str::random(40));
        $user->setRememberToken(Str::random(60));
        $user->save();
    }

    public static function estAdmin(User $user): bool
    {
        return $user->organizerWithinEntities()->where('entites.uid', 'telethon')->exists();
    }

    public static function tous(): Builder
    {
        return User::query()->whereHas('organizerWithinEntities', function ($entites) {
            $entites->where('entites.uid', 'telethon');
        });
    }
}
