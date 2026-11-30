<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TelethonSuppressionParticipantTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $participant;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('teams')->insert(['uid' => 'e1', 'label' => 'Etchebest', 'couleur' => '#ff815a']);

        // Admin = organisateur de l'entité "telethon"
        DB::table('entites')->insert(['uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true]);
        $this->admin = User::factory()->create(['nom' => 'Admin']);
        $role = (string) Str::uuid();
        DB::table('roles_list')->insert(['uid' => $role, 'name' => 'orga', 'ordre' => 0]);
        DB::table('roles')->insert(['entite_uid' => 'telethon', 'user_uid' => $this->admin->uid, 'role_uid' => $role]);

        $this->participant = User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages']);
        DB::table('points_telethon')->insert([
            'uid' => (string) Str::uuid(), 'user_uid' => $this->participant->uid, 'nb_points' => 50, 'justificatif' => 'test',
        ]);
    }

    private function supprimer(User $auteur, User $cible, array $donnees = ['confirmation' => 'SUPPRIMER'])
    {
        return $this->actingAs($auteur)
            ->from(route('telethon.dashboard'))
            ->delete(route('users.destroy', $cible->uid), $donnees);
    }

    public function test_le_dashboard_affiche_le_bouton_supprimer(): void
    {
        $this->actingAs($this->admin)
            ->get(route('telethon.dashboard'))
            ->assertOk()
            ->assertSee('open-suppression', false)
            ->assertSee('suppression-dialog', false);
    }

    public function test_un_admin_supprime_un_participant_et_ses_points(): void
    {
        $this->supprimer($this->admin, $this->participant)
            ->assertRedirect(route('telethon.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['uid' => $this->participant->uid]);
        $this->assertDatabaseMissing('points_telethon', ['user_uid' => $this->participant->uid]);
    }

    public function test_sans_le_mot_de_confirmation_rien_n_est_supprime(): void
    {
        $this->supprimer($this->admin, $this->participant, ['confirmation' => 'oui'])
            ->assertRedirect(route('telethon.dashboard'))
            ->assertSessionHasErrors('confirmation', null, 'suppression');

        $this->supprimer($this->admin, $this->participant, []);

        $this->assertDatabaseHas('users', ['uid' => $this->participant->uid]);
    }

    public function test_un_admin_ne_peut_pas_etre_supprime_depuis_le_dashboard(): void
    {
        $this->supprimer($this->admin, $this->admin)->assertNotFound();

        $this->assertDatabaseHas('users', ['uid' => $this->admin->uid]);
    }

    public function test_un_participant_ne_peut_pas_supprimer(): void
    {
        $autre = User::factory()->create();

        $this->supprimer($autre, $this->participant)->assertNotFound();

        $this->assertDatabaseHas('users', ['uid' => $this->participant->uid]);
    }
}
