<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonLimiteConnexionTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private const BLOQUE = 'Trop de tentatives de connexion : réessaie dans une minute.';

    private function connexion(string $email, string $motDePasse)
    {
        return $this->post('/login', ['email' => $email, 'password' => $motDePasse]);
    }

    public function test_5_echecs_bloquent_ce_compte_une_minute(): void
    {
        $this->creerAdmin(['email' => 'ada@exemple.fr']); // mot de passe de la factory : « password »

        for ($i = 0; $i < 5; $i++) {
            $this->connexion('ada@exemple.fr', 'mauvais')->assertSessionHasErrors('email');
        }

        // Même le bon mot de passe est refusé pendant le blocage (y compris avec d'autres majuscules)
        $this->connexion('ADA@exemple.fr', 'password')->assertSessionHasErrors(['email' => self::BLOQUE]);
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->connexion('ada@exemple.fr', 'password')->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_les_autres_admins_du_meme_wifi_ne_sont_pas_bloques(): void
    {
        $this->creerAdmin(['email' => 'ada@exemple.fr']);
        $this->creerAdmin(['email' => 'bob@exemple.fr']);

        for ($i = 0; $i < 5; $i++) {
            $this->connexion('ada@exemple.fr', 'mauvais');
        }

        $this->connexion('bob@exemple.fr', 'password')->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_une_connexion_reussie_remet_le_compteur_a_zero(): void
    {
        $this->creerAdmin(['email' => 'ada@exemple.fr']);

        for ($i = 0; $i < 4; $i++) {
            $this->connexion('ada@exemple.fr', 'mauvais');
        }
        $this->connexion('ada@exemple.fr', 'password')->assertRedirect('/');
        auth()->logout();

        for ($i = 0; $i < 4; $i++) {
            $this->connexion('ada@exemple.fr', 'mauvais')->assertSessionHasErrors('email');
        }
        $this->connexion('ada@exemple.fr', 'password')->assertRedirect('/');
    }
}
