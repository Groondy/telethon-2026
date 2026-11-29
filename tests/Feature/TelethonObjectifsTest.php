<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonObjectifsTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
    }

    public function test_le_dashboard_liste_les_objectifs_par_montant(): void
    {
        Goal::create(['title' => 'Nuit blanche', 'somme' => 3000]);
        Goal::create(['title' => 'Karaoké', 'somme' => 1000]);

        $this->actingAs($this->admin)->get('/telethon/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Objectifs', 'Karaoké', 'Nuit blanche']);
    }

    public function test_un_admin_ajoute_un_objectif(): void
    {
        $this->actingAs($this->admin)
            ->post(route('objectifs.store'), ['titre' => 'Rasage de Baptiste', 'somme' => 1500])
            ->assertRedirect(route('telethon.dashboard') . '#objectifs')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('goals', ['title' => 'Rasage de Baptiste', 'somme' => 1500]);
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin)->from('/telethon/dashboard')
            ->post(route('objectifs.store'), ['titre' => '', 'somme' => 0])
            ->assertSessionHasErrorsIn('objectifs', ['titre', 'somme']);

        $this->actingAs($this->admin)->from('/telethon/dashboard')
            ->post(route('objectifs.store'), ['titre' => str_repeat('a', 101), 'somme' => 12.5])
            ->assertSessionHasErrorsIn('objectifs', ['titre', 'somme']);

        $this->assertSame(0, Goal::count());
    }

    public function test_un_admin_modifie_un_objectif(): void
    {
        $goal = Goal::create(['title' => 'Karaoké', 'somme' => 1000]);

        $this->actingAs($this->admin)
            ->post(route('objectifs.update', $goal), ['titre' => 'Karaoké géant', 'somme' => 1200])
            ->assertRedirect(route('telethon.dashboard') . '#objectifs');

        $this->assertSame(['Karaoké géant', 1200], [$goal->fresh()->title, (int) $goal->fresh()->somme]);
    }

    public function test_un_admin_supprime_un_objectif(): void
    {
        $goal = Goal::create(['title' => 'Karaoké', 'somme' => 1000]);

        $this->actingAs($this->admin)->delete(route('objectifs.destroy', $goal))
            ->assertRedirect(route('telethon.dashboard') . '#objectifs');

        $this->assertModelMissing($goal);
    }

    public function test_un_participant_ou_un_visiteur_est_refuse(): void
    {
        $goal = Goal::create(['title' => 'Karaoké', 'somme' => 1000]);
        $participant = User::factory()->create();

        $this->actingAs($participant)->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->actingAs($participant)->post(route('objectifs.update', $goal), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->actingAs($participant)->delete(route('objectifs.destroy', $goal))->assertNotFound();

        auth()->logout();
        $this->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertForbidden();

        $this->assertSame(['Karaoké'], Goal::pluck('title')->all());
    }
}
