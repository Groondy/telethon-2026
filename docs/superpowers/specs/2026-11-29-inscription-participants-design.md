# Inscription des participants sans compte — conception

Date : 29/11/2026 · Branche : `telethon`

## Objectif

Le site sert à un événement Téléthon. Les **participants ne se connectent pas** : ils s'inscrivent
eux-mêmes sur leur téléphone (prénom, nom, téléphone + questions « pour l'ambiance ») et sont placés
dans une équipe au hasard, de façon à garder des équipes de même taille.
**Seuls les admins (organisateurs) se connectent**, pour accéder au dashboard.

Critères de réussite :
- un visiteur s'inscrit sans compte et voit son équipe ;
- les équipes ne diffèrent jamais de plus d'une personne (hors inscriptions simultanées) ;
- un même numéro ne peut pas s'inscrire deux fois ;
- un admin peut ajouter un participant depuis le dashboard ;
- les admins n'apparaissent ni dans la liste du dashboard ni dans les classements ;
- il n'existe plus d'inscription publique avec e-mail et mot de passe.

## Choix validés

| Sujet | Décision |
|---|---|
| Qui remplit le formulaire | Le participant, sur une page publique |
| Ajout par un admin | Oui, en secours, depuis le dashboard |
| Questions | Écrites dans le code ; réponses ni vérifiées ni enregistrées |
| Doublons | Refusés, sur le numéro de téléphone normalisé |
| Accueil | « Je m'inscris » ; connexion admin via « Espace organisateurs » ; rien de personnalisé |
| Fin du questionnaire | Page « Tu es dans l'équipe X » ; cookie 60 jours qui renvoie vers ce résultat |
| Comptes admins | Commande artisan ; `/register` désactivé |
| Stockage | Participants dans `users` (approche 1), e-mail rendu facultatif |

## 1. Inscription et équipes

**Routes** (publiques) :
- `GET /inscription` → formulaire ; si le cookie d'inscription désigne un participant existant, redirection vers le résultat.
- `POST /inscription` → validation, création, affectation d'équipe, pose du cookie, redirection vers le résultat.
- `GET /inscription/resultat` → page résultat ; sans cookie valide, redirection vers `/inscription`.
- `/telethon/questions` est désactivée (route commentée) : le repli `Route::fallback` la renvoie vers `/`.
  Sa vue `telethon/questions.blade.php` est remplacée par la nouvelle vue d'inscription.

**Formulaire** (`resources/views/telethon/inscription.blade.php`, mise en page `layouts.telethon`, classes de `telethon_form.scss`) :
- prénom, nom, téléphone : obligatoires ;
- 2 ou 3 questions d'exemple dans un bloc clairement commenté « QUESTIONS À ÉCRIRE ». Leurs réponses sont envoyées
  avec le formulaire mais le serveur ne les lit pas et ne les enregistre pas ;
- case CGU + confidentialité obligatoire (consentement RGPD pour le téléphone).

**Téléphone** — normalisation avant validation :
- suppression des espaces, points, tirets ; `+33` ou `0033` en tête → `0` ;
- format attendu : `^0[1-9][0-9]{8}$` ; message « Numéro de téléphone invalide (10 chiffres) » ;
- stocké normalisé dans `users.num_tel`, unique ; message « Ce numéro est déjà inscrit ».
- La normalisation et les règles sont partagées entre l'inscription, l'ajout admin et la modification admin
  (une seule fonction, pas de copie).

**Équipe** : `Team::getSmallestTeams()` renvoie les équipes les moins remplies (participants seulement) ;
on en tire une au hasard (`->random()`). S'il n'existe aucune équipe : erreur explicite, pas de plantage.

**Résultat** (`resources/views/telethon/inscription_resultat.blade.php`) : « Tu es dans l'équipe **Label** ! »,
logo `/images/telethon/logo_{uid}.png`, couleur de l'équipe.

**Cookie** : `telethon_inscription`, chiffré par Laravel (comportement par défaut), contient l'`uid` du participant, durée 60 jours.

## 2. Dashboard et admins

**Migration** (`users`) : `email` nullable (reste unique) ; index unique sur `num_tel` (plusieurs `NULL` autorisés).

**Admin** = utilisateur ayant le rôle organisateur de l'entité `telethon` (relation existante `organizerWithinEntities`).
Nouveau filtre `User::scopeParticipants()` qui exclut ces comptes, appliqué :
- à la liste et à la recherche du dashboard ;
- au top 5 de l'accueil et au classement de la page télé ;
- au comptage des équipes dans `Team::getSmallestTeams()`.

**Dashboard** :
- colonne Téléphone, affichée `06 12 34 56 78` ; la recherche porte aussi sur le numéro ;
- bouton « Ajouter un membre » au-dessus du tableau → cadre `<dialog>` (prénom, nom, téléphone) ;
  `POST /telethon/membres` (admin) ; mêmes règles que l'inscription ; message
  « Prénom Nom a été ajouté(e) dans l'équipe Label. » ;
  en cas d'erreur, retour au dashboard avec un sac d'erreurs nommé `ajout` : le cadre se rouvre avec les erreurs et la saisie ;
- page « Modifier » : champ téléphone en plus (même normalisation, unicité hors la personne elle-même ; vide autorisé
  pour les comptes existants sans numéro).

**Création des admins** : commande `php artisan telethon:admin {prenom} {nom} {email}` ; mot de passe demandé sans affichage
(8 caractères minimum) ; crée l'entité `telethon`, le rôle organisateur et son lien s'ils manquent ; si l'e-mail existe,
donne le rôle au compte (et met à jour son mot de passe).

**Inscription avec compte** : routes `GET/POST /register` commentées (« HypAIR désactivé pour le Téléthon ») ;
lien « Créer un compte » retiré de la page de connexion. `LoginController::register` et `register.blade.php` deviennent
du code mort, signalé et non supprimé.

## 3. Accueil

- En-tête : « Se connecter » → « Je m'inscris » (`/inscription`) pour les visiteurs ; un admin connecté garde « Admin » et « Se déconnecter ».
- Bloc du haut (`hero`) et bandeau : affichés pour tous (aujourd'hui masqués quand on est connecté) ; bouton principal « Je m'inscris ».
- Badge « ★ MON ÉQUIPE » et bloc « Ton score personnel » : mis en commentaire Blade ; calculs `personalPoints` /
  `personalRanking` retirés de `TelethonController::index`. Correction de la balise `</section>` orpheline de ce bloc.
- Pied de page de l'accueil et de `layouts.telethon` : lien « Espace organisateurs » → `/login`.
- La modification locale non commitée de `home.blade.php` est conservée : on édite le fichier tel quel.

## Hors périmètre

Suppression de participant depuis le dashboard ; « Mot de passe oublié » ; personnalisation de l'accueil ;
enregistrement des réponses aux questions ; réécriture des CGU (PDF).

## Tests

Tests de fonctionnalité (base SQLite en mémoire, `RefreshDatabase`) :
- inscription : création, équipe affectée, cookie posé, redirection ; numéro normalisé (`+33 6 12…` → `0612…`) ;
  numéro invalide refusé ; doublon refusé (même tapé autrement) ; cookie → `/inscription` renvoie au résultat ;
  cookie d'un participant supprimé ignoré ;
- équilibre : 4 équipes, 8 inscriptions → 2 par équipe ; admins non comptés ;
- ajout admin : succès + équipe ; erreurs dans le sac `ajout` ; refusé à un non-admin ;
- modification : téléphone modifiable, doublon refusé, numéro inchangé accepté ;
- commande `telethon:admin` : crée un admin capable d'ouvrir le dashboard ;
- admins exclus de la liste du dashboard ;
- `/register` et `/telethon/questions` redirigent vers `/` ;
- les 12 tests existants restent verts (adaptés si besoin).

Puis vérification manuelle sur le serveur de développement (curl + navigateur pour le cadre et le rendu).
