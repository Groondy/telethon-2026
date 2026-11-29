<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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

    public function test_l_accueil_affiche_le_total_et_les_objectifs_de_dons(): void
    {
        // Victor rapporte 150 € (15 000 points) ; les points de l'admin ne comptent pas
        DB::table('points_telethon')->insert([
            'uid' => (string) Str::uuid(), 'user_uid' => User::where('prenom', 'Victor')->value('uid'), 'nb_points' => 15000, 'justificatif' => '',
        ]);
        Goal::create(['title' => 'Gâteau géant', 'somme' => 100]);
        Goal::create(['title' => 'Course en pyjama', 'somme' => 200]);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="#objectifs"', false)
            ->assertSee('150 €')
            ->assertSeeText('Plus que 50 € avant : Course en pyjama')
            ->assertSeeInOrder(['Gâteau géant', 'Course en pyjama'])
            ->assertSee('class="goal-item reached"', false)
            ->assertSee('style="width: 50%"', false); // à mi-chemin entre 100 € et 200 €
    }

    public function test_bandeau_flash_et_barres_des_equipes(): void
    {
        $lea = User::factory()->create(['prenom' => 'Léa', 'nom' => 'Roux', 'team_uid' => 'e3']);
        DB::table('points_telethon')->insert([
            ['uid' => (string) Str::uuid(), 'user_uid' => User::where('prenom', 'Victor')->value('uid'), 'nb_points' => 20000, 'justificatif' => ''],
            ['uid' => (string) Str::uuid(), 'user_uid' => $lea->uid, 'nb_points' => 10000, 'justificatif' => ''],
        ]);
        Goal::create(['title' => 'Course en pyjama', 'somme' => 500]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('300 € DÉJÀ COLLECTÉS POUR LA RECHERCHE')
            ->assertSeeText('PLUS QUE 200 € AVANT : COURSE EN PYJAMA')
            // Barres proportionnelles à l'équipe en tête, dans l'ordre du classement
            ->assertSeeInOrder(['Nabilla', 'style="width: 100%"', 'Père Fouras', 'style="width: 50%"'], false);
    }

    public function test_sans_objectif_la_section_est_masquee(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="objectifs"', false)->assertDontSee('href="#objectifs"', false);
    }

    public function test_message_quand_tous_les_objectifs_sont_atteints(): void
    {
        DB::table('points_telethon')->insert([
            'uid' => (string) Str::uuid(), 'user_uid' => User::where('prenom', 'Victor')->value('uid'), 'nb_points' => 1050, 'justificatif' => '',
        ]);
        Goal::create(['title' => 'Petit objectif', 'somme' => 10]);

        $this->get('/')->assertSee('10,50 €')->assertSee('Tous les objectifs sont atteints');
    }

    public function test_le_programme_affiche_les_7_jours_sans_jour_j_avant_l_evenement(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-29 12:00', 'Europe/Paris'));

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Jeudi', '03', 'Vendredi', '04', 'Samedi', 'Dimanche', 'Lundi', 'Mardi', 'Mercredi', '09'])
            ->assertSee('Grande finale')
            ->assertDontSee('jour aujourdhui', false)
            ->assertDontSee('jour passe', false);
    }

    public function test_le_programme_met_en_avant_le_jour_en_cours(): void
    {
        // Samedi 5 à 0h30 à Paris (vendredi soir en UTC) : c'est bien samedi qui est mis en avant
        Carbon::setTestNow(Carbon::parse('2026-12-05 00:30', 'Europe/Paris'));

        $reponse = $this->get('/')->assertOk();
        $html = $reponse->getContent();

        $this->assertSame(2, substr_count($html, 'jour passe'));
        $this->assertSame(1, substr_count($html, 'jour aujourdhui'));
        $reponse->assertSeeInOrder(['jour aujourdhui', 'Samedi'], false);
    }

    public function test_la_mise_en_page_commune_propose_l_inscription(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee("Je m'inscris", false)
            ->assertSee('Espace organisateurs');
    }
}
