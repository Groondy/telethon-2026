<?php

namespace Tests\Feature\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait TelethonFixtures
{
    protected function creerEquipes(): void
    {
        DB::table('teams')->insert([
            ['uid' => 'e1', 'label' => 'Etchebest', 'couleur' => '#ff815a'],
            ['uid' => 'e2', 'label' => 'Nabilla', 'couleur' => '#ef6bbf'],
            ['uid' => 'e3', 'label' => 'Père Fouras', 'couleur' => '#70c247'],
            ['uid' => 'e4', 'label' => 'Lepers', 'couleur' => '#3333aa'],
        ]);
    }

    /** Admin = organisateur de l'entité "telethon". */
    protected function creerAdmin(array $attributs = []): User
    {
        DB::table('entites')->insertOrIgnore(['uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true]);

        $admin = User::factory()->create($attributs + ['prenom' => 'Ada', 'nom' => 'Admin']);
        $role = (string) Str::uuid();
        DB::table('roles_list')->insert(['uid' => $role, 'name' => 'orga', 'ordre' => 0]);
        DB::table('roles')->insert(['entite_uid' => 'telethon', 'user_uid' => $admin->uid, 'role_uid' => $role]);

        return $admin;
    }
}
