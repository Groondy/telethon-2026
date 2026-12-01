<?php

namespace Tests\Feature;

use App\Models\CodeAdmin;
use App\Models\Goal;
use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\CodesAdmin;
use App\Support\Historique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonCodesAdminTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private const FORMAT = '/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{4}-[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{4}$/';

    public function test_generer_cree_des_codes_dont_seul_le_hache_est_stocke(): void
    {
        $codes = CodesAdmin::generer(3);

        $this->assertCount(3, array_unique($codes));
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression(self::FORMAT, $code);
            $this->assertDatabaseMissing('codes_admin', ['code_hash' => $code]);
            $this->assertTrue(CodesAdmin::estUtilisable($code));
        }
        $this->assertSame(3, CodeAdmin::utilisables()->count());
    }

    public function test_la_saisie_ignore_casse_espaces_et_tiret(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->assertTrue(CodesAdmin::estUtilisable(strtolower(str_replace('-', ' ', $code))));
        $this->assertTrue(CodesAdmin::estUtilisable(str_replace('-', '', $code)));
        $this->assertFalse(CodesAdmin::estUtilisable('AAAA-AAAA'));
        $this->assertFalse(CodesAdmin::estUtilisable(''));
    }

    public function test_un_code_ne_sert_qu_une_fois(): void
    {
        [$code] = CodesAdmin::generer(1);
        $user = User::factory()->create();

        $this->assertTrue(CodesAdmin::consommer($code, $user));
        $this->assertFalse(CodesAdmin::consommer($code, $user));
        $this->assertFalse(CodesAdmin::estUtilisable($code));
        $this->assertDatabaseHas('codes_admin', ['user_uid' => $user->uid]);
    }

    public function test_la_commande_genere_et_peut_etre_relancee(): void
    {
        $this->artisan('telethon:codes', ['nombre' => 3])->assertSuccessful();
        $this->artisan('telethon:codes', ['nombre' => 3])->assertSuccessful();

        $this->assertSame(6, CodeAdmin::utilisables()->count());
    }

    public function test_la_commande_refuse_un_nombre_invalide(): void
    {
        $this->artisan('telethon:codes')->assertFailed();
        $this->artisan('telethon:codes', ['nombre' => 0])->assertFailed();
        $this->artisan('telethon:codes', ['nombre' => 'abc'])->assertFailed();

        $this->assertSame(0, CodeAdmin::count());
    }

    public function test_annuler_ne_touche_que_les_codes_restants(): void
    {
        [$utilise, $restant] = CodesAdmin::generer(2);
        CodesAdmin::consommer($utilise, User::factory()->create());

        $this->artisan('telethon:codes', ['--annuler' => true])
            ->expectsOutputToContain('1 code(s) annulé(s).')
            ->assertSuccessful();

        $this->assertFalse(CodesAdmin::estUtilisable($restant));
        $this->assertSame(1, CodeAdmin::whereNotNull('utilise_le')->whereNull('annule_le')->count());
    }

    public function test_la_liste_des_admins(): void
    {
        $admin = $this->creerAdmin(['email' => 'ada@exemple.fr']);
        $this->actingAs($admin);
        Historique::noter('objectif.ajout', 'Objectif « Karaoké » (1 000 €)');
        CodesAdmin::generer(2);

        $this->artisan('telethon:admins')
            ->expectsOutputToContain('ada@exemple.fr')
            ->expectsOutputToContain('Codes encore utilisables : 2')
            ->assertSuccessful();
    }

    public function test_retirer_un_admin_coupe_l_acces_meme_avec_une_session_ouverte(): void
    {
        $admin = $this->creerAdmin(['email' => 'ada@exemple.fr']);
        $this->actingAs($admin);
        Historique::noter('objectif.ajout', 'Objectif « Karaoké » (1 000 €)');

        $this->artisan('telethon:retirer-admin', ['email' => 'ADA@exemple.fr'])->assertSuccessful();

        // Même session : le contrôle de rôle refuse tout
        $this->actingAs($admin->fresh())->get('/telethon/dashboard')->assertNotFound();
        $this->actingAs($admin->fresh())->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->assertSame(0, Goal::count());
        // L'historique reste rattaché au compte
        $this->assertSame($admin->uid, HistoriqueAdmin::firstOrFail()->admin_uid);
    }

    public function test_retirer_un_e_mail_inconnu_echoue(): void
    {
        User::factory()->create(['email' => 'participant@exemple.fr']); // pas admin

        $this->artisan('telethon:retirer-admin', ['email' => 'inconnu@exemple.fr'])->assertFailed();
        $this->artisan('telethon:retirer-admin', ['email' => 'participant@exemple.fr'])->assertFailed();
    }
}
