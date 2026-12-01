<?php

namespace Tests\Feature;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\AdminTelethon;
use App\Support\Historique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class ComptesAdminsBaseTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    public function test_les_tables_et_colonnes_existent(): void
    {
        $this->assertTrue(Schema::hasColumns('codes_admin', ['uid', 'code_hash', 'user_uid', 'utilise_le', 'annule_le']));
        $this->assertTrue(Schema::hasColumns('historique_admin', ['uid', 'admin_uid', 'admin_nom', 'action', 'description', 'created_at']));
        $this->assertTrue(Schema::hasColumn('points_telethon', 'admin_uid'));
    }

    public function test_noter_enregistre_l_admin_connecte(): void
    {
        $admin = $this->creerAdmin();
        $this->actingAs($admin);

        Historique::noter('objectif.ajout', 'Objectif « Karaoké » (1 000 €)');

        $ligne = HistoriqueAdmin::firstOrFail();
        $this->assertSame([$admin->uid, 'Ada Admin', 'objectif.ajout', 'Objectif « Karaoké » (1 000 €)'],
            [$ligne->admin_uid, $ligne->admin_nom, $ligne->action, $ligne->description]);
        $this->assertNotNull($ligne->created_at);
        $this->assertSame('Objectif ajouté', $ligne->libelle());
    }

    public function test_euros(): void
    {
        $this->assertSame('1 500 €', Historique::euros(1500));
        $this->assertSame('1,50 €', Historique::euros('1.5'));
        $this->assertSame('0 €', Historique::euros(null));
    }

    public function test_donner_puis_retirer_le_role(): void
    {
        $user = User::factory()->create();
        $this->assertFalse(AdminTelethon::estAdmin($user));

        AdminTelethon::donnerRole($user);
        AdminTelethon::donnerRole($user); // sans doublon
        $this->assertTrue(AdminTelethon::estAdmin($user));
        $this->assertSame(1, AdminTelethon::tous()->count());

        AdminTelethon::retirer($user);
        $user->refresh();
        $this->assertFalse(AdminTelethon::estAdmin($user));
        $this->assertFalse(Hash::check('password', $user->password)); // mot de passe de la factory
        $this->assertSame(0, AdminTelethon::tous()->count());
    }
}
