<?php

return [
    // Clé de l'affichage télé : /telethon/tele?cle=…  (vide = écran désactivé)
    'tele_cle' => env('TELETHON_TELE_CLE', ''),

    // Programme de la semaine sur l'accueil : une entrée par jour (date => activités [heure, titre]).
    // Activités d'exemple, à remplacer par le vrai programme.
    'programme' => [
        '2026-12-03' => [['12h', 'Lancement et tirage des équipes'], ['18h', 'Question pour un champion']],
        '2026-12-04' => [['18h30', 'Burger Quiz géant']],
        '2026-12-05' => [['14h', 'Énigmes et défis du Fort']],
        '2026-12-06' => [['17h', 'Ciné dessin animé']],
        '2026-12-07' => [['19h', 'Tournoi de jeux vidéo']],
        '2026-12-08' => [['12h', 'Ateliers créatifs'], ['20h', 'Animation surprise']],
        '2026-12-09' => [['18h', 'Grande finale et annonce du total']],
    ],
];
