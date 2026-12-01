<?php

namespace App\Support;

use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Règles et création d'un participant du Téléthon (sans compte), partagées par
 * l'inscription publique, l'ajout par un admin et la modification par un admin.
 */
final class InscriptionParticipant
{
    public static function regles(bool $contactObligatoire = true): array
    {
        return [
            'prenom' => ['required', 'string', 'max:255'],
            'nom' => ['required', 'string', 'max:255'],
            'contact' => [$contactObligatoire ? 'required' : 'nullable', 'string', 'max:255'],
        ];
    }

    public static function messages(): array
    {
        return [
            'prenom.required' => 'le prénom est obligatoire.',
            'nom.required' => 'le nom est obligatoire.',
            'contact.required' => 'indique comment te contacter (téléphone, e-mail…).',
            '*.max' => 'un champ dépasse 255 caractères.',
        ];
    }

    /** Refuse un prénom + nom déjà inscrit (sans tenir compte des majuscules ni des espaces autour). */
    public static function verifierDoublon(string $prenom, string $nom, ?User $ignorer = null): void
    {
        $cle = fn ($p, $n) => mb_strtolower(trim($p)) . '|' . mb_strtolower(trim($n));
        $cherche = $cle($prenom, $nom);

        $doublon = User::participants()
            ->when($ignorer, fn ($q) => $q->whereKeyNot($ignorer->getKey()))
            ->get(['uid', 'prenom', 'nom'])
            ->contains(fn ($u) => $cle($u->prenom ?? '', $u->nom ?? '') === $cherche);

        if ($doublon) {
            throw ValidationException::withMessages([
                'nom' => 'une personne avec ce prénom et ce nom est déjà inscrite.',
            ]);
        }
    }

    /** Crée le participant dans une des équipes les moins remplies, tirée au hasard. */
    public static function creer(array $valide, bool $rgpd): User
    {
        self::verifierDoublon($valide['prenom'], $valide['nom']);

        $equipes = Team::getSmallestTeams();

        if ($equipes->isEmpty()) {
            throw ValidationException::withMessages([
                'equipe' => "aucune équipe n'existe encore.",
            ]);
        }

        $participant = new User();
        $participant->prenom = $valide['prenom'];
        $participant->nom = $valide['nom'];
        $participant->contact = $valide['contact'];
        $participant->RGPD = $rgpd;
        $participant->team_uid = $equipes->random()->uid;
        $participant->save();

        return $participant->load('team');
    }
}
