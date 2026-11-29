<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TelethonLiveSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Admin = organisateur de l'entité "telethon"
        DB::table('entites')->insert(['uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true]);
        $this->admin = User::factory()->create(['prenom' => 'Ada', 'nom' => 'Admin']);
        $role = (string) Str::uuid();
        DB::table('roles_list')->insert(['uid' => $role, 'name' => 'orga', 'ordre' => 0]);
        DB::table('roles')->insert(['entite_uid' => 'telethon', 'user_uid' => $this->admin->uid, 'role_uid' => $role]);

        User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages']);
        User::factory()->create(['prenom' => 'Océane', 'nom' => 'Becker']);
    }

    public function test_le_tableau_est_dans_une_zone_remplacable_sans_bouton_rechercher(): void
    {
        $html = $this->actingAs($this->admin)->get('/telethon/dashboard')->assertOk()->getContent();

        // Le script remplace le contenu de #resultats, et la recherche part toute seule
        $this->assertSame(1, substr_count($html, 'id="resultats"'));
        $this->assertStringContainsString('id="recherche-form"', $html);
        $this->assertDoesNotMatchRegularExpression('/>\s*Rechercher\s*</', $html);
        $this->assertStringContainsString('Réinitialiser', $html);
    }

    public function test_les_liens_de_pagination_sont_dans_la_zone_resultats_et_gardent_la_recherche(): void
    {
        User::factory()->count(25)->create(['nom' => 'Martin']);

        $html = $this->actingAs($this->admin)->get('/telethon/dashboard?search=Martin')->assertOk()->getContent();

        // Le script intercepte les liens de #resultats : ils doivent s'y trouver, avec la recherche
        $resultats = substr($html, strpos($html, 'id="resultats"'));
        $this->assertStringContainsString('/telethon/dashboard?search=Martin&amp;page=2', $resultats);
    }

    public function test_la_recherche_filtre_les_lignes_de_la_zone_resultats(): void
    {
        $html = $this->actingAs($this->admin)->get('/telethon/dashboard?search=Pages')->assertOk()->getContent();

        $resultats = substr($html, strpos($html, 'id="resultats"'));
        $this->assertStringContainsString('Victor', $resultats);
        $this->assertStringNotContainsString('Becker', $resultats);
    }
}
