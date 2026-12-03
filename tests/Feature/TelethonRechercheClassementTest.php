<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonRechercheClassementTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();

        // L'admin a le plus de points mais ne joue pas
        $admin = $this->creerAdmin(['prenom' => 'Ada', 'nom' => 'Admin']);
        $this->donnerPoints($admin, 9999);
    }

    private function donnerPoints(User $user, int $points): void
    {
        DB::table('points_telethon')->insert([
            'uid' => (string) Str::uuid(), 'user_uid' => $user->uid, 'nb_points' => $points, 'justificatif' => '',
        ]);
    }

    private function participant(string $prenom, string $nom, int $points, array $attributs = []): User
    {
        $user = User::factory()->create($attributs + ['prenom' => $prenom, 'nom' => $nom, 'team_uid' => 'e1']);
        $this->donnerPoints($user, $points);

        return $user;
    }

    /** 12 participants : Joueur01 (120 pts) … Joueur12 (10 pts). */
    private function douzeParticipants(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->participant('Joueur' . str_pad($i, 2, '0', STR_PAD_LEFT), 'Test', (13 - $i) * 10);
        }
    }

    /** Contenu de la zone remplacée par la recherche en direct. */
    private function classement(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'id="classement-individuel"'));
        $debut = strpos($html, 'id="classement-individuel"');

        return substr($html, $debut, strpos($html, '<!-- fin classement-individuel -->', $debut) - $debut);
    }

    public function test_l_accueil_affiche_les_10_premiers_et_une_fleche_vers_la_suite(): void
    {
        $this->douzeParticipants();
        $zone = $this->classement('/');

        $this->assertStringContainsString('Joueur10', $zone);
        $this->assertStringNotContainsString('Joueur11', $zone);
        $this->assertStringContainsString('?page=2', $zone);
        $this->assertStringContainsString('Page suivante', $zone);
        $this->assertStringNotContainsString('Page précédente', $zone);
    }

    public function test_la_page_2_affiche_la_suite_avec_les_vrais_rangs(): void
    {
        $this->douzeParticipants();
        $zone = $this->classement('/?page=2');

        $this->assertStringNotContainsString('Joueur10', $zone);
        $this->assertMatchesRegularExpression('/>\s*11\s*<\/span>\s*<div class="team-info">\s*<strong>Joueur11/', $zone);
        $this->assertStringContainsString('Page précédente', $zone);
        $this->assertStringNotContainsString('Page suivante', $zone);
    }

    public function test_deux_participants_a_egalite_ont_le_meme_rang(): void
    {
        $this->participant('Premier', 'Un', 50);
        $this->participant('Egal', 'Deux', 30);
        $this->participant('Egal', 'Trois', 30);
        $this->participant('Dernier', 'Quatre', 10);
        $zone = $this->classement('/');

        $this->assertSame(2, substr_count($zone, '>02</span>'));
        $this->assertStringNotContainsString('>03</span>', $zone);
        $this->assertMatchesRegularExpression('/>04<\/span>\s*<div class="team-info">\s*<strong>Dernier/', $zone);
    }

    public function test_la_recherche_donne_le_vrai_rang_sans_tenir_compte_des_accents_ni_des_majuscules(): void
    {
        $this->douzeParticipants();
        $this->participant('Océane', 'Becker', 15); // entre Joueur11 (20) et Joueur12 (10) : 12e
        $zone = $this->classement('/?recherche=OCEANE');

        $this->assertMatchesRegularExpression('/>12<\/span>\s*<div class="team-info">\s*<strong>Océane Becker/', $zone);
        $this->assertStringNotContainsString('Joueur', $zone);
    }

    public function test_la_recherche_accepte_prenom_puis_nom(): void
    {
        $this->participant('Victor', 'Pages', 10);
        $this->participant('Victor', 'Hugo', 10);

        $zone = $this->classement('/?recherche=victor+pag');
        $this->assertStringContainsString('Victor Pages', $zone);
        $this->assertStringNotContainsString('Victor Hugo', $zone);
    }

    public function test_la_recherche_ne_trouve_ni_les_admins_ni_les_contacts(): void
    {
        $this->participant('Victor', 'Pages', 10, ['contact' => '0612345678']);

        $this->assertStringContainsString('Personne', $this->classement('/?recherche=Ada'));
        $this->assertStringContainsString('Personne', $this->classement('/?recherche=0612'));
        $this->assertStringNotContainsString('0612345678', $this->get('/?recherche=Victor')->getContent());
    }

    public function test_les_resultats_de_recherche_sont_pagines_et_gardent_la_recherche(): void
    {
        $this->douzeParticipants();
        $zone = $this->classement('/?recherche=joueur');

        $this->assertStringNotContainsString('Joueur11', $zone);
        $this->assertStringContainsString('recherche=joueur', $zone);
        $this->assertStringContainsString('page=2', $zone);

        $this->assertStringContainsString('Joueur11', $this->classement('/?recherche=joueur&page=2'));
    }

    public function test_une_seule_lettre_affiche_le_classement_complet(): void
    {
        $this->douzeParticipants();
        $this->participant('Zoé', 'Zed', 1);
        $zone = $this->classement('/?recherche=z');

        $this->assertStringContainsString('Joueur01', $zone);
        $this->assertStringNotContainsString('Personne', $zone);
    }

    public function test_chaque_ligne_porte_la_couleur_de_son_equipe(): void
    {
        $this->participant('Victor', 'Pages', 10, ['team_uid' => 'e2']);
        $this->participant('Sans', 'Equipe', 5, ['team_uid' => null]);
        $html = $this->get('/')->assertOk()->getContent();

        // Classement individuel : la ligne de Victor prend le rose Nabilla et sa pastille d'équipe,
        // celle sans équipe n'a ni couleur ni pastille
        $this->assertMatchesRegularExpression('/class="team-ranking[^"]*"\s*style="--couleur-equipe: #ef6bbf">\s*<span class="rank-position">01<\/span>\s*<div class="team-info">\s*<strong>Victor Pages<\/strong>\s*<span class="team-pill">Nabilla<\/span>/', $html);
        $this->assertMatchesRegularExpression('/<div class="team-ranking[^"]*"\s*>\s*<span class="rank-position">02<\/span>\s*<div class="team-info">\s*<strong>Sans Equipe<\/strong>\s*<\/div>/', $html);

        // Classement des équipes : même code couleur
        $this->assertMatchesRegularExpression('/style="--couleur-equipe: #3333aa">\s*<span class="rank-position">\s*\d+\s*<\/span>\s*<img src="\/images\/telethon\/logo_e4.png"/', $html);
    }

    public function test_le_champ_de_recherche_est_present_et_rempli(): void
    {
        $this->get('/?recherche=Vic')
            ->assertOk()
            ->assertSee('id="recherche-classement"', false)
            ->assertSee('value="Vic"', false);
    }

    public function test_le_filtre_d_equipe_garde_le_rang_general_et_se_cumule_avec_la_recherche(): void
    {
        $this->participant('Alice', 'Un', 50);
        $this->participant('Bruno', 'Deux', 40, ['team_uid' => 'e2']);
        $this->participant('Alain', 'Trois', 30, ['team_uid' => 'e2']);

        $zone = $this->classement('/?equipe=e2');
        $this->assertStringNotContainsString('Alice', $zone);
        $this->assertMatchesRegularExpression('/>02<\/span>\s*<div class="team-info">\s*<strong>Bruno Deux/', $zone);
        $this->assertMatchesRegularExpression('/>03<\/span>\s*<div class="team-info">\s*<strong>Alain Trois/', $zone);

        $zone = $this->classement('/?equipe=e2&recherche=al');
        $this->assertStringContainsString('Alain Trois', $zone);
        $this->assertStringNotContainsString('Bruno', $zone);
        $this->assertStringNotContainsString('Alice', $zone);
    }

    public function test_les_pages_gardent_l_equipe_et_une_equipe_inconnue_affiche_tout(): void
    {
        $this->douzeParticipants(); // tous dans e1
        $this->assertStringContainsString('equipe=e1', $this->classement('/?equipe=e1'));
        $this->assertStringContainsString('Joueur01', $this->classement('/?equipe=inconnue'));
    }

    public function test_la_liste_des_equipes_est_presente_avec_l_equipe_choisie(): void
    {
        $this->get('/?equipe=e2')
            ->assertOk()
            ->assertSee('name="equipe"', false)
            ->assertSee('Toutes les équipes')
            ->assertSee('<option value="e2" selected>Nabilla</option>', false);
    }
}
