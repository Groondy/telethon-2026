<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonAccueilTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin(['team_uid' => 'e1']);

        // L'admin a beaucoup de points : il ne doit pourtant apparaître dans aucun classement
        DB::table('points_telethon')->insert([
            'uid' => (string) Str::uuid(), 'user_uid' => $this->admin->uid, 'nb_points' => 9999, 'justificatif' => '',
        ]);
        User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => 'e2']);
    }

    public function test_un_visiteur_est_invite_a_s_inscrire(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="' . route('inscription') . '"', false)
            ->assertSee("Je m'inscris", false)
            ->assertSee('Espace organisateurs')
            ->assertDontSee('Se Connecter');
    }

    public function test_les_admins_ne_sont_pas_dans_les_classements(): void
    {
        $this->get('/')->assertSee('Victor')->assertDontSee('Ada');

        // L'écran télé s'ouvre avec sa clé secrète, sans connexion ; son top 10 ignore les participants à 0 point
        config(['telethon.tele_cle' => 'cle-secrete']);
        DB::table('points_telethon')->insert([
            'uid' => (string) Str::uuid(), 'user_uid' => User::where('prenom', 'Victor')->value('uid'), 'nb_points' => 10, 'justificatif' => '',
        ]);
        $this->get('/telethon/tele?cle=cle-secrete')
            ->assertOk()
            ->assertSee('Victor')
            ->assertDontSee('Ada');
    }

    public function test_un_admin_connecte_voit_l_accueil_et_le_lien_admin(): void
    {
        $this->actingAs($this->admin)->get('/')
            ->assertOk()
            ->assertSee('/telethon/dashboard', false)
            ->assertSee('Se Déconnecter')
            ->assertSee('ENSEMBLE,', false); // le bloc du haut est affiché pour tous
    }

    public function test_la_mise_en_page_commune_propose_l_inscription(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee("Je m'inscris", false)
            ->assertSee('Espace organisateurs');
    }
}
