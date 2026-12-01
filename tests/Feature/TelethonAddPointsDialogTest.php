<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TelethonAddPointsDialogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $participant;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('item_ventes')->insert([
            ['uid' => (string) Str::uuid(), 'label' => 'Crêpe', 'value' => '150', 'prix' => '2'],
            ['uid' => (string) Str::uuid(), 'label' => 'Gaufre', 'value' => '100', 'prix' => '2'],
        ]);

        // Admin = organisateur de l'entité "telethon"
        DB::table('entites')->insert(['uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true]);
        $this->admin = User::factory()->create(['nom' => 'Admin']);
        $role = (string) Str::uuid();
        DB::table('roles_list')->insert(['uid' => $role, 'name' => 'orga', 'ordre' => 0]);
        DB::table('roles')->insert(['entite_uid' => 'telethon', 'user_uid' => $this->admin->uid, 'role_uid' => $role]);

        $this->participant = User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages']);
        User::factory()->count(3)->create();
    }

    public function test_les_articles_ne_sont_affiches_qu_une_fois_dans_le_cadre(): void
    {
        $html = $this->actingAs($this->admin)
            ->get('/telethon/dashboard')
            ->assertOk()
            ->getContent();

        // 4 participants listés (l'admin est exclu), mais un seul cadre de points avec un bouton par article
        $this->assertSame(1, substr_count($html, 'id="points-dialog"'));
        $this->assertSame(1, substr_count($html, '<strong>Crêpe</strong>'));
        $this->assertSame(1, substr_count($html, '<strong>Gaufre</strong>'));

        // Chaque ligne a son bouton qui ouvre le cadre pour la bonne personne
        $this->assertSame(4, substr_count($html, 'data-points-url='));
        $this->assertStringContainsString(route('users.addPoints', $this->participant->uid), $html);
    }

    public function test_l_ajout_de_points_fonctionne_toujours(): void
    {
        $this->actingAs($this->admin)
            ->from('/telethon/dashboard')
            ->post(route('users.addPoints', $this->participant->uid), ['points' => 150])
            ->assertRedirect('/telethon/dashboard')
            ->assertSessionHas('success');

        $this->assertSame(150, (int) DB::table('points_telethon')->where('user_uid', $this->participant->uid)->sum('nb_points'));
    }
}
