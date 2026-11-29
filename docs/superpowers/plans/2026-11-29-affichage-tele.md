# Affichage télé — plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Réécrire `/telethon/tele` en écran de projection « Breaking news » à la charte du site, accessible par clé secrète, mis à jour toutes les 5 s sans rechargement, avec gestion des objectifs dans le dashboard.

**Architecture:** Une classe `App\Support\AffichageTele` calcule toutes les données (total, équipes, top 10, objectifs, derniers points). La page Blade ne contient que la structure et ces données en JSON ; un module JS les affiche, puis interroge `/telethon/tele/donnees` toutes les 5 s et met à jour le DOM (nombres qui défilent, lignes qui glissent, annonce plein écran). La logique pure du JS (formats, progression, objectifs franchis, messages du bandeau) est dans un module `.mjs` testé avec `node --test`.

**Tech Stack:** Laravel (PHP), Blade, SCSS compilé par Vite, JavaScript sans framework, PHPUnit (SQLite en mémoire), `node:test` (Node 26, aucune dépendance).

**Spec:** `docs/superpowers/specs/2026-11-29-affichage-tele-design.md`

## Global Constraints

- Répondre et commenter en français ; noms de variables et commentaires en français comme le reste du code Téléthon.
- 100 points = 1 €. Les admins (rôle sur l'entité `telethon`) sont exclus du total, des équipes et du top 10 : toujours partir de `User::participants()`.
- Clé : `TELETHON_TELE_CLE` dans `.env` (jamais commitée), lue par `config('telethon.tele_cle')`. Clé vide, absente ou fausse → 404.
- Mise à jour toutes les 5 s ; une erreur réseau ne doit rien afficher et ne rien casser.
- Charte : Montserrat ; `--yellow:#ffc914; --turquoise:#13b4bc; --pink:#a90f58; --cream:#fff9ec; --black:#101010; --green:#91c51f` ; bordures noires épaisses, ombres noires décalées ; fond turquoise ; **pas de logos d'équipe**.
- Top 10 : « Prénom N. », participants à 0 point exclus. Objectifs : le dernier atteint + les 3 suivants ; atteint si `somme <= total`.
- Tout texte venant de la base est inséré avec `textContent` (jamais `innerHTML`).
- Compiler avec `npx vite build --config vite.config.local.js` (le `vite.config.js` suivi n'a pas le plugin Vue). Ne jamais commiter `vite.config.local.js`.
- `tests/Feature/ExampleTest` échoue déjà (pas de `RefreshDatabase`) : échec connu, ne pas le corriger.
- **Commits : uniquement si Baptiste a donné son accord pour ce plan ; jamais de `git push`.** Les étapes « Commit » sont à sauter sinon.

## Review Focus

1. Un admin qui a des points (ajoutés par erreur) : ils ne comptent ni dans le total, ni dans son équipe, ni dans le top 10 → test en tâche 1.
2. Points négatifs (correction) : le total baisse, l'ajout négatif n'apparaît pas dans le bandeau ; si le total repasse sous un objectif, aucune annonce n'est déclenchée → tests en tâches 1 et 3.
3. Aucun objectif en base, ou tous atteints : `objectif_atteint` null / `objectifs_suivants` vide, la page s'affiche, la barre est pleine et dit « Tous les objectifs sont atteints ! » → tests en tâches 1, 3 et 4.
4. Titre d'objectif ou nom contenant `</script>` ou du HTML : pas d'injection dans la page → test en tâche 4.
5. Paramètre `cle` envoyé en tableau (`?cle[]=x`) ou soirée qui démarre à 0 point (division par zéro pour les barres) → tests en tâches 1 et 3.

---

## Fichiers

| Fichier | Rôle |
|---|---|
| `config/telethon.php` (créé) | Lit `TELETHON_TELE_CLE` |
| `.env.example` (modifié) | Documente la variable |
| `app/Support/AffichageTele.php` (créé) | Vérification de la clé + calcul de toutes les données |
| `app/Http/Controllers/TelethonController.php` (modifié) | `tele`, `teleDonnees`, objectifs, `dashboard` passe `$goals` |
| `routes/web.php` (modifié) | Route JSON + 3 routes objectifs |
| `resources/views/telethon/tele.blade.php` (réécrit) | Structure de l'écran + données JSON |
| `resources/css/telethon_tele.scss` (réécrit) | Style de l'écran |
| `resources/js/telethon_tele/logique.mjs` (créé) | Fonctions pures (formats, progression, objectifs franchis, messages) |
| `resources/js/telethon_tele.js` (créé) | Affichage, animations, interrogation toutes les 5 s |
| `resources/views/telethon/dashboard.blade.php` (modifié) | Section « Objectifs » + lien vers l'écran avec la clé |
| `resources/css/telethon_admin.scss` (modifié) | Mise en forme de la section objectifs |
| `vite.config.js` (modifié) | Ajoute la feuille et le script de l'écran aux entrées |
| `tests/Feature/TelethonTeleTest.php` (créé) | Clé, JSON, page |
| `tests/Feature/TelethonObjectifsTest.php` (créé) | Gestion des objectifs |
| `tests/js/telethon_tele.test.mjs` (créé) | Tests de `logique.mjs` |

---

### Task 1 : Clé secrète, calcul des données et route JSON

**Files:**
- Create: `config/telethon.php`, `app/Support/AffichageTele.php`, `tests/Feature/TelethonTeleTest.php`
- Modify: `.env.example`, `app/Http/Controllers/TelethonController.php`, `routes/web.php`

**Interfaces:**
- Produces: `AffichageTele::cleValide(mixed $cle): bool` ; `AffichageTele::donnees(): array` (forme ci-dessous) ;
  route nommée `tele.donnees` → `GET /telethon/tele/donnees?cle=…` (JSON, `Cache-Control: no-store`).
- Forme de `donnees()` :
  ```
  total_euros: float
  equipes: [{uid, label, couleur, points:int}]           // toutes, points desc puis label asc
  top10: [{uid, nom:"Prénom N.", couleur, equipe, points:int}]  // ≤ 10, points > 0
  objectif_atteint: {id, titre, somme:int} | null
  objectifs_suivants: [{id, titre, somme:int}]           // ≤ 3, somme asc
  derniers_points: [{nom, equipe, points:int}]           // ≤ 5, plus récents d'abord, points > 0
  ```

- [ ] **Step 1 : Écrire les tests (ils doivent échouer)**

`tests/Feature/TelethonTeleTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\points_telethon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonTeleTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        config(['telethon.tele_cle' => 'cle-secrete']);
    }

    private function participant(string $prenom, string $nom, string $equipe, int ...$points): User
    {
        $user = User::factory()->create(['prenom' => $prenom, 'nom' => $nom, 'team_uid' => $equipe]);
        foreach ($points as $nb) {
            points_telethon::create(['user_uid' => $user->uid, 'nb_points' => $nb, 'justificatif' => '']);
        }
        return $user;
    }

    private function donnees(): array
    {
        return $this->getJson('/telethon/tele/donnees?cle=cle-secrete')->assertOk()->json();
    }

    // ---------- Clé ----------

    public function test_sans_cle_ou_mauvaise_cle_404(): void
    {
        $this->get('/telethon/tele/donnees')->assertNotFound();
        $this->get('/telethon/tele/donnees?cle=fausse')->assertNotFound();
        $this->get('/telethon/tele/donnees?cle[]=cle-secrete')->assertNotFound(); // Review Focus 5
    }

    public function test_cle_non_configuree_404_meme_avec_cle_vide(): void
    {
        config(['telethon.tele_cle' => '']);
        $this->get('/telethon/tele/donnees?cle=')->assertNotFound();
    }

    public function test_bonne_cle_sans_connexion(): void
    {
        $this->getJson('/telethon/tele/donnees?cle=cle-secrete')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonStructure(['total_euros', 'equipes', 'top10', 'objectif_atteint', 'objectifs_suivants', 'derniers_points']);
    }

    // ---------- Total et équipes ----------

    public function test_total_et_equipes_sans_les_admins(): void
    {
        $this->participant('Victor', 'Pages', 'e3', 9800, 200);
        $this->participant('Inès', 'Benali', 'e1', 8250);
        $admin = $this->creerAdmin(['team_uid' => 'e3']); // Review Focus 1
        points_telethon::create(['user_uid' => $admin->uid, 'nb_points' => 5000, 'justificatif' => '']);

        $d = $this->donnees();

        $this->assertSame(182.5, $d['total_euros']);
        $this->assertSame(['e3', 'e1', 'e4', 'e2'], array_column($d['equipes'], 'uid')); // 0 point : Lepers avant Nabilla
        $this->assertSame([10000, 8250, 0, 0], array_column($d['equipes'], 'points'));
        $this->assertSame('#70c247', $d['equipes'][0]['couleur']);
        $this->assertNotContains($admin->uid, array_column($d['top10'], 'uid'));
    }

    public function test_points_negatifs(): void // Review Focus 2
    {
        $this->participant('Victor', 'Pages', 'e3', 500, -200);

        $d = $this->donnees();

        $this->assertSame(3.0, (float) $d['total_euros']);
        $this->assertSame([500], array_column($d['derniers_points'], 'points'));
    }

    // ---------- Top 10 ----------

    public function test_top10_trie_limite_et_nom_court(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->participant("P$i", "Nom$i", 'e1', $i * 100);
        }
        $this->participant('Chloé', 'émond', 'e2', 5000);
        $this->participant('Zéro', 'Point', 'e4');

        $top = $this->donnees()['top10'];

        $this->assertCount(10, $top);
        $this->assertSame('Chloé É.', $top[0]['nom']);
        $this->assertSame('Nabilla', $top[0]['equipe']);
        $this->assertSame('#ef6bbf', $top[0]['couleur']);
        $this->assertSame('P12 N.', $top[1]['nom']);
        $this->assertNotContains('Zéro P.', array_column($top, 'nom'));
    }

    public function test_top10_egalite_triee_par_nom(): void
    {
        $this->participant('Anne', 'Zola', 'e1', 300);
        $this->participant('Bob', 'Arnaud', 'e2', 300);

        $this->assertSame(['Bob A.', 'Anne Z.'], array_column($this->donnees()['top10'], 'nom'));
    }

    // ---------- Objectifs ----------

    public function test_objectifs_atteint_et_suivants(): void
    {
        foreach ([1000, 1500, 2000, 3000, 5000] as $somme) {
            Goal::create(['title' => "Objectif $somme", 'somme' => $somme]);
        }
        $this->participant('Victor', 'Pages', 'e3', 150000); // 1 500 € pile : 1 500 est atteint

        $d = $this->donnees();

        $this->assertSame('Objectif 1500', $d['objectif_atteint']['titre']);
        $this->assertSame(1500, $d['objectif_atteint']['somme']);
        $this->assertSame([2000, 3000, 5000], array_column($d['objectifs_suivants'], 'somme'));
    }

    public function test_sans_objectif(): void // Review Focus 3
    {
        $d = $this->donnees();

        $this->assertNull($d['objectif_atteint']);
        $this->assertSame([], $d['objectifs_suivants']);
    }

    // ---------- Derniers points ----------

    public function test_cinq_derniers_ajouts_positifs_de_participants(): void
    {
        $victor = $this->participant('Victor', 'Pages', 'e3');
        $admin = $this->creerAdmin();
        foreach ([10, 20, -5, 30, 40, 50, 60] as $i => $nb) {
            $this->travelTo(now()->addMinutes($i + 1));
            points_telethon::create(['user_uid' => $victor->uid, 'nb_points' => $nb, 'justificatif' => '']);
        }
        $this->travelTo(now()->addMinutes(10));
        points_telethon::create(['user_uid' => $admin->uid, 'nb_points' => 999, 'justificatif' => '']);

        $derniers = $this->donnees()['derniers_points'];

        $this->assertSame([60, 50, 40, 30, 20], array_column($derniers, 'points'));
        $this->assertSame(['nom' => 'Victor P.', 'equipe' => 'Père Fouras', 'points' => 60], $derniers[0]);
    }
}
```

- [ ] **Step 2 : Lancer les tests, vérifier qu'ils échouent**

Run : `php artisan test --filter=TelethonTeleTest`
Attendu : FAIL (404 partout, la route n'existe pas).

- [ ] **Step 3 : Configuration**

`config/telethon.php` :

```php
<?php

return [
    // Clé de l'affichage télé : /telethon/tele?cle=…  (vide = écran désactivé)
    'tele_cle' => env('TELETHON_TELE_CLE', ''),
];
```

Ajouter à la fin de `.env.example` :

```
# Clé secrète de l'affichage télé (/telethon/tele?cle=…). Générer : php -r "echo bin2hex(random_bytes(16));"
TELETHON_TELE_CLE=
```

Ajouter aussi `TELETHON_TELE_CLE=<valeur générée>` dans le `.env` local (non suivi) pour les essais manuels.

- [ ] **Step 4 : `app/Support/AffichageTele.php`**

```php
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

    public static function donnees(): array
    {
        // Les admins ne jouent pas : tout part des participants
        $participants = User::participants()->with('team')->withSum('pointsTelethon', 'nb_points')->get();
        $points = fn (User $user) => (int) $user->points_telethon_sum_nb_points;

        $total = $participants->sum($points) / 100;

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
            ->filter(fn (User $user) => $points($user) > 0)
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
        $initiale = mb_strtoupper(mb_substr(trim((string) $user->nom), 0, 1));

        return trim($user->prenom) . ($initiale !== '' ? ' ' . $initiale . '.' : '');
    }
}
```

- [ ] **Step 5 : Contrôleur et route**

Dans `TelethonController`, ajouter `use App\Support\AffichageTele;` en tête, et cette méthode juste après `tele()` (ne pas toucher `tele()` dans cette tâche) :

```php
    // Données de l'affichage télé, interrogées toutes les 5 s par l'écran
    public function teleDonnees(Request $request)
    {
        abort_unless(AffichageTele::cleValide($request->query('cle')), 404);

        return response()->json(AffichageTele::donnees())->header('Cache-Control', 'no-store');
    }
```

Dans `routes/web.php`, juste sous `Route::get('/telethon/tele', …);` :

```php
Route::get('/telethon/tele/donnees', [TelethonController::class, 'teleDonnees'])->name('tele.donnees');
```

- [ ] **Step 6 : Lancer les tests**

Run : `php artisan test --filter=TelethonTeleTest`
Attendu : PASS (9 tests). Si l'en-tête `Cache-Control` diffère (`no-store, private` est ce qu'ajoute Laravel), ajuster l'assertion à la valeur réellement renvoyée, en gardant `no-store`.

- [ ] **Step 7 : Commit** (si autorisé)

```bash
git add config/telethon.php .env.example app/Support/AffichageTele.php app/Http/Controllers/TelethonController.php routes/web.php tests/Feature/TelethonTeleTest.php
git commit -m "Téléthon : données de l'affichage télé en JSON, accès par clé secrète"
```

---

### Task 2 : Gestion des objectifs dans le dashboard

**Files:**
- Create: `tests/Feature/TelethonObjectifsTest.php`
- Modify: `app/Http/Controllers/TelethonController.php`, `routes/web.php`, `resources/views/telethon/dashboard.blade.php`, `resources/css/telethon_admin.scss`

**Interfaces:**
- Produces: routes `objectifs.store` (`POST /telethon/objectifs`), `objectifs.update` (`POST /telethon/objectifs/{goal}/update`), `objectifs.destroy` (`DELETE /telethon/objectifs/{goal}`) ; champs de formulaire `titre`, `somme` ; sac d'erreurs `objectifs`. La vue du dashboard reçoit `$goals`.

- [ ] **Step 1 : Écrire les tests**

`tests/Feature/TelethonObjectifsTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonObjectifsTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
    }

    public function test_le_dashboard_liste_les_objectifs_par_montant(): void
    {
        Goal::create(['title' => 'Nuit blanche', 'somme' => 3000]);
        Goal::create(['title' => 'Karaoké', 'somme' => 1000]);

        $this->actingAs($this->admin)->get('/telethon/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['Objectifs', 'Karaoké', 'Nuit blanche']);
    }

    public function test_un_admin_ajoute_un_objectif(): void
    {
        $this->actingAs($this->admin)
            ->post(route('objectifs.store'), ['titre' => 'Rasage de Baptiste', 'somme' => 1500])
            ->assertRedirect(route('telethon.dashboard') . '#objectifs')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('goals', ['title' => 'Rasage de Baptiste', 'somme' => 1500]);
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin)->from('/telethon/dashboard')
            ->post(route('objectifs.store'), ['titre' => '', 'somme' => 0])
            ->assertSessionHasErrorsIn('objectifs', ['titre', 'somme']);

        $this->actingAs($this->admin)->from('/telethon/dashboard')
            ->post(route('objectifs.store'), ['titre' => str_repeat('a', 101), 'somme' => 12.5])
            ->assertSessionHasErrorsIn('objectifs', ['titre', 'somme']);

        $this->assertSame(0, Goal::count());
    }

    public function test_un_admin_modifie_un_objectif(): void
    {
        $goal = Goal::create(['title' => 'Karaoké', 'somme' => 1000]);

        $this->actingAs($this->admin)
            ->post(route('objectifs.update', $goal), ['titre' => 'Karaoké géant', 'somme' => 1200])
            ->assertRedirect(route('telethon.dashboard') . '#objectifs');

        $this->assertSame(['Karaoké géant', 1200], [$goal->fresh()->title, (int) $goal->fresh()->somme]);
    }

    public function test_un_admin_supprime_un_objectif(): void
    {
        $goal = Goal::create(['title' => 'Karaoké', 'somme' => 1000]);

        $this->actingAs($this->admin)->delete(route('objectifs.destroy', $goal))
            ->assertRedirect(route('telethon.dashboard') . '#objectifs');

        $this->assertModelMissing($goal);
    }

    public function test_un_participant_ou_un_visiteur_est_refuse(): void
    {
        $goal = Goal::create(['title' => 'Karaoké', 'somme' => 1000]);
        $participant = User::factory()->create();

        $this->actingAs($participant)->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->actingAs($participant)->post(route('objectifs.update', $goal), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->actingAs($participant)->delete(route('objectifs.destroy', $goal))->assertNotFound();

        auth()->logout();
        $this->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertForbidden();

        $this->assertSame(['Karaoké'], Goal::pluck('title')->all());
    }
}
```

- [ ] **Step 2 : Lancer, vérifier l'échec**

Run : `php artisan test --filter=TelethonObjectifsTest`
Attendu : FAIL (route `objectifs.store` non définie).

- [ ] **Step 3 : Routes**

Dans `routes/web.php`, juste après le bloc `Route::delete('/users/{user}', …)->name('users.destroy');` :

```php
    // Objectifs de dons (affichés sur l'écran télé)
    Route::post('/telethon/objectifs', [TelethonController::class, 'ajouterObjectif'])->name('objectifs.store');
    Route::post('/telethon/objectifs/{goal}/update', [TelethonController::class, 'modifierObjectif'])->name('objectifs.update');
    Route::delete('/telethon/objectifs/{goal}', [TelethonController::class, 'supprimerObjectif'])->name('objectifs.destroy');
```

- [ ] **Step 4 : Contrôleur**

Dans `TelethonController`, ajouter à la fin de la classe :

```php
    // ---------- Objectifs de dons ----------

    // Même contrôle que le reste du dashboard : 403 sans connexion, 404 si pas admin Téléthon
    private function verifierAdmin(): void
    {
        $user = Auth::user();
        if (!$user) abort(403);
        $user->organizerWithinEntities()->where('uid', 'telethon')->firstOrFail();
    }

    private function validerObjectif(Request $request): array
    {
        return $request->validateWithBag('objectifs', [
            'titre' => ['required', 'string', 'max:100'],
            'somme' => ['required', 'integer', 'min:1', 'max:10000000'],
        ], [
            'titre.required' => 'Le titre de l\'objectif est obligatoire.',
            'titre.max' => 'Le titre ne doit pas dépasser 100 caractères.',
            'somme.required' => 'Le montant est obligatoire.',
            'somme.integer' => 'Le montant doit être un nombre entier d\'euros.',
            'somme.min' => 'Le montant doit être d\'au moins 1 €.',
            'somme.max' => 'Le montant est trop grand.',
        ]);
    }

    public function ajouterObjectif(Request $request)
    {
        $this->verifierAdmin();
        $valide = $this->validerObjectif($request);

        Goal::create(['title' => $valide['titre'], 'somme' => $valide['somme']]);

        return redirect(route('telethon.dashboard') . '#objectifs')
            ->with('success', 'Objectif « ' . $valide['titre'] . ' » ajouté.');
    }

    public function modifierObjectif(Request $request, Goal $goal)
    {
        $this->verifierAdmin();
        $valide = $this->validerObjectif($request);

        $goal->update(['title' => $valide['titre'], 'somme' => $valide['somme']]);

        return redirect(route('telethon.dashboard') . '#objectifs')
            ->with('success', 'Objectif « ' . $valide['titre'] . ' » modifié.');
    }

    public function supprimerObjectif(Goal $goal)
    {
        $this->verifierAdmin();
        $goal->delete();

        return redirect(route('telethon.dashboard') . '#objectifs')
            ->with('success', 'Objectif « ' . $goal->title . ' » supprimé.');
    }
```

Dans `dashboard()`, avant le `return view(...)`, ajouter `$goals = Goal::orderBy('somme')->orderBy('id')->get();` et ajouter `'goals'` à la liste du `compact(...)`.

- [ ] **Step 5 : Vue**

Dans `resources/views/telethon/dashboard.blade.php`, juste **après** la ligne `</div>{{-- fin #resultats --}}`, insérer :

```blade
        {{-- Objectifs de dons : affichés sur l'écran télé --}}
        <section id="objectifs" class="objectifs-section">

            <div class="table-header">
                <h2>Objectifs</h2>
            </div>

            @if($errors->objectifs->any())
                <div class="alert alert-danger">
                    @foreach($errors->objectifs->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('objectifs.store') }}" class="objectif-ajout">
                @csrf
                <input type="text" name="titre" class="form-control" placeholder="Titre (ex. Rasage de Baptiste)"
                    required maxlength="100" value="{{ old('titre') }}">
                <input type="number" name="somme" class="form-control" placeholder="Montant en €"
                    required min="1" step="1" value="{{ old('somme') }}">
                <button type="submit" class="btn btn-success">Ajouter</button>
            </form>

            @if($goals->isEmpty())
                <p class="objectifs-vide">Aucun objectif pour l'instant.</p>
            @else
                <div class="table-container">
                    <table>
                        <thead>
                            <tr><th>Titre</th><th>Montant (€)</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            @foreach($goals as $goal)
                                <tr>
                                    <td>
                                        <input type="text" name="titre" form="objectif-{{ $goal->id }}" class="form-control"
                                            required maxlength="100" value="{{ $goal->title }}">
                                    </td>
                                    <td>
                                        <input type="number" name="somme" form="objectif-{{ $goal->id }}" class="form-control"
                                            required min="1" step="1" value="{{ $goal->somme }}">
                                    </td>
                                    <td class="objectif-actions">
                                        <form id="objectif-{{ $goal->id }}" method="POST" action="{{ route('objectifs.update', $goal) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                                        </form>
                                        <form method="POST" action="{{ route('objectifs.destroy', $goal) }}"
                                            onsubmit="return confirm('Supprimer cet objectif ?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

        </section>
```

- [ ] **Step 6 : Style**

À la fin de `resources/css/telethon_admin.scss` :

```scss
/* Objectifs de dons */
.dashboard-page .objectifs-section {
    margin-top: 40px;

    .objectif-ajout {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;

        input[name="titre"] { flex: 1 1 240px; }
        input[name="somme"] { flex: 0 1 160px; }
    }

    .objectif-actions {
        display: flex;
        gap: 8px;
    }

    .objectifs-vide {
        font-weight: 600;
    }
}
```

- [ ] **Step 7 : Lancer les tests**

Run : `php artisan test --filter="TelethonObjectifsTest|TelethonAjoutMembreTest|TelethonLiveSearchTest"`
Attendu : PASS (les tests du dashboard existants restent verts).

- [ ] **Step 8 : Commit** (si autorisé)

```bash
git add app/Http/Controllers/TelethonController.php routes/web.php resources/views/telethon/dashboard.blade.php resources/css/telethon_admin.scss tests/Feature/TelethonObjectifsTest.php
git commit -m "Téléthon : gestion des objectifs de dons dans le dashboard"
```

---

### Task 3 : Logique pure de l'écran (JS testé avec node --test)

**Files:**
- Create: `resources/js/telethon_tele/logique.mjs`, `tests/js/telethon_tele.test.mjs`

**Interfaces:**
- Consumes: la forme JSON de la tâche 1.
- Produces (exports de `logique.mjs`) :
  - `formaterNombre(n: number): string` — entier arrondi vers le bas, milliers séparés par une espace fine insécable (U+202F) ;
  - `formaterEuros(n: number): string` — `formaterNombre(n) + ' €'` ;
  - `progression(donnees): { pourcent: number, prochain: {titre, somme} | null }` ;
  - `largeurBarre(points: number, max: number): number` (0 à 100) ;
  - `objectifsFranchis(ancien, nouveau): Array<{id, titre, somme}>` ;
  - `leaderUid(donnees): string | null` ;
  - `messagesFlash(donnees, ancienLeaderUid: string | null): string[]`.

- [ ] **Step 1 : Écrire les tests**

`tests/js/telethon_tele.test.mjs` :

```js
import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    formaterNombre, formaterEuros, progression, largeurBarre,
    objectifsFranchis, leaderUid, messagesFlash,
} from '../../resources/js/telethon_tele/logique.mjs';

const E = ' '; // espace fine insécable (séparateur de milliers)

const donnees = (surcharge = {}) => ({
    total_euros: 1284.5,
    equipes: [
        { uid: 'e3', label: 'Père Fouras', couleur: '#70c247', points: 48200 },
        { uid: 'e1', label: 'Etchebest', couleur: '#ff815a', points: 41050 },
    ],
    top10: [],
    objectif_atteint: { id: 1, titre: 'Karaoké', somme: 1000 },
    objectifs_suivants: [
        { id: 2, titre: 'Rasage', somme: 1500 },
        { id: 3, titre: 'Nuit blanche', somme: 3000 },
    ],
    derniers_points: [{ nom: 'Baptiste J.', equipe: 'Père Fouras', points: 500 }],
    ...surcharge,
});

test('formats', () => {
    assert.equal(formaterNombre(48200), `48${E}200`);
    assert.equal(formaterNombre(999.99), '999');
    assert.equal(formaterEuros(1284.5), `1${E}284 €`);
    assert.equal(formaterEuros(0), '0 €');
});

test('progression entre le dernier objectif atteint et le prochain', () => {
    const p = progression(donnees());
    assert.equal(p.prochain.titre, 'Rasage');
    assert.equal(Math.round(p.pourcent), 57); // (1284.5 - 1000) / (1500 - 1000)
});

test('progression sans objectif atteint part de 0', () => {
    const p = progression(donnees({ total_euros: 300, objectif_atteint: null }));
    assert.equal(p.pourcent, 20); // 300 / 1500
});

test('progression : tous atteints ou aucun objectif → barre pleine', () => { // Review Focus 3
    assert.deepEqual(progression(donnees({ objectifs_suivants: [] })), { pourcent: 100, prochain: null });
    assert.deepEqual(progression(donnees({ objectif_atteint: null, objectifs_suivants: [] })), { pourcent: 100, prochain: null });
});

test('largeur des barres, sans division par zéro', () => { // Review Focus 5
    assert.equal(largeurBarre(24100, 48200), 50);
    assert.equal(largeurBarre(0, 0), 0);
    assert.equal(largeurBarre(-50, 100), 0);
});

test('objectifs franchis entre deux mises à jour', () => {
    const ancien = donnees();
    assert.deepEqual(objectifsFranchis(ancien, donnees({ total_euros: 3200 })).map(o => o.id), [2, 3]);
    assert.deepEqual(objectifsFranchis(ancien, donnees({ total_euros: 1300 })), []);
    assert.deepEqual(objectifsFranchis(null, donnees()), []); // premier chargement : pas d'annonce
});

test('pas d\'annonce quand le total baisse', () => { // Review Focus 2
    const ancien = donnees({ total_euros: 1600, objectif_atteint: { id: 2, titre: 'Rasage', somme: 1500 }, objectifs_suivants: [{ id: 3, titre: 'Nuit blanche', somme: 3000 }] });
    assert.deepEqual(objectifsFranchis(ancien, donnees({ total_euros: 1400 })), []);
});

test('leader : aucun tant que personne n\'a de points', () => {
    assert.equal(leaderUid(donnees()), 'e3');
    assert.equal(leaderUid(donnees({ equipes: [{ uid: 'e1', label: 'X', couleur: '#000', points: 0 }] })), null);
    assert.equal(leaderUid(donnees({ equipes: [] })), null);
});

test('messages du bandeau', () => {
    assert.deepEqual(messagesFlash(donnees(), 'e3'), [
        '+500 pts pour Baptiste J. (Père Fouras)',
        `Plus que 216 € avant : Rasage`,
        'Père Fouras conserve la tête',
        '100 points = 1 € reversé au Téléthon',
    ]);
});

test('messages : changement de leader et objectifs tous atteints', () => {
    const m = messagesFlash(donnees({ objectifs_suivants: [], derniers_points: [] }), 'e1');
    assert.deepEqual(m, ['Tous les objectifs sont atteints !', 'Père Fouras passe en tête !', '100 points = 1 € reversé au Téléthon']);
});

test('messages : premier chargement = conserve la tête', () => {
    assert.ok(messagesFlash(donnees(), null).includes('Père Fouras conserve la tête'));
});
```

- [ ] **Step 2 : Lancer, vérifier l'échec**

Run : `node --test tests/js/`
Attendu : FAIL (module `logique.mjs` introuvable).

- [ ] **Step 3 : `resources/js/telethon_tele/logique.mjs`**

```js
// Fonctions pures de l'affichage télé (sans DOM) : testées avec `node --test tests/js/`

const milliers = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

/** Entier arrondi vers le bas (on n'annonce jamais un euro pas encore récolté). */
export function formaterNombre(n) {
    return milliers.format(Math.floor(n)).replace(/\s/g, ' ');
}

export function formaterEuros(n) {
    return formaterNombre(n) + ' €';
}

/** Avancée de la barre d'argent, du dernier objectif atteint (ou 0) au prochain. */
export function progression(donnees) {
    const prochain = donnees.objectifs_suivants[0] ?? null;
    if (!prochain) return { pourcent: 100, prochain: null };

    const depuis = donnees.objectif_atteint?.somme ?? 0;
    const pourcent = ((donnees.total_euros - depuis) / (prochain.somme - depuis)) * 100;

    return { pourcent: Math.min(100, Math.max(0, pourcent)), prochain };
}

export function largeurBarre(points, max) {
    if (max <= 0) return 0;
    return Math.min(100, Math.max(0, (points / max) * 100));
}

/** Objectifs qui étaient à venir et que le nouveau total atteint (rien au premier chargement). */
export function objectifsFranchis(ancien, nouveau) {
    if (!ancien) return [];
    return ancien.objectifs_suivants.filter((objectif) => objectif.somme <= nouveau.total_euros);
}

export function leaderUid(donnees) {
    const premier = donnees.equipes[0];
    return premier && premier.points > 0 ? premier.uid : null;
}

/** Messages du bandeau FLASH. ancienLeaderUid : leader à la mise à jour précédente (null au départ). */
export function messagesFlash(donnees, ancienLeaderUid) {
    const messages = donnees.derniers_points.map(
        (ajout) => `+${formaterNombre(ajout.points)} pts pour ${ajout.nom} (${ajout.equipe})`,
    );

    const { prochain } = progression(donnees);
    if (prochain) {
        messages.push(`Plus que ${formaterEuros(Math.ceil(prochain.somme - donnees.total_euros))} avant : ${prochain.titre}`);
    } else if (donnees.objectif_atteint) {
        messages.push('Tous les objectifs sont atteints !');
    }

    const leader = leaderUid(donnees);
    if (leader) {
        const nom = donnees.equipes[0].label;
        messages.push(ancienLeaderUid && ancienLeaderUid !== leader ? `${nom} passe en tête !` : `${nom} conserve la tête`);
    }

    messages.push('100 points = 1 € reversé au Téléthon');
    return messages;
}
```

Ordre des messages : derniers points, objectif, leader, rappel.

- [ ] **Step 4 : Lancer les tests**

Run : `node --test tests/js/`
Attendu : PASS (11 tests).

- [ ] **Step 5 : Commit** (si autorisé)

```bash
git add resources/js/telethon_tele/logique.mjs tests/js/telethon_tele.test.mjs
git commit -m "Téléthon : logique de l'affichage télé (formats, objectifs, bandeau)"
```

---

### Task 4 : Page de l'écran (structure, style, clé, lien dashboard, build)

**Files:**
- Modify: `app/Http/Controllers/TelethonController.php` (méthode `tele`), `resources/views/telethon/tele.blade.php` (réécrit), `resources/css/telethon_tele.scss` (réécrit), `resources/views/telethon/dashboard.blade.php` (lien), `vite.config.js`, `tests/Feature/TelethonTeleTest.php`
- Create: `resources/js/telethon_tele.js` (point d'entrée vide pour l'instant, rempli en tâche 5)

**Interfaces:**
- Consumes: `AffichageTele` (tâche 1).
- Produces pour la tâche 5 — éléments du DOM :
  `#tele[data-url]` (URL JSON avec la clé), `script#tele-donnees` (JSON initial), `#horloge`, `#equipes`, `#objectif-atteint`,
  `#objectifs-suivants`, `#top10`, `#total`, `#barre-argent`, `#palier`, `#flash-texte`, `#annonce`, `#annonce-titre`.

- [ ] **Step 1 : Ajouter les tests de la page** à `tests/Feature/TelethonTeleTest.php`

```php
    // ---------- Page ----------

    public function test_page_404_sans_la_bonne_cle(): void
    {
        $this->get('/telethon/tele')->assertNotFound();
        $this->get('/telethon/tele?cle=fausse')->assertNotFound();
    }

    public function test_page_sans_connexion_avec_donnees_et_url(): void
    {
        $this->participant('Victor', 'Pages', 'e3', 900);

        $this->get('/telethon/tele?cle=cle-secrete')
            ->assertOk()
            ->assertSee('id="tele-donnees"', false)
            ->assertSee('Victor P.')
            ->assertSee(route('tele.donnees', ['cle' => 'cle-secrete']), false)
            ->assertSee('EN DIRECT');
    }

    public function test_page_sans_objectif(): void // Review Focus 3
    {
        $this->get('/telethon/tele?cle=cle-secrete')->assertOk();
    }

    public function test_pas_d_injection_par_un_titre(): void // Review Focus 4
    {
        Goal::create(['title' => '</script><script>alert(1)</script>', 'somme' => 10]);

        $this->get('/telethon/tele?cle=cle-secrete')
            ->assertOk()
            ->assertDontSee('<script>alert(1)', false);
    }

    public function test_le_dashboard_donne_le_lien_avec_la_cle(): void
    {
        $this->actingAs($this->creerAdmin())->get('/telethon/dashboard')
            ->assertSee('/telethon/tele?cle=cle-secrete', false);
    }
```

- [ ] **Step 2 : Lancer, vérifier l'échec**

Run : `php artisan test --filter=TelethonTeleTest`
Attendu : les nouveaux tests échouent (la page demande encore une connexion admin → 403).

- [ ] **Step 3 : Contrôleur**

Remplacer entièrement la méthode `tele()` de `TelethonController` par :

```php
    // Écran projeté en soirée : adresse secrète, sans connexion
    public function tele(Request $request)
    {
        $cle = $request->query('cle');
        abort_unless(AffichageTele::cleValide($cle), 404);

        return view('telethon.tele', [
            'donnees' => AffichageTele::donnees(),
            'urlDonnees' => route('tele.donnees', ['cle' => $cle]),
        ]);
    }
```

- [ ] **Step 4 : Vue `resources/views/telethon/tele.blade.php`** (remplacer tout le fichier)

```blade
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>TV-Thon · En direct</title>
    @vite(['resources/css/telethon_tele.scss', 'resources/js/telethon_tele.js'])
</head>
<body>

{{-- Tout le contenu est rempli par resources/js/telethon_tele.js à partir de #tele-donnees,
     puis mis à jour toutes les 5 s depuis data-url. --}}
<div id="tele" class="tele" data-url="{{ $urlDonnees }}">

    <header class="tele-haut">
        <img src="/images/telethon/logo.png" alt="TV-Thon" class="tele-logo">
        <div class="tele-direct"><i></i>EN DIRECT</div>
        <div class="tele-titre">Édition spéciale · Téléthon 2026</div>
        <div class="tele-horloge" id="horloge">--:--</div>
    </header>

    <main class="tele-centre">
        <section class="tele-gauche">
            <h2 class="tele-etiquette">Classement des équipes</h2>
            <ol class="tele-equipes" id="equipes"></ol>

            <div class="tele-objectifs-entete">
                <h2 class="tele-etiquette">Objectifs</h2>
                <span class="tele-objectif-atteint" id="objectif-atteint" hidden></span>
            </div>
            <ol class="tele-objectifs" id="objectifs-suivants"></ol>
        </section>

        <section class="tele-droite">
            <h2 class="tele-etiquette">Top 10 participants</h2>
            <ol class="tele-top10" id="top10"></ol>
        </section>
    </main>

    <div class="tele-argent">
        <span class="tele-etiquette tele-etiquette--rose">Récolté</span>
        <strong class="tele-total" id="total">0 €</strong>
        <div class="tele-barre"><div id="barre-argent"></div></div>
        <span class="tele-palier" id="palier"></span>
    </div>

    <div class="tele-flash">
        <span class="tele-flash-label">FLASH</span>
        <div class="tele-flash-fenetre"><span class="tele-flash-texte" id="flash-texte"></span></div>
    </div>

    <div class="tele-annonce" id="annonce" hidden>
        <div class="tele-annonce-breaking">BREAKING NEWS</div>
        <div class="tele-annonce-texte">Objectif débloqué !</div>
        <div class="tele-annonce-titre" id="annonce-titre"></div>
    </div>
</div>

{{-- JSON_HEX_TAG : un titre contenant </script> ne peut pas fermer la balise --}}
<script type="application/json" id="tele-donnees">{!! json_encode($donnees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>

</body>
</html>
```

Note : le test `assertSee('Victor P.')` passe grâce au JSON embarqué (`JSON_UNESCAPED_UNICODE`, pas d'échappement du point ni de l'espace).

- [ ] **Step 5 : Script d'entrée provisoire**

`resources/js/telethon_tele.js` :

```js
// Affichage télé : rempli en tâche 5
```

- [ ] **Step 6 : Style `resources/css/telethon_tele.scss`** (remplacer tout le fichier)

```scss
@import url("https://fonts.googleapis.com/css2?family=Montserrat:wght@500;700;800;900&display=swap");

// Unité relative : 1 % de la largeur d'un cadre 16:9 qui tient dans l'écran
@function u($n) {
    @return calc(#{$n} * var(--u));
}

.tele {
    --u: min(1vw, 1.7778vh);
    --yellow: #ffc914;
    --turquoise: #13b4bc;
    --green: #91c51f;
    --pink: #a90f58;
    --cream: #fff9ec;
    --black: #101010;
    --bord: #{u(0.22)} solid var(--black);
    --ombre: #{u(0.45)} #{u(0.45)} 0 var(--black);
}

* { box-sizing: border-box; }

html, body {
    margin: 0;
    height: 100%;
    background: var(--black, #101010);
    overflow: hidden;
}

.tele {
    width: calc(100 * var(--u));
    height: calc(56.25 * var(--u));
    margin: auto;
    position: relative;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    flex-direction: column;
    font-family: Montserrat, sans-serif;
    color: var(--black);
    background: var(--turquoise);
    overflow: hidden;
}

.tele ol { list-style: none; margin: 0; padding: 0; }
.tele h2 { margin: 0; }

/* ---------- Bandeau du haut ---------- */
.tele-haut {
    display: flex;
    align-items: center;
    gap: u(1.4);
    height: u(7.4);
    padding: 0 u(1.6);
    background: var(--yellow);
    border-bottom: var(--bord);
}
.tele-logo { height: u(6.2); }
.tele-direct {
    display: flex; align-items: center; gap: u(0.6);
    padding: u(0.6) u(1.2);
    background: var(--pink); color: #fff;
    border: var(--bord); border-radius: u(3);
    font-weight: 900; font-size: u(1.5); letter-spacing: u(0.1);
    i { width: u(0.9); height: u(0.9); border-radius: 50%; background: #fff; animation: tele-clignote 1s infinite; }
}
@keyframes tele-clignote { 50% { opacity: 0.2; } }
.tele-titre { flex: 1; font-size: u(2.4); font-weight: 900; text-transform: uppercase; }
.tele-horloge {
    padding: u(0.5) u(1.2);
    background: var(--black); color: var(--yellow);
    border: var(--bord);
    font-size: u(2); font-weight: 900; font-variant-numeric: tabular-nums;
}

/* ---------- Zone centrale ---------- */
.tele-centre {
    flex: 1;
    display: grid;
    grid-template-columns: 1.7fr 1fr;
    gap: u(1.8);
    padding: u(1.6) u(1.8);
    min-height: 0;
}
.tele-etiquette {
    display: inline-block;
    padding: u(0.4) u(0.9);
    background: var(--yellow);
    border: var(--bord);
    font-size: u(1.3); font-weight: 900; letter-spacing: u(0.08); text-transform: uppercase;
    transform: rotate(-2deg);
}
.tele-etiquette--rose { background: var(--pink); color: #fff; }

/* Équipes : barres horizontales */
.tele-equipe {
    display: flex; align-items: center; gap: u(0.9);
    margin-top: u(1);
}
.tele-equipe-rang {
    width: u(3.4); height: u(3.4);
    display: flex; align-items: center; justify-content: center;
    background: #fff; border: var(--bord); box-shadow: var(--ombre);
    font-size: u(1.9); font-weight: 900;
}
.tele-equipe.premier .tele-equipe-rang { background: var(--yellow); }
.tele-equipe-nom { width: u(13); font-size: u(1.7); font-weight: 900; text-transform: uppercase; }
.tele-equipe-piste { flex: 1; height: u(3.4); position: relative; }
.tele-equipe-barre {
    position: absolute; top: 0; bottom: 0; left: 0;
    min-width: u(9);
    display: flex; align-items: center; justify-content: flex-end;
    padding-right: u(0.8);
    border: var(--bord); box-shadow: var(--ombre);
    font-size: u(2); font-weight: 900; font-variant-numeric: tabular-nums;
    transition: width 1s ease-in-out;
}

/* Objectifs */
.tele-objectifs-entete { display: flex; align-items: center; gap: u(1); margin-top: u(1.8); }
.tele-objectif-atteint {
    padding: u(0.35) u(0.8);
    background: var(--green); border: var(--bord); border-radius: u(2);
    font-size: u(1.25); font-weight: 800;
}
.tele-objectifs { display: flex; gap: u(1); margin-top: u(0.9); }
.tele-objectif {
    flex: 1;
    padding: u(0.5) u(0.8);
    background: #fff; border: var(--bord); box-shadow: var(--ombre);
    font-size: u(1.25); font-weight: 800;
}
.tele-objectif.prochain { background: var(--yellow); }

/* Top 10 */
.tele-droite { display: flex; flex-direction: column; gap: u(0.45); min-height: 0; }
.tele-droite .tele-etiquette { align-self: flex-start; margin-bottom: u(0.5); }
.tele-top10 { display: flex; flex-direction: column; gap: u(0.45); }
.tele-joueur {
    display: flex; align-items: center; gap: u(0.7);
    height: u(2.55);
    background: #fff; border: var(--bord);
    font-size: u(1.35); font-weight: 700;
}
.tele-joueur.premier { background: var(--yellow); }
.tele-joueur-rang {
    width: u(2.6); align-self: stretch;
    display: flex; align-items: center; justify-content: center;
    border-right: var(--bord); font-weight: 900;
}
.tele-joueur-points { margin-left: auto; padding-right: u(0.7); font-weight: 900; font-variant-numeric: tabular-nums; }
.tele-joueur.entree { animation: tele-entree 0.8s ease-out; }
@keyframes tele-entree { from { opacity: 0; transform: translateX(u(3)); } }

/* ---------- Bandeau de l'argent ---------- */
.tele-argent {
    display: flex; align-items: center; gap: u(1.4);
    height: u(6.6);
    padding: 0 u(1.8);
    background: #fff;
    border-top: var(--bord);
}
.tele-total { font-size: u(3.6); font-weight: 900; white-space: nowrap; font-variant-numeric: tabular-nums; }
.tele-barre {
    flex: 1; height: u(2.4);
    position: relative; overflow: hidden;
    background: var(--cream); border: var(--bord); border-radius: u(2);
    div {
        position: absolute; inset: 0 auto 0 0;
        background: var(--pink); border-right: var(--bord);
        transition: width 1s ease-in-out;
    }
}
.tele-palier { font-size: u(1.5); font-weight: 800; white-space: nowrap; }

/* ---------- Bandeau défilant ---------- */
.tele-flash {
    display: flex; align-items: stretch;
    height: u(3.4);
    background: var(--black); color: var(--yellow);
}
.tele-flash-label {
    display: flex; align-items: center;
    padding: 0 u(1.2);
    background: var(--pink); color: #fff;
    font-size: u(1.35); font-weight: 900;
}
.tele-flash-fenetre { flex: 1; overflow: hidden; display: flex; align-items: center; }
.tele-flash-texte {
    display: inline-block;
    padding-left: 100%;
    white-space: nowrap;
    font-size: u(1.45); font-weight: 800;
    animation: tele-defile var(--duree, 20s) linear infinite;
}
@keyframes tele-defile { to { transform: translateX(-100%); } }

/* ---------- Annonce plein écran ---------- */
.tele-annonce {
    position: absolute; inset: 0;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    background: var(--pink); color: #fff;
    animation: tele-annonce 0.5s ease-out;
    &[hidden] { display: none; }
}
@keyframes tele-annonce { from { transform: scale(1.15); opacity: 0; } }
.tele-annonce-breaking {
    padding: u(0.6) u(2);
    background: var(--yellow); color: var(--black);
    border: var(--bord); box-shadow: var(--ombre);
    font-size: u(3); font-weight: 900;
    transform: rotate(-3deg);
}
.tele-annonce-texte { margin-top: u(2.4); font-size: u(6.5); font-weight: 900; text-transform: uppercase; }
.tele-annonce-titre {
    margin-top: u(1.6);
    padding: u(0.8) u(2);
    background: #fff; color: var(--black);
    border: var(--bord); box-shadow: var(--ombre);
    font-size: u(3.4); font-weight: 800;
}
```

Remarque : `var(--black, #101010)` sur `body` utilise la valeur de repli car les variables sont définies sur `.tele` ; c'est voulu (bandes noires si l'écran n'est pas en 16:9).

- [ ] **Step 7 : Lien depuis le dashboard**

Dans `resources/views/telethon/dashboard.blade.php`, remplacer :

```blade
            <a href="/telethon/tele" class="btn btn-primary">
                Affichage Télé
            </a>
```

par :

```blade
            @if(config('telethon.tele_cle'))
                <a href="{{ url('/telethon/tele') }}?cle={{ urlencode(config('telethon.tele_cle')) }}" class="btn btn-primary" target="_blank">
                    Affichage Télé
                </a>
            @else
                <span class="btn btn-secondary" title="Renseigner TELETHON_TELE_CLE dans .env">Affichage Télé (clé non configurée)</span>
            @endif
```

- [ ] **Step 8 : Entrées Vite**

Dans `vite.config.js`, remplacer le tableau `input` par :

```js
            input: [
                'resources/css/telethon_admin.scss',
                'resources/css/telethon_tele.scss',
                'resources/js/telethon_tele.js',
                'resources/js/app.js',
            ],
```

(`vite.config.local.js` prend déjà tous les `.scss` et `.js` : rien à y changer.)

- [ ] **Step 9 : Tests et build**

Run : `php artisan test --filter=TelethonTeleTest`
Attendu : PASS (14 tests).

Run : `npx vite build --config vite.config.local.js`
Attendu : build sans erreur ; `telethon_tele.scss` et `telethon_tele.js` apparaissent dans la sortie.

- [ ] **Step 10 : Commit** (si autorisé)

```bash
git add app/Http/Controllers/TelethonController.php resources/views/telethon/tele.blade.php resources/css/telethon_tele.scss resources/js/telethon_tele.js resources/views/telethon/dashboard.blade.php vite.config.js tests/Feature/TelethonTeleTest.php
git commit -m "Téléthon : structure et style de l'écran télé, accès par clé"
```

---

### Task 5 : Affichage et mise à jour en direct

**Files:**
- Modify: `resources/js/telethon_tele.js` (remplacer le contenu provisoire)

**Interfaces:**
- Consumes: exports de `logique.mjs` (tâche 3), éléments du DOM (tâche 4), JSON (tâche 1).

- [ ] **Step 1 : Écrire `resources/js/telethon_tele.js`**

```js
// Affichage télé : affiche les données de #tele-donnees, puis les rafraîchit toutes les 5 s
// sans recharger la page. Tout texte venant de la base passe par textContent.
import {
    formaterNombre, formaterEuros, progression, largeurBarre,
    objectifsFranchis, leaderUid, messagesFlash,
} from './telethon_tele/logique.mjs';

const INTERVALLE = 5000;
const DUREE_ANNONCE = 6000;
const VITESSE_FLASH = 120; // pixels par seconde

const racine = document.getElementById('tele');
const $ = (id) => document.getElementById(id);

// ---------- Utilitaires ----------

function element(balise, classe, texte) {
    const el = document.createElement(balise);
    if (classe) el.className = classe;
    if (texte !== undefined) el.textContent = texte;
    return el;
}

/** Fait défiler un nombre de son ancienne valeur à la nouvelle (~1 s). */
function animerNombre(el, valeur, format) {
    const depart = Number(el.dataset.valeur ?? valeur);
    el.dataset.valeur = valeur;
    if (depart === valeur) { el.textContent = format(valeur); return; }

    const debut = performance.now();
    const etape = (maintenant) => {
        const t = Math.min(1, (maintenant - debut) / 1000);
        const lisse = 1 - Math.pow(1 - t, 3);
        el.textContent = format(depart + (valeur - depart) * lisse);
        if (t < 1 && el.dataset.valeur === String(valeur)) requestAnimationFrame(etape);
    };
    requestAnimationFrame(etape);
}

/** Remet les éléments dans le nouvel ordre en animant le déplacement (technique FLIP). */
function reordonner(conteneur, elements) {
    const avant = new Map([...conteneur.children].map((el) => [el, el.getBoundingClientRect().top]));
    [...conteneur.children].forEach((el) => { if (!elements.includes(el)) el.remove(); });
    elements.forEach((el) => conteneur.appendChild(el));

    elements.forEach((el) => {
        if (!avant.has(el)) { el.classList.add('entree'); return; }
        const decalage = avant.get(el) - el.getBoundingClientRect().top;
        if (decalage) {
            el.animate([{ transform: `translateY(${decalage}px)` }, { transform: 'none' }],
                { duration: 700, easing: 'ease-in-out' });
        }
    });
}

// ---------- Blocs de l'écran ----------

const lignesEquipes = new Map();
function afficherEquipes(equipes) {
    const max = equipes[0]?.points ?? 0;
    const lignes = equipes.map((equipe, index) => {
        let ligne = lignesEquipes.get(equipe.uid);
        if (!ligne) {
            ligne = element('li', 'tele-equipe');
            ligne.append(element('span', 'tele-equipe-rang'), element('span', 'tele-equipe-nom'));
            const piste = element('div', 'tele-equipe-piste');
            const barre = element('div', 'tele-equipe-barre');
            barre.append(element('span', 'tele-equipe-points'));
            piste.append(barre);
            ligne.append(piste);
            lignesEquipes.set(equipe.uid, ligne);
        }
        const premier = index === 0 && equipe.points > 0;
        ligne.classList.toggle('premier', premier);
        ligne.querySelector('.tele-equipe-rang').textContent = index + 1;
        ligne.querySelector('.tele-equipe-nom').textContent = equipe.label + (premier ? ' 👑' : '');
        const barre = ligne.querySelector('.tele-equipe-barre');
        barre.style.background = equipe.couleur;
        barre.style.width = largeurBarre(equipe.points, max) + '%';
        animerNombre(barre.querySelector('.tele-equipe-points'), equipe.points, formaterNombre);
        return ligne;
    });
    reordonner($('equipes'), lignes);
}

const lignesJoueurs = new Map();
function afficherTop10(joueurs) {
    const lignes = joueurs.map((joueur, index) => {
        let ligne = lignesJoueurs.get(joueur.uid);
        if (!ligne) {
            ligne = element('li', 'tele-joueur');
            ligne.append(element('span', 'tele-joueur-rang'), element('span', 'tele-joueur-nom'),
                element('span', 'tele-joueur-points'));
            lignesJoueurs.set(joueur.uid, ligne);
        }
        ligne.classList.toggle('premier', index === 0);
        const rang = ligne.querySelector('.tele-joueur-rang');
        rang.textContent = index + 1;
        rang.style.background = joueur.couleur;
        ligne.querySelector('.tele-joueur-nom').textContent = joueur.nom;
        animerNombre(ligne.querySelector('.tele-joueur-points'), joueur.points, formaterNombre);
        return ligne;
    });
    [...lignesJoueurs.keys()].forEach((uid) => {
        if (!joueurs.some((j) => j.uid === uid)) lignesJoueurs.delete(uid);
    });
    reordonner($('top10'), lignes);
}

function afficherObjectifs(donnees) {
    const atteint = $('objectif-atteint');
    atteint.hidden = !donnees.objectif_atteint;
    if (donnees.objectif_atteint) {
        atteint.textContent = `✅ ${donnees.objectif_atteint.titre} · ${formaterEuros(donnees.objectif_atteint.somme)}`;
    }

    $('objectifs-suivants').replaceChildren(...donnees.objectifs_suivants.map((objectif, index) =>
        element('li', 'tele-objectif' + (index === 0 ? ' prochain' : ''),
            `${index === 0 ? '🎯 ' : ''}${formaterEuros(objectif.somme)} · ${objectif.titre}`)));
}

function afficherArgent(donnees) {
    animerNombre($('total'), donnees.total_euros, formaterEuros);
    const { pourcent, prochain } = progression(donnees);
    $('barre-argent').style.width = pourcent + '%';
    $('palier').textContent = prochain
        ? `Prochain palier : ${formaterEuros(prochain.somme)}`
        : (donnees.objectif_atteint ? 'Tous les objectifs sont atteints !' : '');
}

// ---------- Bandeau FLASH : le texte ne change qu'à la fin d'un passage ----------

const flash = $('flash-texte');
let textePrevu = '';
function regleVitesse() {
    const distance = flash.scrollWidth; // padding-left 100 % + texte
    flash.style.setProperty('--duree', Math.max(10, distance / VITESSE_FLASH) + 's');
}
function prevoirFlash(messages) {
    textePrevu = messages.join('   ★   ');
    if (!flash.textContent) { flash.textContent = textePrevu; regleVitesse(); }
}
flash.addEventListener('animationiteration', () => {
    if (flash.textContent !== textePrevu) { flash.textContent = textePrevu; regleVitesse(); }
});

// ---------- Annonce plein écran ----------

const fileAnnonces = [];
let annonceEnCours = false;
function annoncer(objectifs) {
    fileAnnonces.push(...objectifs);
    if (!annonceEnCours) suivante();
}
function suivante() {
    const objectif = fileAnnonces.shift();
    const annonce = $('annonce');
    if (!objectif) { annonce.hidden = true; annonceEnCours = false; return; }
    annonceEnCours = true;
    $('annonce-titre').textContent = `🎉 ${objectif.titre} · ${formaterEuros(objectif.somme)}`;
    annonce.hidden = false;
    annonce.style.animation = 'none'; void annonce.offsetWidth; annonce.style.animation = ''; // rejoue l'entrée
    setTimeout(suivante, DUREE_ANNONCE);
}

// ---------- Horloge ----------

function horloge() {
    $('horloge').textContent = new Date().toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
}
horloge();
setInterval(horloge, 10000);

// ---------- Boucle ----------

let etat = JSON.parse($('tele-donnees').textContent);
let leader = null;

function appliquer(donnees, ancien) {
    afficherEquipes(donnees.equipes);
    afficherTop10(donnees.top10);
    afficherObjectifs(donnees);
    afficherArgent(donnees);
    prevoirFlash(messagesFlash(donnees, leader));
    leader = leaderUid(donnees);
    annoncer(objectifsFranchis(ancien, donnees));
}

async function rafraichir() {
    try {
        const reponse = await fetch(racine.dataset.url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
        if (reponse.ok) {
            const nouveau = await reponse.json();
            appliquer(nouveau, etat);
            etat = nouveau;
        }
    } catch {
        // réseau coupé ou serveur indisponible : on garde l'affichage et on réessaie
    } finally {
        setTimeout(rafraichir, INTERVALLE);
    }
}

appliquer(etat, null);
setTimeout(rafraichir, INTERVALLE);
```

- [ ] **Step 2 : Build**

Run : `npx vite build --config vite.config.local.js`
Attendu : build sans erreur.

- [ ] **Step 3 : Vérification manuelle dans le navigateur** (critère de réussite de la spec)

Lancer `php artisan serve --port=8000`, se connecter avec l'admin de test, ouvrir le dashboard et cliquer « Affichage Télé » (nouvel onglet), en plein écran (F11). Vérifier, en notant chaque point :
1. L'écran ressemble à la maquette retenue (fond turquoise, bandeau jaune EN DIRECT, barres d'équipes, top 10, bandeau blanc de l'argent, bandeau FLASH qui défile), sans barre de défilement, en 1920×1080.
2. Ajouter des points à un participant depuis le dashboard : en 5 s au plus, son score défile, la barre de son équipe s'allonge, le total augmente — sans rechargement ni clignotement.
3. Ajouter assez de points pour qu'un participant gagne une place : sa ligne glisse vers le haut.
4. Créer un objectif juste au-dessus du total, puis ajouter les points qui le franchissent : l'annonce rose plein écran s'affiche ~6 s, puis l'objectif passe en vert « ✅ ».
5. Faire passer une autre équipe en tête : le bandeau affiche « … passe en tête ! » au passage suivant.
6. Couper `php artisan serve` 20 s puis le relancer : l'écran reste affiché sans erreur, puis reprend les mises à jour.
7. Ouvrir `/telethon/tele` sans clé : page 404.

- [ ] **Step 4 : Commit** (si autorisé)

```bash
git add resources/js/telethon_tele.js
git commit -m "Téléthon : mise à jour en direct de l'écran télé"
```

---

### Task 6 : Vérification finale

- [ ] **Step 1 : Suite complète**

Run : `php artisan test`
Attendu : tout passe sauf `Tests\Feature\ExampleTest` (échec connu, antérieur).

Run : `node --test tests/js/`
Attendu : PASS.

Run : `npx vite build --config vite.config.local.js`
Attendu : build sans erreur.

- [ ] **Step 2 : Vérifier qu'aucun fichier sensible n'est suivi**

Run : `git status --short`
Attendu : ni `.env`, ni `vite.config.local.js`, ni `.superpowers/` dans les fichiers ajoutés.

- [ ] **Step 3 : Signaler à Baptiste (sans y toucher)**

Code probablement mort : `resources/js/dashboard/tele.vue`, `resources/js/components/Dashbord.vue`, la route `/telethon/don`, le modèle `Donation`, la section « Donnation » commentée du dashboard, la colonne `goals.completed`. Rappeler d'ajouter `.superpowers/` au `.gitignore` et de renseigner `TELETHON_TELE_CLE` sur le serveur de production.
