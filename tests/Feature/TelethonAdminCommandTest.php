<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TelethonAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private const QUESTION = 'Mot de passe (8 caractères minimum)';

    public function test_la_commande_cree_un_admin_qui_ouvre_le_dashboard(): void
    {
        $this->artisan('telethon:admin', ['prenom' => 'Baptiste', 'nom' => 'Orga', 'email' => 'orga@exemple.fr'])
            ->expectsQuestion(self::QUESTION, 'motdepasse')
            ->assertSuccessful();

        $admin = User::where('email', 'orga@exemple.fr')->firstOrFail();
        $this->assertTrue(Hash::check('motdepasse', $admin->password));
        $this->actingAs($admin)->get('/telethon/dashboard')->assertOk();
    }

    public function test_relancer_la_commande_ne_cree_pas_de_doublon(): void
    {
        foreach (['premier1', 'second22'] as $motDePasse) {
            $this->artisan('telethon:admin', ['prenom' => 'Baptiste', 'nom' => 'Orga', 'email' => 'orga@exemple.fr'])
                ->expectsQuestion(self::QUESTION, $motDePasse)
                ->assertSuccessful();
        }

        $this->assertSame(1, User::where('email', 'orga@exemple.fr')->count());
        $this->assertTrue(Hash::check('second22', User::where('email', 'orga@exemple.fr')->value('password')));
    }

    public function test_un_e_mail_en_majuscules_retrouve_le_compte_existant(): void
    {
        User::factory()->create(['email' => 'lea.martin@exemple.fr']);

        $this->artisan('telethon:admin', ['prenom' => 'Léa', 'nom' => 'Martin', 'email' => 'Lea.Martin@Exemple.fr'])
            ->expectsQuestion(self::QUESTION, 'nouveaumdp')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('nouveaumdp', User::where('email', 'lea.martin@exemple.fr')->value('password')));
    }

    public function test_mot_de_passe_trop_court_refuse(): void
    {
        $this->artisan('telethon:admin', ['prenom' => 'Baptiste', 'nom' => 'Orga', 'email' => 'orga@exemple.fr'])
            ->expectsQuestion(self::QUESTION, 'court')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_l_inscription_avec_compte_est_desactivee(): void
    {
        $this->get('/register')->assertRedirect('/');
        $this->get('/login')->assertOk()->assertDontSee('Créer un compte');
    }
}
