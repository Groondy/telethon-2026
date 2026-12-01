<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\points_telethon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonPointsParticipantTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    public function test_la_page_modifier_liste_les_points_et_leur_auteur(): void
    {
        $this->creerEquipes();
        $admin = $this->creerAdmin();
        $lea = User::factory()->create(['prenom' => 'Léa', 'nom' => 'Martin', 'team_uid' => 'e1']);

        $this->travelTo('2026-12-05 18:00:00');
        points_telethon::create(['user_uid' => $lea->uid, 'nb_points' => 40, 'justificatif' => 'Ancien ajout', 'payant' => false]);
        $this->travelTo('2026-12-05 19:30:00');
        points_telethon::create(['user_uid' => $lea->uid, 'nb_points' => 150, 'justificatif' => 'Crêpe', 'payant' => true, 'admin_uid' => $admin->uid]);
        $this->travelBack();

        $this->actingAs($admin)->get(route('users.edit', $lea))
            ->assertOk()
            ->assertSeeInOrder(['Points', '05/12 20:30', 'Crêpe', 'Ada Admin', '05/12 19:00', 'Ancien ajout', 'inconnu']);
    }

    public function test_aucun_point(): void
    {
        $this->creerEquipes();
        $admin = $this->creerAdmin();
        $lea = User::factory()->create(['team_uid' => 'e1']);

        $this->actingAs($admin)->get(route('users.edit', $lea))
            ->assertOk()
            ->assertSee('Aucun point pour le moment.');
    }
}
