<?php

namespace Tests\Feature;

use App\Http\Controllers\InscriptionController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class InscriptionPubliqueTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private function inscrire(array $donnees = [])
    {
        return $this->from('/inscription')->post('/inscription', $donnees + [
            'prenom' => 'Victor',
            'nom' => 'Pages',
            'num_tel' => '+33 6 12 34 56 78',
            'q1' => 'Le chocolat',  // question décorative : ignorée
            'accept_cgu' => '1',
        ]);
    }

    public function test_le_formulaire_est_public(): void
    {
        $this->get('/inscription')
            ->assertOk()
            ->assertSee('name="num_tel"', false)
            ->assertSee('name="q1"', false)              // bloc de questions présent
            ->assertSee('disabled = true', false);       // anti double envoi (Review Focus 2)
    }

    public function test_inscription_cree_le_participant_et_pose_le_cookie(): void
    {
        $this->creerEquipes();

        $reponse = $this->inscrire()->assertRedirect(route('inscription.resultat'));

        $participant = User::where('num_tel', '0612345678')->firstOrFail();
        $this->assertNull($participant->email);
        $this->assertNotNull($participant->team_uid);
        $reponse->assertCookie(InscriptionController::COOKIE, $participant->uid);
    }

    public function test_la_page_resultat_affiche_l_equipe(): void
    {
        $this->creerEquipes();
        $this->inscrire();
        $participant = User::where('num_tel', '0612345678')->firstOrFail();

        $this->withCookie(InscriptionController::COOKIE, $participant->uid)
            ->get('/inscription/resultat')
            ->assertOk()
            ->assertSee($participant->team->label)
            ->assertSee('logo_' . $participant->team_uid . '.png', false);
    }

    public function test_avec_le_cookie_le_formulaire_renvoie_au_resultat(): void
    {
        $this->creerEquipes();
        $this->inscrire();
        $participant = User::where('num_tel', '0612345678')->firstOrFail();

        $this->withCookie(InscriptionController::COOKIE, $participant->uid)
            ->get('/inscription')
            ->assertRedirect(route('inscription.resultat'));
    }

    public function test_le_cookie_d_un_participant_supprime_est_ignore(): void
    {
        $this->withCookie(InscriptionController::COOKIE, 'uid-inexistant')
            ->get('/inscription')
            ->assertOk();

        $this->withCookie(InscriptionController::COOKIE, 'uid-inexistant')
            ->get('/inscription/resultat')
            ->assertRedirect(route('inscription'));
    }

    public function test_resultat_d_un_participant_sans_equipe(): void
    {
        $participant = User::factory()->create(['email' => null, 'team_uid' => null]);

        $this->withCookie(InscriptionController::COOKIE, $participant->uid)
            ->get('/inscription/resultat')
            ->assertOk()
            ->assertSee('annoncée');
    }

    public function test_numero_invalide_refuse(): void
    {
        $this->creerEquipes();

        $this->inscrire(['num_tel' => '12 34'])
            ->assertRedirect('/inscription')
            ->assertSessionHasErrors('num_tel');

        $this->assertSame(0, User::count());
    }

    public function test_doublon_refuse_meme_tape_autrement(): void
    {
        $this->creerEquipes();
        $this->inscrire();

        $this->inscrire(['num_tel' => '06.12.34.56.78', 'prenom' => 'Autre'])
            ->assertSessionHasErrors(['num_tel' => 'ce numéro est déjà inscrit.']);

        $this->assertSame(1, User::count());
    }

    public function test_cgu_obligatoires(): void
    {
        $this->creerEquipes();

        $this->inscrire(['accept_cgu' => null])->assertSessionHasErrors('accept_cgu');
    }

    public function test_sans_equipe_message_clair(): void
    {
        $this->inscrire()
            ->assertRedirect('/inscription')
            ->assertSessionHasErrors('equipe');
    }

    public function test_l_ancienne_page_questions_redirige_vers_l_accueil(): void
    {
        $this->get('/telethon/questions')->assertRedirect('/');
    }
}
