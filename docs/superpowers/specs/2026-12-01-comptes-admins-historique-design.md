# Comptes admins individuels et historique des actions — conception

Date : 01/12/2026 · Branche : `telethon`

## Objectif

Environ 40 organisateurs (admins) utilisent le dashboard pendant le Téléthon, chacun sur son téléphone.
Chacun a **son propre compte**, créé avec un **code d'invitation personnel**, et **chaque action d'admin
est enregistrée** (qui, quoi, quand) pour savoir qui a fait quoi.

Critères de réussite :
- une personne munie d'un code valide crée son compte admin et arrive sur le dashboard ;
- un code ne sert qu'une fois ; un code faux, déjà utilisé ou annulé est refusé ;
- toute action d'admin listée au § 3 crée une ligne d'historique avec l'admin et l'heure ;
- la page Historique liste ces lignes, de la plus récente à la plus ancienne, filtrables par admin ;
- chaque ajout de points affiche le nom de l'admin qui l'a fait (« inconnu » pour les anciens) ;
- 50 codes sont générés au déploiement, et Baptiste peut en générer d'autres à tout moment ;
- « Mot de passe oublié ? » renvoie vers Baptiste ;
- Baptiste peut retirer l'accès à un admin sans effacer ce qu'il a fait.

## Choix validés

| Sujet | Décision |
|---|---|
| Comptes | Un compte par personne (pas de compte partagé) |
| Droits | Tous les admins ont les mêmes droits |
| Création | Code d'invitation personnel, à usage unique, anonyme (non lié à un nom) |
| Identifiant | E-mail + mot de passe |
| Nombre de codes | 50 au déploiement ; d'autres à la demande avec la même commande |
| Mot de passe oublié | Le site affiche seulement « Contacte Baptiste » ; aucun e-mail envoyé |
| Actions suivies | Points, participants, dons, articles, objectifs |
| Consultation | Page « Historique » visible par tous les admins + nom de l'admin sur chaque ajout de points |
| Appareils | Téléphone personnel de chaque admin |

## 1. Codes d'invitation et inscription des admins

**Table `codes_admin`** : `uid` (uuid), `code_hash` (SHA-256 du code), `user_uid` (nullable : compte créé par le code),
`utilise_le` (nullable), `annule_le` (nullable), `timestamps`.
Seul le haché est stocké : le code en clair n'est affiché qu'une fois, à sa génération.

**Format d'un code** : 8 caractères en deux groupes, `K7P2-XM9Q`, tirés de `Str::random`/`random_int` parmi
les majuscules et chiffres sans caractères ambigus (pas de `0 O 1 I L`). La saisie ignore la casse, les espaces et le tiret.

**Page publique `GET /organisateurs/inscription`** (mise en page `layouts.telethon`, classes de `telethon_form.scss`) :
- champs : code, prénom, nom, e-mail, mot de passe (8 caractères minimum) et confirmation ;
- `POST /organisateurs/inscription` : seuls les codes faux sont comptés, 10 par minute et par IP, contre l'essai de codes au hasard
  (une salle entière derrière le même Wi-Fi peut s'inscrire en même temps) ; au-delà : « trop de codes essayés : réessaie dans une minute. » ;
- l'e-mail est enregistré en minuscules ; la connexion et `telethon:admin` le comparent aussi en minuscules ;
- code invalide, déjà utilisé ou annulé → « Ce code n'est pas valable. » (même message dans tous les cas) ;
- e-mail déjà utilisé par un compte → « Un compte existe déjà avec cet e-mail. » ;
- en une transaction : création du compte, rôle organisateur de l'entité `telethon` (même logique que
  `telethon:admin`, factorisée et non copiée), code marqué utilisé avec le `user_uid` ;
- l'admin est connecté automatiquement puis redirigé vers le dashboard ; ligne d'historique « compte créé ».
- La page de connexion gagne un lien « J'ai un code d'organisateur » vers cette page.

**Mot de passe oublié** : la page de connexion affiche « Mot de passe oublié ? Contacte Baptiste. » (texte simple,
sans lien ni formulaire). Baptiste remet un mot de passe avec `telethon:admin {prenom} {nom} {email}`, qui met déjà
à jour le mot de passe d'un compte existant, et le communique à l'admin.

**Commandes artisan** (sur le serveur, pour Baptiste) :
- `telethon:codes {nombre}` : génère N codes d'invitation et les affiche une seule fois. Lancée avec 50 sur le serveur
  au déploiement (les codes de la base de développement ne servent pas en production), puis relancée au besoin pour de nouveaux admins ;
- `telethon:codes --annuler` : annule tous les codes d'invitation non utilisés ;
- `telethon:admins` : liste les admins (nom, e-mail, date de création, nombre d'actions) et le nombre de codes d'invitation encore utilisables ;
- `telethon:retirer-admin {email}` : retire le rôle organisateur et remplace le mot de passe par une valeur aléatoire.
  Le compte est gardé pour que l'historique reste lisible ;
- `telethon:admin` (existante) reste disponible ; elle sert aussi à remettre un mot de passe oublié.

## 2. Historique

**Table `historique_admin`** : `uid` (uuid), `admin_uid` (nullable, clé étrangère vers `users`, `nullOnDelete`),
`admin_nom` (texte : prénom et nom au moment de l'action), `action` (code court, voir § 3),
`description` (texte lisible), `created_at`.
La description est écrite en clair au moment de l'action (« 150 points à Léa Martin — Crêpe, payé ») :
elle reste lisible même si le participant, l'article ou l'admin est supprimé ensuite.

**Enregistrement** : une seule fonction `Historique::noter(string $action, string $description)` qui lit l'admin
connecté. Elle est appelée après chaque action réussie, dans la même transaction quand l'action en a une.

**Page `GET /telethon/historique`** (admins seulement, même contrôle que le dashboard) :
- tableau Heure · Admin · Action · Détail, du plus récent au plus ancien, 50 lignes par page ;
- filtre par admin (liste déroulante) ;
- lisible sur téléphone (le tableau défile horizontalement, comme le dashboard) ;
- lien « Historique » depuis le dashboard.

## 3. Actions enregistrées

| Action | Code | Détail enregistré |
|---|---|---|
| Ajout de points | `points.ajout` | points, participant, justificatif (article ou « Ajout manuel »), payé ou non |
| Ajout de participant | `participant.ajout` | nom et équipe |
| Modification de participant | `participant.modification` | champs changés, ancienne → nouvelle valeur |
| Suppression de participant | `participant.suppression` | nom, équipe, total de points supprimés |
| Montant des dons | `dons.modification` | ancien → nouveau montant |
| Objectifs | `objectif.ajout` / `.modification` / `.suppression` | titre et montant (avant → après pour une modification) |
| Articles | `article.ajout` / `.modification` / `.suppression` | nom et prix ou points (avant → après pour une modification) |
| Création de compte admin | `admin.inscription` | nom et e-mail |

Une modification sans aucun changement n'est pas enregistrée.
Les commandes artisan (retrait d'admin, codes) ne passent pas par l'historique : elles sont lancées par Baptiste sur le serveur.

## 4. Auteur des points

**Migration** : colonne `admin_uid` (nullable, clé étrangère vers `users`, `nullOnDelete`) sur `points_telethon`,
remplie par `addPoints`. Les lignes existantes restent à `NULL`.

**Page « Modifier » d'un participant** (`edit_user.blade.php`) : nouvelle section « Points » qui liste ses ajouts,
du plus récent au plus ancien : date et heure, points, justificatif, payé, admin (« inconnu » si `NULL`).
Aujourd'hui aucune page ne détaille les points d'un participant (le dashboard n'affiche que son total).

## Hors périmètre

Envoi d'e-mails ; niveaux de droits différents ; annulation d'une action depuis l'historique ;
historique des connexions ; limite de débit sur `/login` (absente aujourd'hui, à traiter à part) ;
mention de l'historique dans la politique de confidentialité (à voir avec le BDH).

## Tests

Tests de fonctionnalité (base SQLite en mémoire, `RefreshDatabase`) :
- inscription admin : code valide → compte, rôle, connexion, accès au dashboard, code marqué utilisé ;
  code réutilisé, faux ou annulé refusé ; saisie en minuscules et sans tiret acceptée ; e-mail déjà pris refusé ;
- page de connexion : affiche « Mot de passe oublié ? Contacte Baptiste. » ;
- commandes : `telethon:codes 3` crée 3 codes utilisables, une 2e exécution en ajoute 3 autres ; `--annuler` rend inutilisables ceux qui restent ;
  `telethon:retirer-admin` → plus d'accès au dashboard, historique conservé ;
- historique : chaque action du § 3 crée une ligne avec le bon admin et le bon code ; modification sans changement → pas de ligne ;
  la ligne reste lisible après suppression du participant ;
- page Historique : réservée aux admins ; filtre par admin ;
- points : `admin_uid` rempli ; la page « Modifier » affiche l'admin, et « inconnu » pour une ligne sans auteur ;
- les tests existants restent verts (`ExampleTest` échoue déjà avant ce travail).

Puis vérification manuelle sur le serveur de développement (inscription avec un code sur téléphone, page Historique).
