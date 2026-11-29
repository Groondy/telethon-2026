# Envoyer une mise à jour du site Téléthon

Le site tourne sur le serveur dans `~/telethon` (utilisateur `air`), dans un conteneur Docker derrière Traefik.
Le code est envoyé avec `rsync`, l'image est reconstruite sur le serveur.

Dans les commandes, remplace `SERVEUR` par l'adresse de ton serveur.

> **Ne jamais envoyer** `storage/`, `.env` ni `database/database.sqlite` : sur le serveur, ce sont les
> **vraies données** (inscriptions, points, sessions) et la configuration de production. La commande
> ci-dessous les exclut, ne la modifie pas.

## 1. Sur ton PC : compiler et envoyer

```bash
cd ~/code/telethon2026/HYPAIR
npx vite build --config vite.config.local.js
rsync -az --delete \
  --exclude .git --exclude node_modules --exclude vendor \
  --exclude /storage --exclude /.env --exclude '/database/*.sqlite*' \
  ./ air@SERVEUR:~/telethon/
```

- Le `cd` est indispensable : avec `--delete`, le serveur devient une copie exacte du dossier d'où tu lances
  la commande (les fichiers exclus ci-dessus ne sont jamais supprimés).
- Le build Vite est nécessaire dès qu'un fichier CSS, JS ou une image de `resources/` a changé. Dans le doute, fais-le toujours.

## 2. Sur le serveur : sauvegarder puis reconstruire

```bash
ssh air@SERVEUR
cd ~/telethon
sudo cp storage/database.sqlite ~/sauvegarde-$(date +%F-%H%M).sqlite
docker compose up -d --build
```

Au démarrage, le conteneur applique tout seul les nouvelles migrations et vide les caches de Laravel.

## 3. Vérifier

```bash
docker compose ps                      # site_telethon doit être « Up » puis « healthy »
docker compose logs --tail=30          # pas de ligne « ERROR »
```

Puis ouvre https://telethon.imt-ne.fr (rafraîchis avec Ctrl+F5) et vérifie la page modifiée.

## Cas particuliers

| Tu as modifié… | À faire |
|---|---|
| Seulement le `.env` du serveur | `docker compose up -d --force-recreate` (pas besoin de `rsync`) |
| `composer.json` (nouveau paquet PHP) | Rien de plus : `--build` réinstalle les dépendances |
| Une migration | Rien de plus : elle est appliquée au démarrage |

## Si ça ne marche plus

1. Lire l'erreur : `docker compose logs --tail=100`
2. Corriger sur ton PC, puis recommencer les étapes 1 et 2.
3. Si les données ont été abîmées, remettre la sauvegarde :
   ```bash
   docker compose stop
   sudo cp ~/sauvegarde-AAAA-MM-JJ-HHMM.sqlite storage/database.sqlite
   sudo chown 33:33 storage/database.sqlite
   docker compose start
   ```

## Ménage (facultatif)

Chaque reconstruction laisse une ancienne image. Pour libérer de la place : `docker image prune -f`.
