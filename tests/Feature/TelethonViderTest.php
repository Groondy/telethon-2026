<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CodesAdmin;
use App\Support\ComptesSpeciaux;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonViderTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    public function test_vide_les_donnees_mais_garde_equipes_et_comptes_speciaux(): void
    {
        $this->creerEquipes();
        ComptesSpeciaux::creer();
        $admin = $this->creerAdmin();
        $participant = User::factory()->create();
        $special = User::where('compte_special', true)->first();
        foreach ([$participant, $special] as $u) {
            DB::table('points_telethon')->insert(['uid' => (string) Str::uuid(), 'user_uid' => $u->uid, 'nb_points' => 100, 'justificatif' => 'x', 'admin_uid' => $admin->uid]);
        }
        DB::table('goals')->insert(['title' => 'Palier', 'somme' => 50]);
        DB::table('item_ventes')->insert(['uid' => 'i1', 'label' => 'Crêpe', 'value' => '200', 'prix' => '2']);
        DB::table('donations')->insert(['amount' => 300]);
        DB::table('historique_admin')->insert(['uid' => 'h1', 'admin_nom' => 'Ada', 'action' => 'x', 'description' => 'x']);
        CodesAdmin::generer(2);

        $this->artisan('telethon:vider')->expectsConfirmation('Tout effacer sauf les équipes et les comptes spéciaux ?', 'yes')->assertSuccessful();

        foreach (['points_telethon', 'goals', 'item_ventes', 'donations', 'historique_admin', 'codes_admin', 'roles'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }
        $this->assertSame(4, DB::table('teams')->count());
        $this->assertSame(5, User::count());
        $this->assertSame(5, User::where('compte_special', true)->count());
    }

    public function test_ne_fait_rien_sans_confirmation(): void
    {
        $participant = User::factory()->create();

        $this->artisan('telethon:vider')->expectsConfirmation('Tout effacer sauf les équipes et les comptes spéciaux ?', 'no')->assertFailed();

        $this->assertModelExists($participant);
    }
}
