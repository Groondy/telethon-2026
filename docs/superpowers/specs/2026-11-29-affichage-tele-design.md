# Affichage télé (vidéoprojecteur) — conception

Date : 29/11/2026 · Branche : `telethon`

## Objectif

Une page plein écran 16:9, projetée pendant les soirées, qui montre l'avancée globale du Téléthon
et **se met à jour toute seule, sans rechargement visible**, quand un admin ajoute des points.

Critères de réussite :
- la page s'ouvre sur le PC du projecteur avec une adresse secrète, sans compte ;
- elle affiche le logo TV-Thon, le classement des équipes, le top 10 des participants,
  l'argent récolté (100 points = 1 €) avec sa barre vers le prochain objectif, et les objectifs ;
- un ajout de points dans le dashboard apparaît à l'écran en 5 s au plus, sans clignotement ni rechargement ;
- quand le total franchit un objectif, une annonce plein écran « Objectif débloqué » s'affiche quelques secondes ;
- un admin gère les objectifs (ajout, modification, suppression) depuis le dashboard ;
- le tout est lisible de loin sur un vidéoprojecteur 1920×1080.

## Choix validés

| Sujet | Décision |
|---|---|
| Accès | Adresse secrète `?cle=…`, sans connexion |
| Mise à jour | Rendu Blade + appel JSON toutes les 5 s, mise à jour du DOM en JS simple (pas de Vue, pas de websockets) |
| Objectifs à l'écran | Le dernier objectif débloqué + les 3 suivants |
| Gestion des objectifs | Section dans le dashboard admin |
| Classement général | Top 10, « Prénom N. », bloc de rang à la couleur de l'équipe |
| Style | « Breaking news » à la charte du site (néo-brutal), fond turquoise, sans logos d'équipe |
| Animations | Chiffres qui défilent, barres qui s'allongent, lignes qui glissent + annonce plein écran |
| Bandeau défilant | Messages automatiques uniquement |

Maquette de référence : `.superpowers/brainstorm/…/content/maquette-a-site.html`, variante 1 (turquoise).
Le dossier `.superpowers/` est local et non suivi : la description ci-dessous fait foi.

## 1. Accès par clé secrète

- Nouvelle variable `.env` : `TELETHON_TELE_CLE` (ajoutée vide à `.env.example`), lue via `config('telethon.tele_cle')`
  (nouveau fichier `config/telethon.php`).
- `GET /telethon/tele?cle=…` et `GET /telethon/tele/donnees?cle=…` : si la clé configurée est vide,
  ou si la clé reçue est absente ou différente (`hash_equals`), réponse **404**.
- L'ancienne exigence de connexion admin sur `/telethon/tele` disparaît.

## 2. Données (`TeleController` ou méthodes de `TelethonController`)

Un seul calcul, partagé par la page et la route JSON, qui renvoie :

```json
{
  "total_euros": 1284.5,
  "equipes": [{"uid":"e3","label":"Père Fouras","couleur":"#70c247","points":48200}, …],
  "top10": [{"uid":"…","nom":"Baptiste J.","couleur":"#70c247","equipe":"Père Fouras","points":9800}, …],
  "objectif_atteint": {"id":1,"titre":"Karaoké du BDH","somme":1000} ,
  "objectifs_suivants": [{"id":2,"titre":"Rasage de Baptiste","somme":1500}, …],
  "derniers_points": [{"nom":"Baptiste J.","equipe":"Père Fouras","points":500}, …]
}
```

- **Total** : somme de tous les `points_telethon.nb_points` des participants ÷ 100 (les admins sont exclus partout,
  via `User::participants()`).
- **Équipes** : toutes, triées par points décroissants (équipe sans points = 0).
- **Top 10** : participants triés par points décroissants puis par nom ; nom affiché = prénom + initiale du nom + « . ».
  Les participants à 0 point n'apparaissent pas.
- **Objectifs** : un objectif est atteint si `somme <= total` (calculé, la colonne `completed` n'est pas utilisée).
  `objectif_atteint` = le plus élevé des atteints (ou `null`), `objectifs_suivants` = les 3 plus bas non atteints.
- **Derniers points** : les 5 ajouts les plus récents (`created_at`), positifs, de participants.
- `objectif_atteint` peut être `null`, `objectifs_suivants` vide : la page doit l'afficher proprement.

## 3. Page `/telethon/tele`

Vue `telethon/tele.blade.php` réécrite, feuille `resources/css/telethon_tele.scss` réécrite,
script `resources/js/telethon_tele.js` (nouveau). Charte : Montserrat, jaune `#ffc914`, turquoise `#13b4bc`,
rose `#a90f58`, crème `#fff9ec`, noir `#101010`, bordures noires épaisses, ombres décalées.
Tailles en unités relatives à la largeur de l'écran pour tenir en 16:9 sans défilement.

De haut en bas :
1. **Bandeau jaune** : logo TV-Thon, pastille rose « ● EN DIRECT » (point clignotant),
   « Édition spéciale · Téléthon 2026 », horloge HH:MM (mise à jour côté navigateur).
2. **Zone centrale turquoise**, deux colonnes :
   - gauche : étiquette « Classement des équipes » ; une barre horizontale par équipe (rang, nom, barre à la
     couleur de l'équipe, longueur proportionnelle au leader, points dans la barre ; 1er rang en jaune + 👑).
     Dessous : étiquette « Objectifs », pastille verte « ✅ dernier débloqué · montant », puis les 3 suivants
     en cartes (le prochain en jaune 🎯).
   - droite : étiquette « Top 10 participants » ; 10 lignes blanches bordées, bloc de rang à la couleur
     de l'équipe, nom, points ; 1re ligne en jaune.
3. **Bandeau blanc** : étiquette rose « Récolté », total en €, barre rose vers le prochain objectif,
   « Prochain palier : X € » (ou « Tous les objectifs sont atteints ! »).
4. **Bandeau noir défilant** « FLASH », texte jaune, messages séparés par ★.

La barre d'argent va de l'objectif atteint précédent (ou 0) au prochain objectif.

## 4. Mise à jour en direct (`telethon_tele.js`)

- Les données initiales sont injectées dans la page (JSON dans un `<script type="application/json">`)
  pour que le JS et le rendu serveur partent du même état.
- Toutes les 5 s : `fetch('/telethon/tele/donnees?cle=…')`. En cas d'erreur réseau ou de réponse non 200,
  on garde l'affichage et on réessaie au tour suivant (aucune erreur visible).
- Mise à jour sans recréer la page :
  - nombres : défilement de l'ancienne à la nouvelle valeur (~1 s) ;
  - barres : transition CSS de la largeur ;
  - classements (équipes et top 10) : les éléments sont identifiés par `uid`, réordonnés,
    le déplacement est animé (technique FLIP) ; un nouvel entrant dans le top 10 apparaît en fondu ;
  - objectifs : liste reconstruite si elle change.
- **Annonce plein écran** : si un objectif devient atteint entre deux appels (jamais au premier chargement),
  calque rose plein écran « BREAKING NEWS / Objectif débloqué ! / 🎉 titre · montant » pendant ~6 s.
  Plusieurs objectifs franchis d'un coup : annoncés l'un après l'autre.
- **Bandeau FLASH**, messages reconstruits à chaque mise à jour :
  - « +N pts pour Prénom N. (Équipe) » pour chaque dernier ajout ;
  - « Plus que X € avant : titre » (si un objectif suivant existe) ;
  - « Équipe conserve la tête » — ou « Équipe passe en tête ! » si le leader a changé depuis l'appel précédent ;
  - « 100 points = 1 € reversé au Téléthon ».
  Le texte change à la fin d'un passage pour ne pas sauter en cours de défilement.

## 5. Gestion des objectifs dans le dashboard

- Nouvelle section « Objectifs » dans `telethon/dashboard.blade.php`, réservée aux admins (même contrôle
  que le reste du dashboard) : liste triée par montant, formulaire d'ajout (titre, montant en € entier ≥ 1),
  modification et suppression (avec confirmation).
- Routes : `POST /telethon/objectifs`, `POST /telethon/objectifs/{goal}/update`, `DELETE /telethon/objectifs/{goal}`,
  sur le modèle des routes existantes du dashboard.
- Validation : titre requis (≤ 100 caractères), montant entier ≥ 1. Pas de description (le champ existe mais n'est pas affiché).

## 6. Build

- Ajouter `resources/css/telethon_tele.scss` et `resources/js/telethon_tele.js` à `input` dans `vite.config.js`
  (aujourd'hui `telethon_tele.scss` n'y est pas : la page n'aurait pas de style en production).
- Police Montserrat chargée depuis Google Fonts comme `telethon.scss`.

## 7. Tests (`tests/Feature/TelethonTeleTest.php`, `TelethonObjectifsTest.php`)

- Page et route JSON : 404 sans clé, avec mauvaise clé, et si la clé n'est pas configurée ; 200 avec la bonne clé, sans connexion.
- JSON : total en € (100 pts = 1 €), ordre des équipes, top 10 limité à 10 et trié, format « Prénom N. »,
  admins exclus du total et des classements, objectif atteint / suivants corrects (bornes `=`), 5 derniers ajouts.
- Objectifs : un admin ajoute, modifie, supprime ; un visiteur non admin est refusé ; validation des champs.
- Le JS (animations, annonce, bandeau) est vérifié à la main dans le navigateur : ajout de points depuis
  le dashboard dans un autre onglet, franchissement d'un objectif, coupure du serveur puis reprise.

## Hors périmètre / signalé sans y toucher

- Code probablement mort : `resources/js/dashboard/tele.vue`, `resources/js/components/Dashbord.vue`,
  la route `/telethon/don`, le modèle `Donation` et la section « Donnation » commentée du dashboard.
- Colonne `goals.completed` : laissée telle quelle, non utilisée.
- Messages saisis à la main dans le bandeau : pourront être ajoutés plus tard.
