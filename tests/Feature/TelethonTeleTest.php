<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\points_telethon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonTeleTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        config(['telethon.tele_cle' => 'cle-secrete']);
    }

    private function participant(string $prenom, string $nom, string $equipe, int ...$points): User
    {
        $user = User::factory()->create(['prenom' => $prenom, 'nom' => $nom, 'team_uid' => $equipe]);
        foreach ($points as $nb) {
            points_telethon::create(['user_uid' => $user->uid, 'nb_points' => $nb, 'justificatif' => '']);
        }
        return $user;
    }

    private function donnees(): array
    {
        return $this->getJson('/telethon/tele/donnees?cle=cle-secrete')->assertOk()->json();
    }

    // ---------- Clé ----------

    public function test_sans_cle_ou_mauvaise_cle_404(): void
    {
        $this->get('/telethon/tele/donnees')->assertNotFound();
        $this->get('/telethon/tele/donnees?cle=fausse')->assertNotFound();
        $this->get('/telethon/tele/donnees?cle[]=cle-secrete')->assertNotFound(); // Review Focus 5
    }

    public function test_cle_non_configuree_404_meme_avec_cle_vide(): void
    {
        config(['telethon.tele_cle' => '']);
        $this->get('/telethon/tele/donnees?cle=')->assertNotFound();
    }

    public function test_bonne_cle_sans_connexion(): void
    {
        $this->getJson('/telethon/tele/donnees?cle=cle-secrete')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonStructure(['total_euros', 'equipes', 'top10', 'objectif_atteint', 'objectifs_suivants', 'derniers_points']);
    }

    // ---------- Total et équipes ----------

    public function test_total_et_equipes_sans_les_admins(): void
    {
        $this->participant('Victor', 'Pages', 'e3', 9800, 200);
        $this->participant('Inès', 'Benali', 'e1', 8250);
        $admin = $this->creerAdmin(['team_uid' => 'e3']); // Review Focus 1
        points_telethon::create(['user_uid' => $admin->uid, 'nb_points' => 5000, 'justificatif' => '']);

        $d = $this->donnees();

        $this->assertSame(182.5, $d['total_euros']);
        $this->assertSame(['e3', 'e1', 'e4', 'e2'], array_column($d['equipes'], 'uid')); // 0 point : Lepers avant Nabilla
        $this->assertSame([10000, 8250, 0, 0], array_column($d['equipes'], 'points'));
        $this->assertSame('#70c247', $d['equipes'][0]['couleur']);
        $this->assertNotContains($admin->uid, array_column($d['top10'], 'uid'));
    }

    public function test_points_negatifs(): void // Review Focus 2
    {
        $this->participant('Victor', 'Pages', 'e3', 500, -200);

        $d = $this->donnees();

        $this->assertSame(3.0, (float) $d['total_euros']);
        $this->assertSame([500], array_column($d['derniers_points'], 'points'));
    }

    // ---------- Top 10 ----------

    public function test_top10_trie_limite_et_nom_court(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->participant("P$i", "Nom$i", 'e1', $i * 100);
        }
        $this->participant('Chloé', 'émond', 'e2', 5000);
        $this->participant('Zéro', 'Point', 'e4');

        $top = $this->donnees()['top10'];

        $this->assertCount(10, $top);
        $this->assertSame('Chloé É.', $top[0]['nom']);
        $this->assertSame('Nabilla', $top[0]['equipe']);
        $this->assertSame('#ef6bbf', $top[0]['couleur']);
        $this->assertSame('P12 N.', $top[1]['nom']);
        $this->assertNotContains('Zéro P.', array_column($top, 'nom'));
    }

    public function test_top10_egalite_triee_par_nom(): void
    {
        $this->participant('Anne', 'Zola', 'e1', 300);
        $this->participant('Bob', 'Arnaud', 'e2', 300);

        $this->assertSame(['Bob A.', 'Anne Z.'], array_column($this->donnees()['top10'], 'nom'));
    }

    // ---------- Objectifs ----------

    public function test_objectifs_atteint_et_suivants(): void
    {
        foreach ([1000, 1500, 2000, 3000, 5000] as $somme) {
            Goal::create(['title' => "Objectif $somme", 'somme' => $somme]);
        }
        $this->participant('Victor', 'Pages', 'e3', 150000); // 1 500 € pile : 1 500 est atteint

        $d = $this->donnees();

        $this->assertSame('Objectif 1500', $d['objectif_atteint']['titre']);
        $this->assertSame(1500, $d['objectif_atteint']['somme']);
        $this->assertSame([2000, 3000, 5000], array_column($d['objectifs_suivants'], 'somme'));
    }

    public function test_sans_objectif(): void // Review Focus 3
    {
        $d = $this->donnees();

        $this->assertNull($d['objectif_atteint']);
        $this->assertSame([], $d['objectifs_suivants']);
    }

    // ---------- Derniers points ----------

    public function test_cinq_derniers_ajouts_positifs_de_participants(): void
    {
        $victor = $this->participant('Victor', 'Pages', 'e3');
        $admin = $this->creerAdmin();
        foreach ([10, 20, -5, 30, 40, 50, 60] as $i => $nb) {
            $this->travelTo(now()->addMinutes($i + 1));
            points_telethon::create(['user_uid' => $victor->uid, 'nb_points' => $nb, 'justificatif' => '']);
        }
        $this->travelTo(now()->addMinutes(10));
        points_telethon::create(['user_uid' => $admin->uid, 'nb_points' => 999, 'justificatif' => '']);

        $derniers = $this->donnees()['derniers_points'];

        $this->assertSame([60, 50, 40, 30, 20], array_column($derniers, 'points'));
        $this->assertSame(['nom' => 'Victor P.', 'equipe' => 'Père Fouras', 'points' => 60], $derniers[0]);
    }

    // ---------- Page ----------

    public function test_page_404_sans_la_bonne_cle(): void
    {
        $this->get('/telethon/tele')->assertNotFound();
        $this->get('/telethon/tele?cle=fausse')->assertNotFound();
    }

    public function test_page_sans_connexion_avec_donnees_et_url(): void
    {
        $this->participant('Victor', 'Pages', 'e3', 900);

        $this->get('/telethon/tele?cle=cle-secrete')
            ->assertOk()
            ->assertSee('id="tele-donnees"', false)
            ->assertSee('Victor P.')
            ->assertSee(route('tele.donnees', ['cle' => 'cle-secrete']), false)
            ->assertSee('EN DIRECT');
    }

    public function test_page_sans_objectif(): void // Review Focus 3
    {
        $this->get('/telethon/tele?cle=cle-secrete')->assertOk();
    }

    public function test_pas_d_injection_par_un_titre(): void // Review Focus 4
    {
        Goal::create(['title' => '</script><script>alert(1)</script>', 'somme' => 10]);

        $this->get('/telethon/tele?cle=cle-secrete')
            ->assertOk()
            ->assertDontSee('<script>alert(1)', false);
    }

    public function test_le_dashboard_donne_le_lien_avec_la_cle(): void
    {
        $this->actingAs($this->creerAdmin())->get('/telethon/dashboard')
            ->assertSee('/telethon/tele?cle=cle-secrete', false);
    }
}
