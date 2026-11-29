<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Support\InscriptionParticipant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class InscriptionParticipantTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private function donnees(int $i): array
    {
        return ['prenom' => "Prénom$i", 'nom' => "Nom$i", 'num_tel' => sprintf('06000000%02d', $i)];
    }

    public function test_le_scope_participants_exclut_les_admins(): void
    {
        $admin = $this->creerAdmin();
        $participant = User::factory()->create();

        $uids = User::participants()->pluck('uid');
        $this->assertTrue($uids->contains($participant->uid));
        $this->assertFalse($uids->contains($admin->uid));
    }

    public function test_creer_enregistre_le_participant_sans_compte(): void
    {
        $this->creerEquipes();

        $p = InscriptionParticipant::creer($this->donnees(1), rgpd: true);

        $this->assertSame('Prénom1', $p->prenom);
        $this->assertSame('0600000001', $p->num_tel);
        $this->assertNull($p->email);
        $this->assertNull($p->password);
        $this->assertTrue((bool) $p->RGPD);
        $this->assertNotNull($p->team);
    }

    public function test_les_equipes_restent_equilibrees(): void
    {
        $this->creerEquipes();

        foreach (range(1, 8) as $i) {
            InscriptionParticipant::creer($this->donnees($i), rgpd: true);
        }

        foreach (Team::withCount('users')->get() as $equipe) {
            $this->assertSame(2, $equipe->users_count, "Équipe {$equipe->label}");
        }
    }

    public function test_les_admins_ne_comptent_pas_dans_l_equilibre(): void
    {
        $this->creerEquipes();
        $this->creerAdmin(['team_uid' => 'e1']);

        foreach (range(1, 4) as $i) {
            InscriptionParticipant::creer($this->donnees($i), rgpd: true);
        }

        foreach (Team::all() as $equipe) {
            $this->assertSame(1, User::participants()->where('team_uid', $equipe->uid)->count(), "Équipe {$equipe->label}");
        }
    }

    public function test_sans_equipe_une_erreur_de_validation_est_levee(): void
    {
        try {
            InscriptionParticipant::creer($this->donnees(1), rgpd: true);
            $this->fail('Une ValidationException était attendue.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('equipe', $e->errors());
        }

        $this->assertSame(0, User::count());
    }
}
