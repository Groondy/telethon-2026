<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonAjoutMembreTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
    }

    private function ajouter(User $auteur, array $donnees)
    {
        return $this->actingAs($auteur)
            ->from('/telethon/dashboard?search=x')
            ->post(route('membres.store'), $donnees);
    }

    public function test_le_dashboard_n_affiche_pas_les_admins(): void
    {
        User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages']);

        $this->actingAs($this->admin)->get('/telethon/dashboard')
            ->assertOk()
            ->assertSee('Victor')
            ->assertDontSee('data-nom="Ada Admin"', false);
    }

    public function test_le_telephone_est_affiche_et_cherchable(): void
    {
        User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages', 'num_tel' => '0612345678']);
        User::factory()->create(['prenom' => 'Océane', 'nom' => 'Becker', 'num_tel' => '0798765432']);

        $this->actingAs($this->admin)->get('/telethon/dashboard')->assertSee('06 12 34 56 78');

        // Review Focus 3 : recherche avec un numéro formaté
        $this->actingAs($this->admin)->get('/telethon/dashboard?search=06 12')
            ->assertSee('Victor')
            ->assertDontSee('Becker');
    }

    public function test_un_admin_ajoute_un_membre(): void
    {
        $this->ajouter($this->admin, ['prenom' => 'Jules', 'nom' => 'Robert', 'num_tel' => '06 11 22 33 44'])
            ->assertRedirect('/telethon/dashboard?search=x')
            ->assertSessionHas('success');

        $membre = User::where('num_tel', '0611223344')->firstOrFail();
        $this->assertNotNull($membre->team_uid);
        $this->assertNull($membre->email);
        $this->assertStringContainsString($membre->team->label, session('success'));
    }

    public function test_les_erreurs_vont_dans_le_sac_ajout_et_rouvrent_le_cadre(): void
    {
        $this->ajouter($this->admin, ['prenom' => '', 'nom' => 'Robert', 'num_tel' => '12'])
            ->assertSessionHasErrors(['prenom', 'num_tel'], null, 'ajout');

        // Comme un navigateur : on suit la redirection vers le dashboard, le cadre doit se rouvrir avec la saisie
        // (assertSessionHasErrors fait vieillir le flash : on refait donc l'envoi dans une requête à part)
        $this->actingAs($this->admin)
            ->from('/telethon/dashboard')
            ->followingRedirects()
            ->post(route('membres.store'), ['prenom' => '', 'nom' => 'Robert', 'num_tel' => '12'])
            ->assertSee('data-ouvrir="1"', false)
            ->assertSee('value="Robert"', false);
    }

    public function test_un_participant_ne_peut_pas_ajouter(): void
    {
        $participant = User::factory()->create();

        $this->ajouter($participant, ['prenom' => 'Jules', 'nom' => 'Robert', 'num_tel' => '0611223344'])
            ->assertNotFound();

        $this->assertFalse(User::where('num_tel', '0611223344')->exists());
    }
}
