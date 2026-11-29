<?php

namespace App\Support;

use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Règles et création d'un participant du Téléthon (sans compte), partagées par
 * l'inscription publique, l'ajout par un admin et la modification par un admin.
 * Le champ "num_tel" doit déjà être passé par Telephone::normaliser().
 */
final class InscriptionParticipant
{
    public static function regles(?User $ignorer = null, bool $telephoneObligatoire = true): array
    {
        return [
            'prenom' => ['required', 'string', 'max:255'],
            'nom' => ['required', 'string', 'max:255'],
            'num_tel' => [
                $telephoneObligatoire ? 'required' : 'nullable',
                'regex:/^0[1-9][0-9]{8}$/',
                Rule::unique('users', 'num_tel')->ignore($ignorer?->uid, 'uid'),
            ],
        ];
    }

    public static function messages(): array
    {
        return [
            'prenom.required' => 'le prénom est obligatoire.',
            'nom.required' => 'le nom est obligatoire.',
            '*.max' => 'un champ dépasse 255 caractères.',
            'num_tel.required' => 'le numéro de téléphone est obligatoire.',
            'num_tel.regex' => 'numéro de téléphone invalide (10 chiffres).',
            'num_tel.unique' => 'ce numéro est déjà inscrit.',
        ];
    }

    /** Crée le participant dans une des équipes les moins remplies, tirée au hasard. */
    public static function creer(array $valide, bool $rgpd): User
    {
        $equipes = Team::getSmallestTeams();

        if ($equipes->isEmpty()) {
            throw ValidationException::withMessages([
                'equipe' => "aucune équipe n'existe encore.",
            ]);
        }

        $participant = new User();
        $participant->prenom = $valide['prenom'];
        $participant->nom = $valide['nom'];
        $participant->num_tel = $valide['num_tel'];
        $participant->RGPD = $rgpd;
        $participant->team_uid = $equipes->random()->uid;
        $participant->save();

        return $participant->load('team');
    }
}
