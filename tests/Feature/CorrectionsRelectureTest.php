<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class CorrectionsRelectureTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    public function test_l_inscription_publique_est_limitee_en_debit(): void
    {
        foreach (range(1, 10) as $i) {
            $this->post('/inscription', ['prenom' => 'Robot'])->assertStatus(302);
        }

        $this->post('/inscription', ['prenom' => 'Robot'])->assertStatus(429);
    }

    public function test_la_migration_normalise_les_anciens_numeros(): void
    {
        Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_11_29_120000_participants_sans_compte.php']);

        // Numéros saisis librement par l'ancienne inscription avec compte
        foreach (['06 12 34 56 78', '0612345678', '+33 7 11 22 33 44', '', '12 34'] as $i => $numero) {
            DB::table('users')->insert([
                'uid' => "u$i", 'prenom' => "P$i", 'nom' => "N$i", 'email' => "u$i@exemple.fr", 'num_tel' => $numero,
            ]);
        }

        Artisan::call('migrate');

        $numeros = DB::table('users')->orderBy('uid')->pluck('num_tel', 'uid');
        $this->assertSame('0612345678', $numeros['u0']);
        $this->assertNull($numeros['u1']);                 // doublon une fois normalisé : retiré
        $this->assertSame('0711223344', $numeros['u2']);
        $this->assertNull($numeros['u3']);                 // vide => null
        $this->assertSame('1234', $numeros['u4']);         // invalide mais unique : conservé
    }
}
