<?php

namespace App\Support;

use App\Models\Goal;
use App\Models\points_telethon;
use App\Models\Team;
use App\Models\User;

/** Données de l'affichage télé, partagées par la page et la route JSON. */
class AffichageTele
{
    public static function cleValide(mixed $cle): bool
    {
        $attendue = (string) config('telethon.tele_cle');

        return $attendue !== '' && is_string($cle) && hash_equals($attendue, $cle);
    }

    /** Total collecté en euros : points payants seulement (100 points = 1 €), admins exclus. */
    public static function totalEuros(): float
    {
        $centimes = (int) points_telethon::where('payant', true)
            ->whereIn('user_uid', User::participants()->select('uid'))
            ->sum('nb_points');

        return round($centimes / 100, 2);
    }

    public static function donnees(): array
    {
        // Les admins ne jouent pas : tout part des participants
        $participants = User::participants()->with('team')->withSum('pointsTelethon', 'nb_points')->get();
        $points = fn (User $user) => (int) $user->points_telethon_sum_nb_points;

        $total = self::totalEuros(); // l'argent, pas les points : les activités n'en rapportent pas

        $parEquipe = $participants->groupBy('team_uid')->map(fn ($membres) => $membres->sum($points));
        $equipes = Team::all()
            ->map(fn (Team $equipe) => [
                'uid' => $equipe->uid,
                'label' => $equipe->label,
                'couleur' => $equipe->couleur,
                'points' => (int) ($parEquipe[$equipe->uid] ?? 0),
            ])
            ->sort(fn ($a, $b) => [$b['points'], $a['label']] <=> [$a['points'], $b['label']])
            ->values()
            ->all();

        $top10 = $participants
            ->filter(fn (User $user) => !$user->compte_special && $points($user) > 0)
            ->sort(fn (User $a, User $b) => [$points($b), $a->nom, $a->prenom] <=> [$points($a), $b->nom, $b->prenom])
            ->take(10)
            ->map(fn (User $user) => [
                'uid' => $user->uid,
                'nom' => self::nomCourt($user),
                'couleur' => $user->team?->couleur ?? '#ffffff',
                'equipe' => $user->team?->label ?? '',
                'points' => $points($user),
            ])
            ->values()
            ->all();

        $objectifs = Goal::orderBy('somme')->orderBy('id')->get();
        $objectif = fn (Goal $goal) => ['id' => $goal->id, 'titre' => $goal->title, 'somme' => (int) $goal->somme];
        $atteint = $objectifs->filter(fn (Goal $goal) => $goal->somme <= $total)->last();

        $derniers = points_telethon::with('user.team')
            ->where('nb_points', '>', 0)
            ->whereIn('user_uid', $participants->pluck('uid'))
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (points_telethon $ajout) => [
                'nom' => self::nomCourt($ajout->user),
                'equipe' => $ajout->user->team?->label ?? '',
                'points' => (int) $ajout->nb_points,
            ])
            ->all();

        return [
            'total_euros' => round($total, 2),
            'equipes' => $equipes,
            'top10' => $top10,
            'objectif_atteint' => $atteint ? $objectif($atteint) : null,
            'objectifs_suivants' => $objectifs->filter(fn (Goal $goal) => $goal->somme > $total)
                ->take(3)->map($objectif)->values()->all(),
            'derniers_points' => $derniers,
        ];
    }

    /** « Prénom N. » : assez pour se reconnaître, sans afficher le nom complet en grand. */
    private static function nomCourt(User $user): string
    {
        if ($user->compte_special) {
            return trim($user->prenom . ' ' . $user->nom); // « Téléthon », « Équipe Lepers »
        }

        $initiale = mb_strtoupper(mb_substr(trim((string) $user->nom), 0, 1));

        return trim($user->prenom) . ($initiale !== '' ? ' ' . $initiale . '.' : '');
    }
}
