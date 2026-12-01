<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TelethonUpdateUserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $participant;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('teams')->insert([
            ['uid' => 'e1', 'label' => 'Etchebest', 'couleur' => '#ff815a'],
            ['uid' => 'e2', 'label' => 'Nabilla', 'couleur' => '#ef6bbf'],
        ]);

        // Admin = organisateur de l'entité "telethon"
        DB::table('entites')->insert(['uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true]);
        $this->admin = User::factory()->create(['nom' => 'Admin']);
        $role = (string) Str::uuid();
        DB::table('roles_list')->insert(['uid' => $role, 'name' => 'orga', 'ordre' => 0]);
        DB::table('roles')->insert(['entite_uid' => 'telethon', 'user_uid' => $this->admin->uid, 'role_uid' => $role]);

        $this->participant = User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages']);
        $this->participant->team_uid = 'e1';
        $this->participant->save();
    }

    private function pageModification(): string
    {
        return route('users.edit', $this->participant->uid);
    }

    private function modifier(User $auteur, array $donnees)
    {
        return $this->actingAs($auteur)
            ->from($this->pageModification())
            ->post(route('users.update', $this->participant->uid), $donnees);
    }

    public function test_un_admin_ouvre_la_page_de_modification(): void
    {
        $this->actingAs($this->admin)
            ->get($this->pageModification())
            ->assertOk()
            ->assertSee('value="Victor"', false)
            ->assertSee('Aucune équipe');
    }

    public function test_un_participant_ne_peut_pas_ouvrir_la_page_de_modification(): void
    {
        $this->actingAs($this->participant)
            ->get($this->pageModification())
            ->assertNotFound();
    }

    public function test_un_admin_modifie_prenom_nom_et_equipe(): void
    {
        // La recherche et le filtre du dashboard sont conservés au retour
        $this->modifier($this->admin, [
                'prenom' => 'Victoire', 'nom' => 'Page', 'team_uid' => 'e2',
                'search' => 'Pages', 'couleur_equipe' => 'e1',
            ])
            ->assertRedirect(route('telethon.dashboard', ['search' => 'Pages', 'couleur_equipe' => 'e1']))
            ->assertSessionHas('success');

        $this->participant->refresh();
        $this->assertSame('Victoire', $this->participant->prenom);
        $this->assertSame('Page', $this->participant->nom);
        $this->assertSame('e2', $this->participant->team_uid);
    }

    public function test_un_admin_retire_une_personne_de_son_equipe(): void
    {
        $this->modifier($this->admin, ['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => ''])
            ->assertRedirect(route('telethon.dashboard'));

        $this->assertNull($this->participant->refresh()->team_uid);
    }

    public function test_les_donnees_invalides_sont_refusees(): void
    {
        // En cas d'erreur, on reste sur la page de modification
        $this->modifier($this->admin, ['prenom' => '', 'nom' => 'Pages', 'team_uid' => 'inexistante'])
            ->assertRedirect($this->pageModification())
            ->assertSessionHasErrors(['prenom', 'team_uid']);

        $this->participant->refresh();
        $this->assertSame('Victor', $this->participant->prenom);
        $this->assertSame('e1', $this->participant->team_uid);
    }

    public function test_un_participant_ne_peut_rien_modifier(): void
    {
        $this->modifier($this->participant, ['prenom' => 'Pirate', 'nom' => 'Pages', 'team_uid' => 'e2'])
            ->assertNotFound();

        $this->assertSame('Victor', $this->participant->refresh()->prenom);
    }

    public function test_le_filtre_garde_l_equipe_choisie(): void
    {
        $html = $this->actingAs($this->admin)
            ->get('/telethon/dashboard?couleur_equipe=e2')
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/<option\s+value="e2"\s+selected/', $html);
        $this->assertDoesNotMatchRegularExpression('/<option\s+value="e1"\s+selected/', $html);
    }

    public function test_un_admin_modifie_le_contact(): void
    {
        $this->modifier($this->admin, ['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => 'e1', 'contact' => 'victor@mail.fr'])
            ->assertRedirect(route('telethon.dashboard'));

        $this->assertSame('victor@mail.fr', $this->participant->refresh()->contact);
    }

    public function test_prendre_le_nom_d_un_autre_participant_est_refuse(): void
    {
        User::factory()->create(['prenom' => 'Louise', 'nom' => 'Martin']);

        $this->modifier($this->admin, ['prenom' => 'louise', 'nom' => 'MARTIN', 'team_uid' => 'e1'])
            ->assertSessionHasErrors('nom');
    }

    public function test_garder_son_propre_nom_est_accepte(): void
    {
        $this->modifier($this->admin, ['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => 'e2'])
            ->assertSessionHasNoErrors();

        $this->assertSame('e2', $this->participant->refresh()->team_uid);
    }

    public function test_la_page_affiche_le_champ_contact(): void
    {
        $this->participant->contact = 'victor@mail.fr';
        $this->participant->save();

        $this->actingAs($this->admin)->get($this->pageModification())
            ->assertSee('name="contact"', false)
            ->assertSee('value="victor@mail.fr"', false);
    }
}
