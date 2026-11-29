<?php

namespace Tests\Unit;

use App\Support\Telephone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TelephoneTest extends TestCase
{
    public static function saisies(): array
    {
        return [
            'espaces' => ['06 12 34 56 78', '0612345678'],
            'points' => ['06.12.34.56.78', '0612345678'],
            'tirets' => ['06-12-34-56-78', '0612345678'],
            'indicatif +33' => ['+33 6 12 34 56 78', '0612345678'],
            'indicatif 0033' => ['0033612345678', '0612345678'],
            'indicatif +33 (0)' => ['+33 (0)6 12 34 56 78', '0612345678'],
            'déjà propre' => ['0612345678', '0612345678'],
            'invalide conservé tel quel' => ['12 34', '1234'],
        ];
    }

    #[DataProvider('saisies')]
    public function test_normaliser(string $saisie, string $attendu): void
    {
        $this->assertSame($attendu, Telephone::normaliser($saisie));
    }

    public function test_normaliser_vide_donne_null(): void
    {
        $this->assertNull(Telephone::normaliser(null));
        $this->assertNull(Telephone::normaliser('   '));
    }

    public function test_afficher(): void
    {
        $this->assertSame('06 12 34 56 78', Telephone::afficher('0612345678'));
        $this->assertSame('', Telephone::afficher(null));
        $this->assertSame('1234', Telephone::afficher('1234'));
    }
}
