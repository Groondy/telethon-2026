<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\Goal;
use App\Models\HistoriqueAdmin;
use App\Models\Item_ventes;
use App\Models\User;
use App\Models\points_telethon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonHistoriqueActionsTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    private User $lea;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
        $this->lea = User::factory()->create([
            'prenom' => 'Léa', 'nom' => 'Martin', 'contact' => '0612345678', 'team_uid' => 'e1',
        ]);
        $this->actingAs($this->admin);
    }

    private function seuleLigne(string $action): HistoriqueAdmin
    {
        $this->assertSame(1, HistoriqueAdmin::count());
        $ligne = HistoriqueAdmin::firstOrFail();
        $this->assertSame([$action, $this->admin->uid, 'Ada Admin'], [$ligne->action, $ligne->admin_uid, $ligne->admin_nom]);

        return $ligne;
    }

    public function test_ajout_de_points_avec_un_article(): void
    {
        $crepe = Item_ventes::create(['label' => 'Crêpe', 'prix' => '1.5', 'value' => '150']);

        $this->post(route('users.addPoints', $this->lea), ['item' => $crepe->uid])->assertRedirect();

        $this->assertSame($this->admin->uid, points_telethon::firstOrFail()->admin_uid);
        $this->assertSame('150 point(s) à Léa Martin — Crêpe, payé (1,50 €)', $this->seuleLigne('points.ajout')->description);
    }

    public function test_ajout_manuel_sans_argent(): void
    {
        $this->post(route('users.addPoints', $this->lea), ['points' => 20])->assertRedirect();

        $this->assertSame('20 point(s) à Léa Martin — Ajout manuel, sans argent', $this->seuleLigne('points.ajout')->description);
    }

    public function test_ajout_de_participant(): void
    {
        $this->post(route('membres.store'), ['prenom' => 'Tom', 'nom' => 'Durand', 'contact' => '0698765432'])
            ->assertRedirect();

        $this->assertStringStartsWith("Tom Durand ajouté(e) dans l'équipe ", $this->seuleLigne('participant.ajout')->description);
    }

    public function test_modification_de_participant(): void
    {
        $this->post(route('users.update', $this->lea), [
            'prenom' => 'Léa', 'nom' => 'Martine', 'contact' => '0612345678', 'team_uid' => 'e2',
        ])->assertRedirect();

        $this->assertSame('Léa Martin — nom : « Martin » → « Martine » ; équipe : « Etchebest » → « Nabilla »',
            $this->seuleLigne('participant.modification')->description);
    }

    public function test_modification_sans_changement_non_enregistree(): void
    {
        $this->post(route('users.update', $this->lea), [
            'prenom' => 'Léa', 'nom' => 'Martin', 'contact' => '0612345678', 'team_uid' => 'e1',
        ])->assertRedirect();

        $this->assertSame(0, HistoriqueAdmin::count());
    }

    public function test_suppression_de_participant_reste_lisible(): void
    {
        points_telethon::create(['user_uid' => $this->lea->uid, 'nb_points' => 300, 'justificatif' => 'Ajout manuel', 'payant' => false]);

        $this->delete(route('users.destroy', $this->lea), ['confirmation' => 'SUPPRIMER'])->assertRedirect();

        $this->assertModelMissing($this->lea);
        $this->assertSame('Léa Martin supprimé(e) — équipe Etchebest, 300 point(s)',
            $this->seuleLigne('participant.suppression')->description);
    }

    public function test_montant_des_dons(): void
    {
        Donation::create(['amount' => 1200]);

        $this->post(route('don'), ['somme' => 1500])->assertRedirect();

        $this->assertSame('Total des dons : 1 200 € → 1 500 €', $this->seuleLigne('dons.modification')->description);
    }

    public function test_objectifs(): void
    {
        $this->post(route('objectifs.store'), ['titre' => 'Karaoké', 'somme' => 1000]);
        $goal = Goal::firstOrFail();
        $this->travel(1)->seconds();
        $this->post(route('objectifs.update', $goal), ['titre' => 'Karaoké', 'somme' => 1000]); // sans changement
        $this->travel(1)->seconds();
        $this->post(route('objectifs.update', $goal), ['titre' => 'Karaoké géant', 'somme' => 1200]);
        $this->travel(1)->seconds();
        $this->delete(route('objectifs.destroy', $goal));

        $this->assertSame([
            ['objectif.ajout', 'Objectif « Karaoké » (1 000 €)'],
            ['objectif.modification', 'Objectif « Karaoké » (1 000 €) → « Karaoké géant » (1 200 €)'],
            ['objectif.suppression', 'Objectif « Karaoké géant » (1 200 €)'],
        ], HistoriqueAdmin::orderBy('created_at')->get()->map(fn ($l) => [$l->action, $l->description])->all());
    }
    public function test_articles(): void
    {
        $this->post(route('articles.store'), ['nom' => 'Crêpe', 'type' => 'article', 'valeur' => '1.5']);
        $article = Item_ventes::firstOrFail();
        $this->travel(1)->seconds();
        $this->post(route('articles.update', $article), ['nom' => 'Crêpe', 'type' => 'activite', 'valeur' => '20']);
        $this->travel(1)->seconds();
        $this->delete(route('articles.destroy', $article));

        $this->assertSame([
            ['article.ajout', 'Article « Crêpe » (1,50 €)'],
            ['article.modification', 'Article « Crêpe » (1,50 €) → « Crêpe » (20 points)'],
            ['article.suppression', 'Article « Crêpe » (20 points)'],
        ], HistoriqueAdmin::orderBy('created_at')->get()->map(fn ($l) => [$l->action, $l->description])->all());
    }

    public function test_une_action_refusee_n_est_pas_enregistree(): void
    {
        $this->actingAs($this->lea)->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->actingAs($this->admin)->post(route('objectifs.store'), ['titre' => '', 'somme' => 0]); // validation

        $this->assertSame(0, HistoriqueAdmin::count());
    }
}
