<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContactDesParticipantsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_numeros_existants_sont_recopies_dans_le_contact(): void
    {
        Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_12_01_120000_contact_des_participants.php']);

        DB::table('users')->insert([
            ['uid' => 'u1', 'prenom' => 'P1', 'nom' => 'N1', 'num_tel' => '0612345678'],
            ['uid' => 'u2', 'prenom' => 'P2', 'nom' => 'N2', 'num_tel' => null],
        ]);

        Artisan::call('migrate');

        $contacts = DB::table('users')->orderBy('uid')->pluck('contact', 'uid');
        $this->assertSame('06 12 34 56 78', $contacts['u1']);
        $this->assertNull($contacts['u2']);
    }
}
