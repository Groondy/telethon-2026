<?php

return [
    // Clé de l'affichage télé : /telethon/tele?cle=…  (vide = écran désactivé)
    'tele_cle' => env('TELETHON_TELE_CLE', ''),

    // Programme de la semaine sur l'accueil : une entrée par jour (date => activités [heure, titre]).
    // Activités d'exemple, à remplacer par le vrai programme.
    'programme' => [
        '2026-12-03' => [['20h', "Soirée d'ouverture"]],
        '2026-12-04' => [],
        '2026-12-05' => [['10h', 'Perm petit déj X dessin animé'], ['20h', 'Taverne']],
        '2026-12-06' => [['11h', "Atelier Cuis'mine"]],
        '2026-12-07' => [['21h', 'Karaoké X Just Dance']],
        '2026-12-08' => [['20h', 'Soirée Pascal Pro (JT)']],
        '2026-12-09' => [['20h', 'Enchère X Fermeture']],
    ],
];
