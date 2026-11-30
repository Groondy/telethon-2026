<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AffichageTele;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

// Seuls les points payants (achats, dons) comptent dans le total en euros : 100 points = 1 €.
// Les activités rapportent des points pour les classements, sans argent.
class TelethonPointsPayantsTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;
    private User $participant;
    private string $crepe;
    private string $tournoi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
        $this->participant = User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => 'e1']);

        $this->crepe = (string) Str::uuid();
        $this->tournoi = (string) Str::uuid();
        DB::table('item_ventes')->insert([
            ['uid' => $this->crepe, 'label' => 'Crêpe', 'value' => '200', 'prix' => '2'],
            ['uid' => $this->tournoi, 'label' => 'Tournoi', 'value' => '300', 'prix' => '0'],
        ]);
    }

    private function ajouter(array $donnees)
    {
        return $this->actingAs($this->admin)
            ->from('/telethon/dashboard')
            ->post(route('users.addPoints', $this->participant->uid), $donnees);
    }

    private function points(): int
    {
        return (int) DB::table('points_telethon')->where('user_uid', $this->participant->uid)->sum('nb_points');
    }

    public function test_un_article_payant_ajoute_points_et_argent(): void
    {
        $this->ajouter(['item' => $this->crepe])->assertRedirect('/telethon/dashboard')->assertSessionHas('success');

        $this->assertSame(200, $this->points());
        $this->assertSame(2.0, AffichageTele::totalEuros());
        $this->assertDatabaseHas('points_telethon', ['user_uid' => $this->participant->uid, 'justificatif' => 'Crêpe', 'payant' => true]);
    }

    public function test_une_activite_ajoute_des_points_sans_argent(): void
    {
        $this->ajouter(['item' => $this->tournoi])->assertSessionHas('success');

        $this->assertSame(300, $this->points());
        $this->assertSame(0.0, AffichageTele::totalEuros());
    }

    public function test_un_ajout_manuel_n_est_pas_payant_par_defaut(): void
    {
        $this->ajouter(['points' => 500]);

        $this->assertSame(500, $this->points());
        $this->assertSame(0.0, AffichageTele::totalEuros());
    }

    public function test_un_ajout_manuel_coche_paye_compte_en_euros(): void
    {
        $this->ajouter(['points' => 500, 'payant' => '1']);

        $this->assertSame(5.0, AffichageTele::totalEuros());
    }

    public function test_les_points_comptent_dans_les_classements_mais_seul_l_argent_dans_le_total_tele(): void
    {
        $this->ajouter(['item' => $this->crepe]);
        $this->ajouter(['item' => $this->tournoi]);

        config(['telethon.tele_cle' => 'cle']);
        $d = $this->getJson('/telethon/tele/donnees?cle=cle')->assertOk()->json();

        $this->assertSame(2.0, (float) $d['total_euros']);
        $this->assertSame(500, $d['top10'][0]['points']);
        $this->assertSame(500, collect($d['equipes'])->firstWhere('uid', 'e1')['points']);
    }

    public function test_les_objectifs_de_l_accueil_suivent_l_argent(): void
    {
        DB::table('goals')->insert(['title' => 'Rasage', 'somme' => 3]);
        $this->ajouter(['item' => $this->crepe]);  // 2 €
        $this->ajouter(['item' => $this->tournoi]); // 0 €, 300 points

        $this->get('/')->assertOk()->assertSee('Plus que <strong>1 €</strong>', false);
    }

    public function test_article_inconnu_ou_rien_envoye(): void
    {
        $this->ajouter(['item' => 'inconnu'])->assertSessionHasErrors('item');
        $this->ajouter([])->assertSessionHasErrors('points');

        $this->assertSame(0, $this->points());
    }

    public function test_le_cadre_propose_la_case_paye_decochee_et_distingue_les_activites(): void
    {
        $html = $this->actingAs($this->admin)->get('/telethon/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<input type="checkbox" name="payant" value="1"(?![^>]*checked)[^>]*>/', $html);
        $this->assertStringContainsString('name="item" value="' . $this->crepe . '"', $html);
        $this->assertStringContainsString('2 €', $html);
        $this->assertStringContainsString('Activité', $html);
    }
}
