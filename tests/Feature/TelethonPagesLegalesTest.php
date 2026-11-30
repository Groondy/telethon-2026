<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelethonPagesLegalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_cgu_sont_une_page_du_site_telethon(): void
    {
        $this->get('/cgu')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertSee("Conditions générales d'utilisation", false)
            ->assertSee('W593000469')
            ->assertSee('bdh-douai@etu.imt-nord-europe.fr')
            ->assertDontSee('HYPAIR');
    }

    public function test_la_politique_de_confidentialite_est_une_page_du_site_telethon(): void
    {
        $this->get('/confidentialite')
            ->assertOk()
            ->assertSee('Politique de confidentialité')
            ->assertSee('OVH SAS')
            ->assertSee('un mois après la fin de l\'événement', false)
            ->assertSee('telethon_inscription')
            ->assertDontSee('HYPAIR');
    }

    public function test_le_formulaire_d_inscription_renvoie_vers_les_deux_pages(): void
    {
        $this->get('/inscription')
            ->assertOk()
            ->assertSee(route('cgu'))
            ->assertSee(route('confidentialite'));
    }
}
