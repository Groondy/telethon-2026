<?php

namespace Tests\Feature;

use App\Models\points_telethon;
use App\Models\User;
use App\Support\ComptesSpeciaux;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

/**
 * Comptes spéciaux : « Téléthon » (hors équipe, événements hors campus) et un compte par équipe
 * (récompenses de groupe). Leurs points et leur argent comptent, mais ils ne sont pas classés.
 */
class TelethonComptesSpeciauxTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        ComptesSpeciaux::creer();
        $this->admin = $this->creerAdmin();
        config(['telethon.tele_cle' => 'cle-secrete']);
    }

    private function special(string $prenom, string $nom = ''): User
    {
        return User::where('compte_special', true)->where('prenom', $prenom)->where('nom', $nom)->firstOrFail();
    }

    private function points(User $user, int $nb, bool $payant = true): void
    {
        points_telethon::create(['user_uid' => $user->uid, 'nb_points' => $nb, 'justificatif' => '', 'payant' => $payant]);
    }

    public function test_un_compte_telethon_sans_equipe_et_un_compte_par_equipe(): void
    {
        $this->assertSame(5, User::where('compte_special', true)->count());
        $this->assertNull($this->special('Téléthon')->team_uid);
        $this->assertSame('e4', $this->special('Équipe', 'Lepers')->team_uid);

        ComptesSpeciaux::creer(); // relançable sans doublon
        $this->assertSame(5, User::where('compte_special', true)->count());
    }

    public function test_sans_equipe_aucun_compte_n_est_cree(): void
    {
        User::query()->delete();
        \DB::table('teams')->delete();
        ComptesSpeciaux::creer();
        $this->assertSame(0, User::count());
    }

    public function test_leurs_points_comptent_pour_la_cagnotte_et_l_equipe_sans_etre_classes(): void
    {
        $joueur = User::factory()->create(['prenom' => 'Paul', 'nom' => 'Petit', 'team_uid' => 'e4']);
        $this->points($joueur, 100);
        $this->points($this->special('Téléthon'), 5000);
        $this->points($this->special('Équipe', 'Lepers'), 800, payant: false);

        $donnees = $this->getJson('/telethon/tele/donnees?cle=cle-secrete')->assertOk()->json();

        $this->assertEquals(51, $donnees['total_euros']);
        $lepers = collect($donnees['equipes'])->firstWhere('label', 'Lepers');
        $this->assertSame(900, $lepers['points']);
        $this->assertSame(['Paul P.'], array_column($donnees['top10'], 'nom'));
        // Le bandeau les montre, avec leur nom entier
        $this->assertEqualsCanonicalizing(['Paul P.', 'Téléthon', 'Équipe Lepers'], array_column($donnees['derniers_points'], 'nom'));

        $joueurs = $this->get('/')->assertOk()->viewData('players');
        $this->assertSame(['Paul'], $joueurs->pluck('prenom')->all());
    }

    public function test_le_dashboard_les_affiche_en_premier(): void
    {
        User::factory()->create(['prenom' => 'Aaron', 'nom' => 'Abel', 'team_uid' => 'e1']);

        $users = $this->actingAs($this->admin)->get('/telethon/dashboard')->assertOk()
            ->assertSee('Compte spécial')->viewData('users');

        $this->assertSame(
            ['Téléthon', 'Équipe', 'Équipe', 'Équipe', 'Équipe', 'Aaron'],
            $users->pluck('prenom')->all()
        );
    }

    public function test_ils_ne_peuvent_etre_ni_supprimes_ni_modifies(): void
    {
        $telethon = $this->special('Téléthon');

        $this->actingAs($this->admin)
            ->delete('/users/' . $telethon->uid, ['confirmation' => 'SUPPRIMER'])
            ->assertSessionHas('error');
        $this->actingAs($this->admin)
            ->post('/users/' . $telethon->uid . '/update', ['prenom' => 'Autre', 'nom' => 'Nom', 'team_uid' => 'e1'])
            ->assertSessionHas('error');

        $telethon->refresh();
        $this->assertSame('Téléthon', $telethon->prenom);
        $this->assertNull($telethon->team_uid);

        // La page Modifier montre ses points mais pas le formulaire
        $this->actingAs($this->admin)->get('/users/' . $telethon->uid . '/edit')->assertOk()
            ->assertDontSee('ENREGISTRER')->assertSee('Compte spécial');
    }

    public function test_on_peut_leur_ajouter_des_points(): void
    {
        $this->actingAs($this->admin)
            ->post('/users/' . $this->special('Téléthon')->uid . '/add-points', ['points' => 2000, 'payant' => '1'])
            ->assertRedirect();

        $this->assertSame(2000, (int) $this->special('Téléthon')->pointsTelethon()->sum('nb_points'));
    }
}
