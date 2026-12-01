<?php

namespace Tests\Feature;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\AdminTelethon;
use App\Support\CodesAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonInscriptionAdminTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private function donnees(string $code, array $autres = []): array
    {
        return $autres + [
            'code' => $code,
            'prenom' => 'Léa',
            'nom' => 'Martin',
            'email' => 'Lea.Martin@Exemple.fr',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
        ];
    }

    public function test_la_page_s_affiche(): void
    {
        $this->get('/organisateurs/inscription')->assertOk()->assertSee("Code d'organisateur", false);
    }

    public function test_un_code_valide_cree_un_admin_connecte(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees($code))
            ->assertRedirect(route('telethon.dashboard'));

        $admin = User::where('email', 'lea.martin@exemple.fr')->firstOrFail(); // e-mail mis en minuscules
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue(AdminTelethon::estAdmin($admin));
        $this->assertTrue(Hash::check('motdepasse', $admin->password));
        $this->assertFalse(CodesAdmin::estUtilisable($code));
        $this->get('/telethon/dashboard')->assertOk();

        $ligne = HistoriqueAdmin::firstOrFail();
        $this->assertSame(['admin.inscription', 'Compte créé : Léa Martin (lea.martin@exemple.fr)'], [$ligne->action, $ligne->description]);
    }

    public function test_le_code_peut_etre_tape_en_minuscules_avec_des_espaces(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees(strtolower(str_replace('-', ' ', $code))))
            ->assertRedirect(route('telethon.dashboard'));
    }

    public function test_code_faux_utilise_ou_annule_refuse_avec_le_meme_message(): void
    {
        [$utilise, $annule] = CodesAdmin::generer(2);
        CodesAdmin::consommer($utilise, User::factory()->create());
        CodesAdmin::annulerRestants();

        foreach (['AAAA-AAAA', $utilise, $annule] as $code) {
            $this->from('/organisateurs/inscription')
                ->post('/organisateurs/inscription', $this->donnees($code))
                ->assertRedirect('/organisateurs/inscription')
                ->assertSessionHasErrors(['code' => "ce code n'est pas valable."]);
        }

        $this->assertNull(User::where('email', 'lea.martin@exemple.fr')->first());
        $this->assertGuest();
    }

    public function test_e_mail_deja_pris_refuse_sans_consommer_le_code(): void
    {
        User::factory()->create(['email' => 'lea.martin@exemple.fr']);
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees($code)) // même e-mail, autres majuscules
            ->assertSessionHasErrors(['email' => 'un compte existe déjà avec cet e-mail.']);

        $this->assertTrue(CodesAdmin::estUtilisable($code));
    }

    public function test_mots_de_passe_differents_ou_trop_courts(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees($code, ['password_confirmation' => 'autrechose']))
            ->assertSessionHasErrors(['password' => 'les deux mots de passe ne sont pas identiques.']);
        $this->post('/organisateurs/inscription', $this->donnees($code, ['password' => 'court', 'password_confirmation' => 'court']))
            ->assertSessionHasErrors(['password' => 'le mot de passe doit faire au moins 8 caractères.']);

        $this->assertTrue(CodesAdmin::estUtilisable($code));
    }

    public function test_les_essais_sont_limites_a_5_par_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/organisateurs/inscription', $this->donnees('AAAA-AAAA'))->assertRedirect();
        }

        $this->post('/organisateurs/inscription', $this->donnees('AAAA-AAAA'))->assertStatus(429);
    }

    public function test_la_page_de_connexion(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Mot de passe oublié ? Contacte Baptiste.')
            ->assertSee(route('organisateurs.inscription'));
    }
}
