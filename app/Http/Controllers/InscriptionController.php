<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\InscriptionParticipant;
use App\Support\Telephone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

// Inscription publique des participants du Téléthon (sans compte)
class InscriptionController extends Controller
{
    public const COOKIE = 'telethon_inscription';

    private const DUREE_COOKIE_MINUTES = 60 * 24 * 60; // 60 jours

    public function formulaire(Request $request)
    {
        if ($this->participantInscrit($request)) {
            return redirect()->route('inscription.resultat');
        }

        return view('telethon.inscription');
    }

    public function enregistrer(Request $request)
    {
        $request->merge(['num_tel' => Telephone::normaliser($request->input('num_tel'))]);

        // Les réponses aux questions (q1, q2...) ne sont ni validées ni enregistrées
        $valide = $request->validate(
            InscriptionParticipant::regles() + ['accept_cgu' => ['accepted']],
            InscriptionParticipant::messages() + [
                'accept_cgu.accepted' => "tu dois accepter les conditions d'utilisation et la politique de confidentialité.",
            ]
        );

        $participant = InscriptionParticipant::creer($valide, rgpd: true);

        Cookie::queue(self::COOKIE, $participant->uid, self::DUREE_COOKIE_MINUTES);

        return redirect()->route('inscription.resultat');
    }

    public function resultat(Request $request)
    {
        $participant = $this->participantInscrit($request);

        if (!$participant) {
            return redirect()->route('inscription');
        }

        return view('telethon.inscription_resultat', [
            'participant' => $participant,
            'equipe' => $participant->team,
        ]);
    }

    /** Participant mémorisé par le cookie, s'il existe encore. */
    private function participantInscrit(Request $request): ?User
    {
        $uid = $request->cookie(self::COOKIE);

        return $uid ? User::participants()->with('team')->find($uid) : null;
    }
}
