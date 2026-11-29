<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantsSansCompteMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_plusieurs_utilisateurs_sans_email_ni_telephone(): void
    {
        User::factory()->create(['email' => null, 'num_tel' => null]);
        User::factory()->create(['email' => null, 'num_tel' => null]);

        $this->assertSame(2, User::whereNull('email')->count());
    }

    public function test_le_telephone_est_unique(): void
    {
        User::factory()->create(['email' => null, 'num_tel' => '0612345678']);

        $this->expectException(QueryException::class);
        User::factory()->create(['email' => null, 'num_tel' => '0612345678']);
    }
}
