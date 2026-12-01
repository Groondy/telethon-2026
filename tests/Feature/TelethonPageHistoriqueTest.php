<?php

namespace Tests\Feature;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonPageHistoriqueTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $ada;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ada = $this->creerAdmin();
        $this->bob = $this->creerAdmin(['prenom' => 'Bob', 'nom' => 'Bénévole']);
    }

    private function ligne(User $admin, string $description, string $quandUtc): void
    {
        $this->travelTo($quandUtc);
        HistoriqueAdmin::create([
            'admin_uid' => $admin->uid, 'admin_nom' => $admin->prenom . ' ' . $admin->nom,
            'action' => 'points.ajout', 'description' => $description,
        ]);
        $this->travelBack();
    }

    public function test_les_lignes_du_plus_recent_au_plus_ancien_en_heure_de_paris(): void
    {
        $this->ligne($this->ada, 'Première action', '2026-12-05 19:30:00');
        $this->ligne($this->bob, 'Deuxième action', '2026-12-05 19:45:00');

        $this->actingAs($this->ada)->get('/telethon/historique')
            ->assertOk()
            ->assertSeeInOrder(['Deuxième action', 'Première action'])
            ->assertSee('05/12 20:30') // 19 h 30 UTC = 20 h 30 à Paris en décembre
            ->assertSee('Points')
            ->assertSee('Bob Bénévole');
    }

    public function test_filtre_par_admin(): void
    {
        $this->ligne($this->ada, 'Action de Ada', '2026-12-05 19:30:00');
        $this->ligne($this->bob, 'Action de Bob', '2026-12-05 19:45:00');

        $this->actingAs($this->ada)->get('/telethon/historique?admin=' . $this->bob->uid)
            ->assertOk()
            ->assertSee('Action de Bob')
            ->assertDontSee('Action de Ada');
    }

    public function test_filtre_inconnu_donne_une_page_vide(): void
    {
        $this->ligne($this->ada, 'Action de Ada', '2026-12-05 19:30:00');

        $this->actingAs($this->ada)->get('/telethon/historique?admin=nimporte%27quoi')
            ->assertOk()
            ->assertSee('Aucune action enregistrée.')
            ->assertDontSee('Action de Ada');
    }

    public function test_reservee_aux_admins(): void
    {
        $this->get('/telethon/historique')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/telethon/historique')->assertNotFound();
    }

    public function test_lien_depuis_le_dashboard(): void
    {
        $this->actingAs($this->ada)->get('/telethon/dashboard')
            ->assertOk()
            ->assertSee(route('telethon.historique'));
    }
}
