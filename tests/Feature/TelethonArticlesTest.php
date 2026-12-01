<?php

namespace Tests\Feature;

use App\Models\Item_ventes;
use App\Models\User;
use App\Support\AffichageTele;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

// Articles vendus et activités, gérés depuis le dashboard.
// Article payant : points = prix × 100 (100 points = 1 €). Prix 0 = activité, points saisis.
class TelethonArticlesTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
    }

    public function test_le_dashboard_liste_les_articles(): void
    {
        Item_ventes::create(['label' => 'Affiche', 'value' => '100', 'prix' => '1']);

        $this->actingAs($this->admin)->get('/telethon/dashboard')
            ->assertOk()
            ->assertSee('Articles et activités')
            ->assertSee('value="Affiche"', false);
    }

    public function test_un_article_payant_prend_prix_fois_100_points(): void
    {
        $this->actingAs($this->admin)
            ->post(route('articles.store'), ['nom' => 'Affiche', 'prix' => '2.5', 'points' => '7'])
            ->assertRedirect(route('telethon.dashboard') . '#articles')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('item_ventes', ['label' => 'Affiche', 'prix' => '2.5', 'value' => '250']);
    }

    public function test_une_activite_garde_ses_points(): void
    {
        $this->actingAs($this->admin)
            ->post(route('articles.store'), ['nom' => 'Tournoi', 'prix' => '0', 'points' => '300'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('item_ventes', ['label' => 'Tournoi', 'prix' => '0', 'value' => '300']);
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin)->from('/telethon/dashboard')
            ->post(route('articles.store'), ['nom' => '', 'prix' => '-1'])
            ->assertSessionHasErrorsIn('articles', ['nom', 'prix']);

        // Activité sans points
        $this->actingAs($this->admin)->from('/telethon/dashboard')
            ->post(route('articles.store'), ['nom' => 'Tournoi', 'prix' => '0', 'points' => ''])
            ->assertSessionHasErrorsIn('articles', ['points']);

        // Plus de deux décimales
        $this->actingAs($this->admin)->from('/telethon/dashboard')
            ->post(route('articles.store'), ['nom' => 'Affiche', 'prix' => '1.234'])
            ->assertSessionHasErrorsIn('articles', ['prix']);

        $this->assertSame(0, Item_ventes::count());
    }

    public function test_modifier_un_article_ne_change_pas_les_points_ni_l_argent_deja_gagnes(): void
    {
        $affiche = Item_ventes::create(['label' => 'Affiche', 'value' => '100', 'prix' => '1']);
        $a = User::factory()->create(['team_uid' => 'e1']);

        $this->actingAs($this->admin)->post(route('users.addPoints', $a->uid), ['item' => $affiche->uid]);

        $this->actingAs($this->admin)
            ->post(route('articles.update', $affiche), ['nom' => 'Grande affiche', 'prix' => '2'])
            ->assertRedirect(route('telethon.dashboard') . '#articles');

        $this->assertSame(['Grande affiche', '200', '2'], [$affiche->fresh()->label, $affiche->fresh()->value, $affiche->fresh()->prix]);
        $this->assertSame(100, (int) DB::table('points_telethon')->where('user_uid', $a->uid)->sum('nb_points'));
        $this->assertSame(1.0, AffichageTele::totalEuros());

        // Les ajouts suivants prennent le nouveau prix
        $this->actingAs($this->admin)->post(route('users.addPoints', $a->uid), ['item' => $affiche->uid]);
        $this->assertSame(3.0, AffichageTele::totalEuros());
    }

    public function test_supprimer_un_article_ne_change_pas_les_points_ni_l_argent_deja_gagnes(): void
    {
        $affiche = Item_ventes::create(['label' => 'Affiche', 'value' => '100', 'prix' => '1']);
        $a = User::factory()->create(['team_uid' => 'e1']);

        $this->actingAs($this->admin)->post(route('users.addPoints', $a->uid), ['item' => $affiche->uid]);

        $this->actingAs($this->admin)->delete(route('articles.destroy', $affiche))
            ->assertRedirect(route('telethon.dashboard') . '#articles');

        $this->assertModelMissing($affiche);
        $this->assertSame(100, (int) DB::table('points_telethon')->where('user_uid', $a->uid)->sum('nb_points'));
        $this->assertSame(1.0, AffichageTele::totalEuros());
    }

    public function test_un_participant_ou_un_visiteur_est_refuse(): void
    {
        $affiche = Item_ventes::create(['label' => 'Affiche', 'value' => '100', 'prix' => '1']);
        $participant = User::factory()->create();
        $donnees = ['nom' => 'X', 'prix' => '1'];

        $this->actingAs($participant)->post(route('articles.store'), $donnees)->assertNotFound();
        $this->actingAs($participant)->post(route('articles.update', $affiche), $donnees)->assertNotFound();
        $this->actingAs($participant)->delete(route('articles.destroy', $affiche))->assertNotFound();

        auth()->logout();
        $this->post(route('articles.store'), $donnees)->assertForbidden();

        $this->assertSame(['Affiche'], Item_ventes::pluck('label')->all());
    }
}
