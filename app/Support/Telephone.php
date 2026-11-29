<?php

namespace App\Support;

/**
 * Numéros de téléphone des participants : stockés sous la forme 0612345678.
 */
final class Telephone
{
    /** Retire espaces, points et tirets ; +33 / 0033 / +33 (0) deviennent 0. Vide => null. */
    public static function normaliser(?string $saisie): ?string
    {
        if ($saisie === null) {
            return null;
        }

        $numero = preg_replace('/[\s.\-]/', '', $saisie);

        if ($numero === '') {
            return null;
        }

        return preg_replace('/^(\+33\(0\)|\+33|0033)/', '0', $numero);
    }

    /** 0612345678 => "06 12 34 56 78" ; tout autre format est rendu tel quel. */
    public static function afficher(?string $numero): string
    {
        if ($numero === null) {
            return '';
        }

        return strlen($numero) === 10 ? implode(' ', str_split($numero, 2)) : $numero;
    }
}
