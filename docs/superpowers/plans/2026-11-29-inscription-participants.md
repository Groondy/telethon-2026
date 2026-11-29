# Inscription des participants sans compte — plan de mise en œuvre

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Les participants s'inscrivent sans compte (prénom, nom, téléphone + questions décoratives) et sont placés dans une équipe équilibrée ; seuls les admins se connectent.

**Architecture:** Les participants restent dans la table `users` (e-mail rendu facultatif, téléphone unique). Un admin est un utilisateur ayant un rôle sur l'entité `telethon` ; un scope `User::participants()` les écarte des listes et classements. La logique commune (normalisation du téléphone, règles de validation, création + tirage d'équipe) vit dans deux petites classes réutilisées par l'inscription publique, l'ajout admin et la modification admin.

**Tech Stack:** Laravel 13, PHP 8.5, SQLite, Blade, Vite (config locale `vite.config.local.js`), PHPUnit 12 via `php artisan test`.

**Spec:** `docs/superpowers/specs/2026-11-29-inscription-participants-design.md`

## Global Constraints

- Interface et messages en français ; messages de validation en minuscule (préfixés à l'affichage, `ucfirst` sur les pages formulaire).
- Ne jamais supprimer de code mort : le mettre en commentaire avec l'en-tête `HypAIR désactivé pour le Téléthon` (routes) ou un commentaire Blade explicatif (vues).
- Téléphone stocké normalisé, format `^0[1-9][0-9]{8}$`, unique dans `users.num_tel`.
- Cookie d'inscription : nom `telethon_inscription`, chiffré (défaut Laravel), durée 60 jours (`86400` minutes).
- Équipe tirée au hasard parmi les moins remplies ; les admins ne comptent pas.
- Tests : `php artisan test` (SQLite en mémoire, `RefreshDatabase`). `tests/Feature/ExampleTest.php` échoue déjà avant ce plan (pas de `RefreshDatabase`) : ne pas le corriger, ne pas s'en inquiéter.
- Compilation des assets : `npx vite build --config vite.config.local.js` (ne pas toucher à `vite.config.js`).
- Commits locaux uniquement, **jamais de `git push`** ; ne jamais ajouter `vite.config.local.js` à un commit.
- Ne pas écraser `resources/views/telethon/home.blade.php` : éditer le fichier tel qu'il est.

## Review Focus

1. Téléphone tapé `+33 (0)6 12 34 56 78` : doit être accepté et normalisé en `0612345678` (test ajouté en Task 1).
2. Double clic / double envoi du formulaire d'inscription : le bouton se désactive à l'envoi pour éviter un second envoi qui finirait en « déjà inscrit » (test de présence en Task 3).
3. Recherche dashboard avec un numéro formaté (`06 12`) : doit retrouver la personne (test en Task 4).
4. Page résultat d'un participant dont l'admin a retiré l'équipe : doit afficher un message, pas planter (test en Task 3).
5. Inscription alors qu'aucune équipe n'existe : message clair, pas d'erreur 500 (test en Task 3).

---

## Structure des fichiers

| Fichier | Rôle |
|---|---|
| `database/migrations/2026_11_29_120000_participants_sans_compte.php` (créé) | `email` nullable, `num_tel` unique |
| `app/Support/Telephone.php` (créé) | Normaliser et afficher un numéro |
| `app/Support/InscriptionParticipant.php` (créé) | Règles/messages de validation communs ; création d'un participant + tirage d'équipe |
| `app/Models/User.php` (modifié) | Scope `participants()` |
| `app/Models/Team.php` (modifié) | `getSmallestTeams()` ignore les admins |
| `app/Http/Controllers/InscriptionController.php` (créé) | Formulaire, enregistrement, résultat, cookie |
| `resources/views/telethon/inscription.blade.php` (créé à partir de `questions.blade.php`) | Formulaire public |
| `resources/views/telethon/inscription_resultat.blade.php` (créé) | « Tu es dans l'équipe X » |
| `app/Http/Controllers/TelethonController.php` (modifié) | Dashboard (participants, téléphone, ajout), modification, accueil, télé |
| `resources/views/telethon/dashboard.blade.php` (modifié) | Colonne téléphone, cadre « Ajouter un membre » |
| `resources/views/telethon/edit_user.blade.php` (modifié) | Champ téléphone |
| `app/Console/Commands/TelethonAdmin.php` (créé) | `php artisan telethon:admin` |
| `routes/web.php` (modifié) | Nouvelles routes ; `/register` et `/telethon/questions` désactivées |
| `resources/views/login.blade.php`, `layouts/telethon.blade.php`, `telethon/home.blade.php` (modifiés) | Liens « Je m'inscris » / « Espace organisateurs » |
| `resources/css/telethon_form.scss`, `resources/css/telethon_admin.scss` (modifiés) | Styles résultat et cadre d'ajout |
| `tests/Feature/Concerns/TelethonFixtures.php` (créé) | Équipes et admin de test réutilisables |

---

### Task 1: Base de données et téléphone

**Files:**
- Create: `database/migrations/2026_11_29_120000_participants_sans_compte.php`
- Create: `app/Support/Telephone.php`
- Test: `tests/Unit/TelephoneTest.php`, `tests/Feature/ParticipantsSansCompteMigrationTest.php`

**Interfaces:**
- Produces: `App\Support\Telephone::normaliser(?string $saisie): ?string` ; `App\Support\Telephone::afficher(?string $numero): string` ; colonnes `users.email` nullable et `users.num_tel` unique.

- [ ] **Step 1: Write the failing tests**

`tests/Unit/TelephoneTest.php` :

```php
<?php

namespace Tests\Unit;

use App\Support\Telephone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TelephoneTest extends TestCase
{
    public static function saisies(): array
    {
        return [
            'espaces' => ['06 12 34 56 78', '0612345678'],
            'points' => ['06.12.34.56.78', '0612345678'],
            'tirets' => ['06-12-34-56-78', '0612345678'],
            'indicatif +33' => ['+33 6 12 34 56 78', '0612345678'],
            'indicatif 0033' => ['0033612345678', '0612345678'],
            'indicatif +33 (0)' => ['+33 (0)6 12 34 56 78', '0612345678'],
            'déjà propre' => ['0612345678', '0612345678'],
            'invalide conservé tel quel' => ['12 34', '1234'],
        ];
    }

    #[DataProvider('saisies')]
    public function test_normaliser(string $saisie, string $attendu): void
    {
        $this->assertSame($attendu, Telephone::normaliser($saisie));
    }

    public function test_normaliser_vide_donne_null(): void
    {
        $this->assertNull(Telephone::normaliser(null));
        $this->assertNull(Telephone::normaliser('   '));
    }

    public function test_afficher(): void
    {
        $this->assertSame('06 12 34 56 78', Telephone::afficher('0612345678'));
        $this->assertSame('', Telephone::afficher(null));
        $this->assertSame('1234', Telephone::afficher('1234'));
    }
}
```

`tests/Feature/ParticipantsSansCompteMigrationTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParticipantsSansCompteMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_plusieurs_utilisateurs_sans_email_ni_telephone(): void
    {
        User::factory()->create(['email' => null, 'num_tel' => null]);
        User::factory()->create(['email' => null, 'num_tel' => null]);

        $this->assertSame(2, User::whereNull('email')->count());
    }

    public function test_le_telephone_est_unique(): void
    {
        User::factory()->create(['email' => null, 'num_tel' => '0612345678']);

        $this->expectException(QueryException::class);
        User::factory()->create(['email' => null, 'num_tel' => '0612345678']);
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter='TelephoneTest|ParticipantsSansCompteMigrationTest'`
Expected: FAIL — `Class "App\Support\Telephone" not found` et contrainte NOT NULL sur `users.email`.

- [ ] **Step 3: Write the implementation**

`app/Support/Telephone.php` :

```php
<?php

namespace App\Support;

/**
 * Numéros de téléphone des participants : stockés sous la forme 0612345678.
 */
final class Telephone
{
    /** Retire espaces, points et tirets ; +33 / 0033 / +33 (0) deviennent 0. Vide => null. */
    public static function normaliser(?string $saisie): ?string
    {
        if ($saisie === null) {
            return null;
        }

        $numero = preg_replace('/[\s.\-]/', '', $saisie);

        if ($numero === '') {
            return null;
        }

        return preg_replace('/^(\+33\(0\)|\+33|0033)/', '0', $numero);
    }

    /** 0612345678 => "06 12 34 56 78" ; tout autre format est rendu tel quel. */
    public static function afficher(?string $numero): string
    {
        if ($numero === null) {
            return '';
        }

        return strlen($numero) === 10 ? implode(' ', str_split($numero, 2)) : $numero;
    }
}
```

`database/migrations/2026_11_29_120000_participants_sans_compte.php` :

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Téléthon : les participants n'ont pas de compte (pas d'e-mail), ils sont identifiés par leur téléphone.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->unique('num_tel');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['num_tel']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter='TelephoneTest|ParticipantsSansCompteMigrationTest'`
Expected: PASS (12 tests). Puis `php artisan test --filter=Telethon` : les 12 tests existants restent verts.

- [ ] **Step 5: Commit**

```bash
git add app/Support/Telephone.php database/migrations/2026_11_29_120000_participants_sans_compte.php tests/Unit/TelephoneTest.php tests/Feature/ParticipantsSansCompteMigrationTest.php
git commit -m "Téléthon : e-mail facultatif, téléphone unique et normalisé"
```

---

### Task 2: Participants, équilibre des équipes et création

**Files:**
- Modify: `app/Models/User.php` (ajout d'un scope)
- Modify: `app/Models/Team.php` (`getSmallestTeams`)
- Create: `app/Support/InscriptionParticipant.php`
- Create: `tests/Feature/Concerns/TelethonFixtures.php`
- Test: `tests/Feature/InscriptionParticipantTest.php`

**Interfaces:**
- Consumes: `Telephone` (Task 1, indirectement via les règles).
- Produces:
  - `User::participants()` (scope local : `User::participants()->...`, `User::query()->participants()`).
  - `Team::getSmallestTeams(): Collection` d'objets `{uid, couleur, total}` (admins non comptés).
  - `App\Support\InscriptionParticipant::regles(?User $ignorer = null, bool $telephoneObligatoire = true): array`
  - `App\Support\InscriptionParticipant::messages(): array`
  - `App\Support\InscriptionParticipant::creer(array $valide, bool $rgpd): User` — `$valide` contient `prenom`, `nom`, `num_tel` ; renvoie l'utilisateur avec `team` chargée ; lève `ValidationException` (clé `equipe`) s'il n'existe aucune équipe.
  - Trait de test `Tests\Feature\Concerns\TelethonFixtures` : `creerEquipes(): void` (e1..e4), `creerAdmin(array $attributs = []): User`.

- [ ] **Step 1: Write the fixtures trait and the failing tests**

`tests/Feature/Concerns/TelethonFixtures.php` :

```php
<?php

namespace Tests\Feature\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait TelethonFixtures
{
    protected function creerEquipes(): void
    {
        DB::table('teams')->insert([
            ['uid' => 'e1', 'label' => 'Etchebest', 'couleur' => '#ff815a'],
            ['uid' => 'e2', 'label' => 'Nabilla', 'couleur' => '#ef6bbf'],
            ['uid' => 'e3', 'label' => 'Père Fouras', 'couleur' => '#70c247'],
            ['uid' => 'e4', 'label' => 'Lepers', 'couleur' => '#4343ba'],
        ]);
    }

    /** Admin = organisateur de l'entité "telethon". */
    protected function creerAdmin(array $attributs = []): User
    {
        DB::table('entites')->insertOrIgnore(['uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true]);

        $admin = User::factory()->create(['prenom' => 'Ada', 'nom' => 'Admin'] + $attributs);
        $role = (string) Str::uuid();
        DB::table('roles_list')->insert(['uid' => $role, 'name' => 'orga', 'ordre' => 0]);
        DB::table('roles')->insert(['entite_uid' => 'telethon', 'user_uid' => $admin->uid, 'role_uid' => $role]);

        return $admin;
    }
}
```

`tests/Feature/InscriptionParticipantTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\User;
use App\Support\InscriptionParticipant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class InscriptionParticipantTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private function donnees(int $i): array
    {
        return ['prenom' => "Prénom$i", 'nom' => "Nom$i", 'num_tel' => sprintf('06000000%02d', $i)];
    }

    public function test_le_scope_participants_exclut_les_admins(): void
    {
        $admin = $this->creerAdmin();
        $participant = User::factory()->create();

        $uids = User::participants()->pluck('uid');
        $this->assertTrue($uids->contains($participant->uid));
        $this->assertFalse($uids->contains($admin->uid));
    }

    public function test_creer_enregistre_le_participant_sans_compte(): void
    {
        $this->creerEquipes();

        $p = InscriptionParticipant::creer($this->donnees(1), rgpd: true);

        $this->assertSame('Prénom1', $p->prenom);
        $this->assertSame('0600000001', $p->num_tel);
        $this->assertNull($p->email);
        $this->assertNull($p->password);
        $this->assertTrue((bool) $p->RGPD);
        $this->assertNotNull($p->team);
    }

    public function test_les_equipes_restent_equilibrees(): void
    {
        $this->creerEquipes();

        foreach (range(1, 8) as $i) {
            InscriptionParticipant::creer($this->donnees($i), rgpd: true);
        }

        foreach (Team::withCount('users')->get() as $equipe) {
            $this->assertSame(2, $equipe->users_count, "Équipe {$equipe->label}");
        }
    }

    public function test_les_admins_ne_comptent_pas_dans_l_equilibre(): void
    {
        $this->creerEquipes();
        $this->creerAdmin(['team_uid' => 'e1']);

        foreach (range(1, 4) as $i) {
            InscriptionParticipant::creer($this->donnees($i), rgpd: true);
        }

        foreach (Team::all() as $equipe) {
            $this->assertSame(1, User::participants()->where('team_uid', $equipe->uid)->count(), "Équipe {$equipe->label}");
        }
    }

    public function test_sans_equipe_une_erreur_de_validation_est_levee(): void
    {
        try {
            InscriptionParticipant::creer($this->donnees(1), rgpd: true);
            $this->fail('Une ValidationException était attendue.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('equipe', $e->errors());
        }

        $this->assertSame(0, User::count());
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=InscriptionParticipantTest`
Expected: FAIL — `Call to undefined method ... participants()` et `Class "App\Support\InscriptionParticipant" not found`.

- [ ] **Step 3: Write the implementation**

`app/Models/User.php` — ajouter l'import en haut (avec les autres `use`) :

```php
use Illuminate\Database\Eloquent\Builder;
```

et la méthode, juste après `organizerWithinEntities()` :

```php
    // Téléthon : participants = tous les utilisateurs sauf les organisateurs (rôle sur l'entité "telethon")
    public function scopeParticipants(Builder $query): Builder
    {
        return $query->whereDoesntHave('organizerWithinEntities', function ($entites) {
            $entites->where('entites.uid', 'telethon');
        });
    }
```

`app/Models/Team.php` — remplacer toute la méthode `getSmallestTeams()` par :

```php
    public static function getSmallestTeams()
    {
        // Seuls les participants comptent : les organisateurs (rôle sur l'entité "telethon") sont ignorés
        $admins = DB::table('roles')->where('entite_uid', 'telethon')->select('user_uid');

        $teamCounts = DB::table('teams')
            ->leftJoin('users', function ($join) use ($admins) {
                $join->on('teams.uid', '=', 'users.team_uid')
                    ->whereNotIn('users.uid', $admins);
            })
            ->select(
                'teams.uid',
                'teams.couleur',
                DB::raw('COUNT(users.uid) as total')
            )
            ->groupBy('teams.uid', 'teams.couleur')
            ->get();

        $minimum = $teamCounts->min('total');

        return $teamCounts->where('total', $minimum);
    }
```

`app/Support/InscriptionParticipant.php` :

```php
<?php

namespace App\Support;

use App\Models\Team;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Règles et création d'un participant du Téléthon (sans compte), partagées par
 * l'inscription publique, l'ajout par un admin et la modification par un admin.
 * Le champ "num_tel" doit déjà être passé par Telephone::normaliser().
 */
final class InscriptionParticipant
{
    public static function regles(?User $ignorer = null, bool $telephoneObligatoire = true): array
    {
        return [
            'prenom' => ['required', 'string', 'max:255'],
            'nom' => ['required', 'string', 'max:255'],
            'num_tel' => [
                $telephoneObligatoire ? 'required' : 'nullable',
                'regex:/^0[1-9][0-9]{8}$/',
                Rule::unique('users', 'num_tel')->ignore($ignorer?->uid, 'uid'),
            ],
        ];
    }

    public static function messages(): array
    {
        return [
            'prenom.required' => 'le prénom est obligatoire.',
            'nom.required' => 'le nom est obligatoire.',
            '*.max' => 'un champ dépasse 255 caractères.',
            'num_tel.required' => 'le numéro de téléphone est obligatoire.',
            'num_tel.regex' => 'numéro de téléphone invalide (10 chiffres).',
            'num_tel.unique' => 'ce numéro est déjà inscrit.',
        ];
    }

    /** Crée le participant dans une des équipes les moins remplies, tirée au hasard. */
    public static function creer(array $valide, bool $rgpd): User
    {
        $equipes = Team::getSmallestTeams();

        if ($equipes->isEmpty()) {
            throw ValidationException::withMessages([
                'equipe' => "aucune équipe n'existe encore.",
            ]);
        }

        $participant = new User();
        $participant->prenom = $valide['prenom'];
        $participant->nom = $valide['nom'];
        $participant->num_tel = $valide['num_tel'];
        $participant->RGPD = $rgpd;
        $participant->team_uid = $equipes->random()->uid;
        $participant->save();

        return $participant->load('team');
    }
}
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test --filter='InscriptionParticipantTest|Telethon'`
Expected: PASS (5 nouveaux + 12 existants).

- [ ] **Step 5: Commit**

```bash
git add app/Models/User.php app/Models/Team.php app/Support/InscriptionParticipant.php tests/Feature/Concerns/TelethonFixtures.php tests/Feature/InscriptionParticipantTest.php
git commit -m "Téléthon : participants, équilibre des équipes hors admins, création commune"
```

---

### Task 3: Inscription publique

**Files:**
- Create: `app/Http/Controllers/InscriptionController.php`
- Rename + rewrite: `resources/views/telethon/questions.blade.php` → `resources/views/telethon/inscription.blade.php`
- Create: `resources/views/telethon/inscription_resultat.blade.php`
- Modify: `routes/web.php` (nouvelles routes, `/telethon/questions` désactivée)
- Modify: `resources/css/telethon_form.scss` (page résultat)
- Test: `tests/Feature/InscriptionPubliqueTest.php`

**Interfaces:**
- Consumes: `Telephone::normaliser`, `InscriptionParticipant::regles/messages/creer`, `User::participants()`, trait `TelethonFixtures`.
- Produces: routes nommées `inscription` (GET/POST `/inscription`) et `inscription.resultat` (GET `/inscription/resultat`) ; constante `InscriptionController::COOKIE = 'telethon_inscription'`.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/InscriptionPubliqueTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Http\Controllers\InscriptionController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class InscriptionPubliqueTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private function inscrire(array $donnees = [])
    {
        return $this->from('/inscription')->post('/inscription', $donnees + [
            'prenom' => 'Victor',
            'nom' => 'Pages',
            'num_tel' => '+33 6 12 34 56 78',
            'q1' => 'Le chocolat',  // question décorative : ignorée
            'accept_cgu' => '1',
        ]);
    }

    public function test_le_formulaire_est_public(): void
    {
        $this->get('/inscription')
            ->assertOk()
            ->assertSee('name="num_tel"', false)
            ->assertSee('name="q1"', false)              // bloc de questions présent
            ->assertSee('disabled = true', false);       // anti double envoi (Review Focus 2)
    }

    public function test_inscription_cree_le_participant_et_pose_le_cookie(): void
    {
        $this->creerEquipes();

        $reponse = $this->inscrire()->assertRedirect(route('inscription.resultat'));

        $participant = User::where('num_tel', '0612345678')->firstOrFail();
        $this->assertNull($participant->email);
        $this->assertNotNull($participant->team_uid);
        $reponse->assertCookie(InscriptionController::COOKIE, $participant->uid);
    }

    public function test_la_page_resultat_affiche_l_equipe(): void
    {
        $this->creerEquipes();
        $this->inscrire();
        $participant = User::where('num_tel', '0612345678')->firstOrFail();

        $this->withCookie(InscriptionController::COOKIE, $participant->uid)
            ->get('/inscription/resultat')
            ->assertOk()
            ->assertSee($participant->team->label)
            ->assertSee('logo_' . $participant->team_uid . '.png', false);
    }

    public function test_avec_le_cookie_le_formulaire_renvoie_au_resultat(): void
    {
        $this->creerEquipes();
        $this->inscrire();
        $participant = User::where('num_tel', '0612345678')->firstOrFail();

        $this->withCookie(InscriptionController::COOKIE, $participant->uid)
            ->get('/inscription')
            ->assertRedirect(route('inscription.resultat'));
    }

    public function test_le_cookie_d_un_participant_supprime_est_ignore(): void
    {
        $this->withCookie(InscriptionController::COOKIE, 'uid-inexistant')
            ->get('/inscription')
            ->assertOk();

        $this->withCookie(InscriptionController::COOKIE, 'uid-inexistant')
            ->get('/inscription/resultat')
            ->assertRedirect(route('inscription'));
    }

    public function test_resultat_d_un_participant_sans_equipe(): void
    {
        $participant = User::factory()->create(['email' => null, 'team_uid' => null]);

        $this->withCookie(InscriptionController::COOKIE, $participant->uid)
            ->get('/inscription/resultat')
            ->assertOk()
            ->assertSee('annoncée');
    }

    public function test_numero_invalide_refuse(): void
    {
        $this->creerEquipes();

        $this->inscrire(['num_tel' => '12 34'])
            ->assertRedirect('/inscription')
            ->assertSessionHasErrors('num_tel');

        $this->assertSame(0, User::count());
    }

    public function test_doublon_refuse_meme_tape_autrement(): void
    {
        $this->creerEquipes();
        $this->inscrire();

        $this->inscrire(['num_tel' => '06.12.34.56.78', 'prenom' => 'Autre'])
            ->assertSessionHasErrors(['num_tel' => 'ce numéro est déjà inscrit.']);

        $this->assertSame(1, User::count());
    }

    public function test_cgu_obligatoires(): void
    {
        $this->creerEquipes();

        $this->inscrire(['accept_cgu' => null])->assertSessionHasErrors('accept_cgu');
    }

    public function test_sans_equipe_message_clair(): void
    {
        $this->inscrire()
            ->assertRedirect('/inscription')
            ->assertSessionHasErrors('equipe');
    }

    public function test_l_ancienne_page_questions_redirige_vers_l_accueil(): void
    {
        $this->get('/telethon/questions')->assertRedirect('/');
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=InscriptionPubliqueTest`
Expected: FAIL — `Class "App\Http\Controllers\InscriptionController" not found` (et `/inscription` redirige vers `/`).

- [ ] **Step 3: Write the controller**

`app/Http/Controllers/InscriptionController.php` :

```php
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
```

- [ ] **Step 4: Routes**

Dans `routes/web.php`, ajouter l'import après `use App\Http\Controllers\EventController;` :

```php
use App\Http\Controllers\InscriptionController;
```

Remplacer :

```php
Route::get('/telethon/questions', function(){
    return view('telethon.questions');
});
```

par :

```php
// HypAIR désactivé pour le Téléthon : remplacé par /inscription
/*
Route::get('/telethon/questions', function(){
    return view('telethon.questions');
});
*/

// Inscription publique des participants (sans compte)
Route::get('/inscription', [InscriptionController::class, 'formulaire'])->name('inscription');
Route::post('/inscription', [InscriptionController::class, 'enregistrer']);
Route::get('/inscription/resultat', [InscriptionController::class, 'resultat'])->name('inscription.resultat');
```

- [ ] **Step 5: Views**

Run: `git mv resources/views/telethon/questions.blade.php resources/views/telethon/inscription.blade.php`

Puis remplacer tout le contenu de `resources/views/telethon/inscription.blade.php` par :

```blade
@extends('layouts.telethon')

@section('titre', 'Inscription')

@section('content')

    <main id="main-content">
        <section>

            <h1>Je m'inscris</h1>

            <p class="explication">
                Réponds à quelques questions : à la fin, tu découvres ton équipe !
            </p>

            {{-- Le bouton se désactive à l'envoi pour éviter une double inscription (double clic) --}}
            <form method="POST" action="{{ route('inscription') }}"
                onsubmit="this.querySelector('button[type=submit]').disabled = true;">
                @csrf

                @if ($errors->any())
                    <div class="erreurs">
                        @foreach ($errors->all() as $error)
                            <div>{{ ucfirst($error) }}</div>
                        @endforeach
                    </div>
                @endif

                <h2>Qui es-tu ?</h2>

                <div class="groupe card">
                    <label class="input_groupe">
                        <p class="titre">* Prénom :</p>
                        <input type="text" name="prenom" class="input" required maxlength="255"
                            autocomplete="given-name" value="{{ old('prenom') }}" />
                    </label>

                    <label class="input_groupe">
                        <p class="titre">* Nom :</p>
                        <input type="text" name="nom" class="input" required maxlength="255"
                            autocomplete="family-name" value="{{ old('nom') }}" />
                    </label>

                    <label class="input_groupe">
                        <p class="titre">* Numéro de téléphone :</p>
                        <p class="description">10 chiffres, par exemple 06 12 34 56 78</p>
                        <input type="tel" name="num_tel" class="input" required inputmode="tel"
                            autocomplete="tel" placeholder="06 12 34 56 78" value="{{ old('num_tel') }}" />
                    </label>
                </div>

                {{-- ========== QUESTIONS À ÉCRIRE ==========
                     Questions « pour l'ambiance » : leurs réponses (q1, q2, q3...) sont envoyées
                     mais ni vérifiées ni enregistrées. Remplacer les exemples ci-dessous. --}}
                <h2>Quelques questions</h2>

                <div class="groupe card">
                    <label class="input_groupe">
                        <p class="titre">Exemple : quel est ton dessert préféré ?</p>
                        <select name="q1" class="input">
                            <option value="">Choisir une réponse</option>
                            <option>Les crêpes</option>
                            <option>Les gaufres</option>
                            <option>Les bonbons</option>
                        </select>
                    </label>

                    <label class="input_groupe">
                        <p class="titre">Exemple : plutôt sport ou jeux de société ?</p>
                        <select name="q2" class="input">
                            <option value="">Choisir une réponse</option>
                            <option>Sport</option>
                            <option>Jeux de société</option>
                            <option>Les deux !</option>
                        </select>
                    </label>

                    <label class="input_groupe">
                        <p class="titre">Exemple : un mot pour décrire ton énergie du jour ?</p>
                        <input type="text" name="q3" class="input" maxlength="255" />
                    </label>
                </div>
                {{-- ========== FIN DES QUESTIONS ========== --}}

                <h2>Validation</h2>

                <div class="groupe card">
                    <label class="input_groupe">
                        <div>
                            <input type="checkbox" name="accept_cgu" value="1" required @checked(old('accept_cgu'))>
                            <span>
                                J'ai lu et j'accepte les
                                <a href="{{ route('cgu') }}" target="_blank" rel="noopener noreferrer" class="couleur">conditions générales d'utilisation</a>
                                et la
                                <a href="{{ route('confidentialite') }}" target="_blank" rel="noopener noreferrer" class="couleur">politique de confidentialité</a>.
                            </span>
                        </div>
                    </label>
                </div>

                <span>* Les champs marqués d'une astérisque sont obligatoires</span>

                <button type="submit" class="bouton primaire" style="float:right;">
                    <span>DÉCOUVRIR MON ÉQUIPE</span>
                </button>

            </form>

        </section>
    </main>

@endsection
```

Créer `resources/views/telethon/inscription_resultat.blade.php` :

```blade
@extends('layouts.telethon')

@section('titre', 'Ton équipe')

@section('content')

    <main id="main-content">
        <section class="resultat-equipe">

            @if ($equipe)
                <p class="explication">Bravo {{ $participant->prenom }}, tu es inscrit(e) !</p>

                <h1>
                    Tu es dans l'équipe
                    <span style="color: {{ $equipe->couleur }}">{{ $equipe->label }}</span> !
                </h1>

                <img class="resultat-logo" src="/images/telethon/logo_{{ $equipe->uid }}.png"
                    alt="Logo de l'équipe {{ $equipe->label }}" style="border-color: {{ $equipe->couleur }}">
            @else
                <h1>Tu es inscrit(e) !</h1>
                <p class="explication">Ton équipe sera annoncée par les organisateurs.</p>
            @endif

            <p><a href="/" class="couleur">← Retour à l'accueil</a></p>

        </section>
    </main>

@endsection
```

À la fin de `resources/css/telethon_form.scss`, ajouter :

```scss
// Page "Tu es dans l'équipe X" (inscription_resultat)
.telethon-main .resultat-equipe {
    text-align: center;

    .resultat-logo {
        display: block;
        width: min(240px, 70vw);
        height: auto;
        margin: 30px auto;
        padding: 15px;
        background: #fff;
        border: 4px solid var(--black);
        border-radius: 24px;
        box-shadow: 6px 6px 0 var(--black);
    }
}
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan view:clear && php artisan test --filter='InscriptionPubliqueTest|Telethon|InscriptionParticipantTest'`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/InscriptionController.php resources/views/telethon/inscription.blade.php resources/views/telethon/inscription_resultat.blade.php resources/css/telethon_form.scss routes/web.php tests/Feature/InscriptionPubliqueTest.php
git commit -m "Téléthon : inscription publique sans compte avec tirage d'équipe"
```

(`git mv` a déjà indexé la suppression de `questions.blade.php`.)

---

### Task 4: Dashboard — participants seulement, téléphone, « Ajouter un membre »

**Files:**
- Modify: `app/Http/Controllers/TelethonController.php` (`dashboard`, nouvelle méthode `ajouterMembre`)
- Modify: `routes/web.php`
- Modify: `resources/views/telethon/dashboard.blade.php`
- Modify: `resources/css/telethon_admin.scss`
- Modify: `tests/Feature/TelethonAddPointsDialogTest.php` (comptages)
- Test: `tests/Feature/TelethonAjoutMembreTest.php`

**Interfaces:**
- Consumes: `Telephone::normaliser/afficher`, `InscriptionParticipant`, `User::participants()`, `TelethonFixtures`.
- Produces: route nommée `membres.store` (POST `/telethon/membres`) ; sac d'erreurs `ajout`.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonAjoutMembreTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonAjoutMembreTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
    }

    private function ajouter(User $auteur, array $donnees)
    {
        return $this->actingAs($auteur)
            ->from('/telethon/dashboard?search=x')
            ->post(route('membres.store'), $donnees);
    }

    public function test_le_dashboard_n_affiche_pas_les_admins(): void
    {
        User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages']);

        $this->actingAs($this->admin)->get('/telethon/dashboard')
            ->assertOk()
            ->assertSee('Victor')
            ->assertDontSee('data-nom="Ada Admin"', false);
    }

    public function test_le_telephone_est_affiche_et_cherchable(): void
    {
        User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages', 'num_tel' => '0612345678']);
        User::factory()->create(['prenom' => 'Océane', 'nom' => 'Becker', 'num_tel' => '0798765432']);

        $this->actingAs($this->admin)->get('/telethon/dashboard')->assertSee('06 12 34 56 78');

        // Review Focus 3 : recherche avec un numéro formaté
        $this->actingAs($this->admin)->get('/telethon/dashboard?search=06 12')
            ->assertSee('Victor')
            ->assertDontSee('Becker');
    }

    public function test_un_admin_ajoute_un_membre(): void
    {
        $this->ajouter($this->admin, ['prenom' => 'Jules', 'nom' => 'Robert', 'num_tel' => '06 11 22 33 44'])
            ->assertRedirect('/telethon/dashboard?search=x')
            ->assertSessionHas('success');

        $membre = User::where('num_tel', '0611223344')->firstOrFail();
        $this->assertNotNull($membre->team_uid);
        $this->assertNull($membre->email);
        $this->assertStringContainsString($membre->team->label, session('success'));
    }

    public function test_les_erreurs_vont_dans_le_sac_ajout_et_rouvrent_le_cadre(): void
    {
        $this->ajouter($this->admin, ['prenom' => '', 'nom' => 'Robert', 'num_tel' => '12'])
            ->assertSessionHasErrors(['prenom', 'num_tel'], null, 'ajout');

        $this->actingAs($this->admin)->get('/telethon/dashboard')
            ->assertSee('data-ouvrir="1"', false);
    }

    public function test_un_participant_ne_peut_pas_ajouter(): void
    {
        $participant = User::factory()->create();

        $this->ajouter($participant, ['prenom' => 'Jules', 'nom' => 'Robert', 'num_tel' => '0611223344'])
            ->assertNotFound();

        $this->assertFalse(User::where('num_tel', '0611223344')->exists());
    }
}
```

Dans `tests/Feature/TelethonAddPointsDialogTest.php`, remplacer :

```php
        // 5 personnes listées, mais un seul cadre avec un bouton par article
        $this->assertSame(1, substr_count($html, '<dialog'));
        $this->assertSame(1, substr_count($html, 'Crêpe'));
        $this->assertSame(1, substr_count($html, 'Gaufre'));

        // Chaque ligne a son bouton qui ouvre le cadre pour la bonne personne
        $this->assertSame(5, substr_count($html, 'data-points-url='));
```

par :

```php
        // 4 participants listés (l'admin est exclu), mais un seul cadre de points avec un bouton par article
        $this->assertSame(1, substr_count($html, 'id="points-dialog"'));
        $this->assertSame(1, substr_count($html, 'Crêpe'));
        $this->assertSame(1, substr_count($html, 'Gaufre'));

        // Chaque ligne a son bouton qui ouvre le cadre pour la bonne personne
        $this->assertSame(4, substr_count($html, 'data-points-url='));
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter='TelethonAjoutMembreTest|TelethonAddPointsDialogTest'`
Expected: FAIL — `Route [membres.store] not defined`, admin visible, comptage 5 ≠ 4.

- [ ] **Step 3: Controller**

Dans `app/Http/Controllers/TelethonController.php`, ajouter les imports :

```php
use App\Support\InscriptionParticipant;
use App\Support\Telephone;
use Illuminate\Validation\ValidationException;
```

Dans `dashboard()`, remplacer :

```php
        $query = User::query()->withSum('pointsTelethon', 'nb_points');
```

par :

```php
        $query = User::query()->participants()->withSum('pointsTelethon', 'nb_points');
```

et remplacer :

```php
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('prenom', 'like', '%' . $search . '%')
                  ->orWhere('nom', 'like', '%' . $search . '%');
            });
        }
```

par :

```php
        if (!empty($search)) {
            $chiffres = preg_replace('/\D/', '', $search); // "06 12" cherche aussi "0612" dans les numéros
            $query->where(function ($q) use ($search, $chiffres) {
                $q->where('prenom', 'like', '%' . $search . '%')
                  ->orWhere('nom', 'like', '%' . $search . '%');
                if ($chiffres !== '') {
                    $q->orWhere('num_tel', 'like', '%' . $chiffres . '%');
                }
            });
        }
```

Ajouter la méthode juste avant `public function editUser` :

```php
   // Ajout d'un participant par un admin (même règles que l'inscription publique)
   public function ajouterMembre(Request $request)
   {
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

       $request->merge(['num_tel' => Telephone::normaliser($request->input('num_tel'))]);

       // Sac d'erreurs "ajout" : le dashboard rouvre le cadre avec les erreurs et la saisie
       $valide = $request->validateWithBag('ajout', InscriptionParticipant::regles(), InscriptionParticipant::messages());

       try {
           $membre = InscriptionParticipant::creer($valide, rgpd: false);
       } catch (ValidationException $e) {
           throw $e->errorBag('ajout');
       }

       return back()
           ->with('success', $membre->prenom . ' ' . $membre->nom . ' a été ajouté(e) dans l\'équipe ' . $membre->team->label . '.');
   }

```

- [ ] **Step 4: Route**

Dans `routes/web.php`, juste après le bloc `->name('users.addPoints');` ajouter :

```php

    // Ajouter un participant depuis le dashboard
    Route::post('/telethon/membres', [
        TelethonController::class,
        'ajouterMembre'
    ])->name('membres.store');
```

- [ ] **Step 5: Dashboard view**

Dans `resources/views/telethon/dashboard.blade.php` :

a) Remplacer :

```blade
            <div class="table-header">

                <h2>Liste des utilisateurs</h2>

            </div>
```

par :

```blade
            <div class="table-header">

                <h2>Liste des participants</h2>

                <button type="button" class="btn btn-primary" id="ouvrir-ajout">
                    Ajouter un membre
                </button>

            </div>
```

b) Dans l'en-tête du tableau, remplacer `                        <th>Nom</th>` par :

```blade
                        <th>Nom</th>
                        <th>Téléphone</th>
```

c) Dans la ligne, remplacer :

```blade
                            <td>{{ $user->nom }}</td>

                            <td>
                                {{ $user->team->label ?? "" }}
```

par :

```blade
                            <td>{{ $user->nom }}</td>

                            <td>{{ \App\Support\Telephone::afficher($user->num_tel) }}</td>

                            <td>
                                {{ $user->team->label ?? "" }}
```

d) Remplacer `<td colspan="5" class="text-center py-4">` par `<td colspan="6" class="text-center py-4">`.

e) Juste avant `{{-- Cadre "Ajouter des points" : un seul pour toute la page.`, insérer :

```blade
    {{-- Cadre "Ajouter un membre" : se rouvre tout seul si l'ajout a été refusé (data-ouvrir) --}}
    <dialog id="ajout-dialog" class="points-dialog" aria-labelledby="ajout-dialog-titre"
        @if($errors->ajout->any()) data-ouvrir="1" @endif>
      <div class="points-dialog-contenu">

        <div class="points-dialog-header">
            <h2 id="ajout-dialog-titre">Ajouter un membre</h2>
            <button type="button" class="points-dialog-close" aria-label="Fermer">✕</button>
        </div>

        @if($errors->ajout->any())
            <div class="alert alert-danger">
                @foreach($errors->ajout->all() as $error)
                    <div>{{ ucfirst($error) }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('membres.store') }}" class="ajout-form">
            @csrf
            <label>
                Prénom
                <input type="text" name="prenom" required maxlength="255" value="{{ old('prenom') }}">
            </label>
            <label>
                Nom
                <input type="text" name="nom" required maxlength="255" value="{{ old('nom') }}">
            </label>
            <label>
                Téléphone
                <input type="tel" name="num_tel" required inputmode="tel" placeholder="06 12 34 56 78" value="{{ old('num_tel') }}">
            </label>
            <p class="ajout-note">L'équipe est choisie automatiquement parmi les moins remplies.</p>
            <button type="submit" class="btn btn-sm btn-success">Ajouter</button>
        </form>

      </div>
    </dialog>

```

f) Dans le script, remplacer :

```js
        dialog.querySelector('.points-dialog-close').addEventListener('click', function () {
            dialog.close();
        });

        // Clic à côté du cadre = fermeture (la touche Échap est gérée par le navigateur)
        dialog.addEventListener('click', function (e) {
            if (e.target === dialog) dialog.close();
        });
```

par :

```js
        // ---------- Cadre "Ajouter un membre" ----------
        const dialogAjout = document.getElementById('ajout-dialog');

        document.getElementById('ouvrir-ajout').addEventListener('click', function () {
            dialogAjout.showModal();
        });

        if (dialogAjout.dataset.ouvrir) {
            dialogAjout.showModal(); // ajout refusé : on rouvre avec les erreurs et la saisie
        }

        // ---------- Fermeture des cadres ----------
        document.querySelectorAll('dialog.points-dialog').forEach(function (cadre) {
            cadre.querySelector('.points-dialog-close').addEventListener('click', function () {
                cadre.close();
            });

            // Clic à côté du cadre = fermeture (la touche Échap est gérée par le navigateur)
            cadre.addEventListener('click', function (e) {
                if (e.target === cadre) cadre.close();
            });
        });
```

- [ ] **Step 6: Styles**

À la fin de `resources/css/telethon_admin.scss`, ajouter :

```scss
// ========================================
// CADRE "AJOUTER UN MEMBRE"
// ========================================

.points-dialog .ajout-form {
    display: flex;
    flex-direction: column;
    gap: 0.9rem;

    label {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        font-weight: 700;
    }

    input {
        min-height: 40px;
        padding: 0.45rem 0.7rem;
        box-sizing: border-box;
        font: inherit;
        font-weight: 500;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #f8fafc;

        &:focus {
            outline: none;
            border-color: #6366f1;
        }
    }

    .ajout-note {
        margin: 0;
        font-size: 0.85rem;
        color: #64748b;
    }

    button {
        align-self: flex-end;
    }
}

.dashboard-page .table-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}
```

- [ ] **Step 7: Run tests to verify they pass**

Run: `php artisan view:clear && php artisan test --filter='Telethon|Inscription'`
Expected: PASS. Puis vérifier le script : `curl` n'est pas nécessaire ici, la vérification JS se fait en Task 8.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/TelethonController.php routes/web.php resources/views/telethon/dashboard.blade.php resources/css/telethon_admin.scss tests/Feature/TelethonAjoutMembreTest.php tests/Feature/TelethonAddPointsDialogTest.php
git commit -m "Téléthon : dashboard limité aux participants, téléphone et ajout de membre"
```

---

### Task 5: Téléphone dans la page « Modifier »

**Files:**
- Modify: `app/Http/Controllers/TelethonController.php` (`updateUser`)
- Modify: `resources/views/telethon/edit_user.blade.php`
- Test: `tests/Feature/TelethonUpdateUserTest.php` (ajouts)

**Interfaces:**
- Consumes: `InscriptionParticipant::regles(User $ignorer, false)`, `InscriptionParticipant::messages()`, `Telephone`.

- [ ] **Step 1: Write the failing tests**

Dans `tests/Feature/TelethonUpdateUserTest.php`, ajouter avant la dernière accolade de la classe :

```php
    public function test_un_admin_modifie_le_telephone(): void
    {
        $this->modifier($this->admin, ['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => 'e1', 'num_tel' => '+33 7 11 22 33 44'])
            ->assertRedirect(route('telethon.dashboard'));

        $this->assertSame('0711223344', $this->participant->refresh()->num_tel);
    }

    public function test_un_numero_deja_pris_est_refuse(): void
    {
        User::factory()->create(['num_tel' => '0711223344']);

        $this->modifier($this->admin, ['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => 'e1', 'num_tel' => '07 11 22 33 44'])
            ->assertSessionHasErrors('num_tel');
    }

    public function test_garder_son_propre_numero_est_accepte(): void
    {
        $this->participant->num_tel = '0711223344';
        $this->participant->save();

        $this->modifier($this->admin, ['prenom' => 'Victorien', 'nom' => 'Pages', 'team_uid' => 'e1', 'num_tel' => '0711223344'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Victorien', $this->participant->refresh()->prenom);
    }

    public function test_la_page_affiche_le_champ_telephone(): void
    {
        $this->actingAs($this->admin)->get($this->pageModification())
            ->assertSee('name="num_tel"', false);
    }
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonUpdateUserTest`
Expected: FAIL — le téléphone n'est pas enregistré, pas de champ `num_tel`.

- [ ] **Step 3: Implementation**

Dans `updateUser()`, remplacer :

```php
       // Validation (équipe vide = aucune équipe)
       $validated = $request->validate([
           'prenom' => ['required', 'string', 'max:255'],
           'nom' => ['required', 'string', 'max:255'],
           'team_uid' => ['nullable', 'exists:teams,uid'],
       ], [
           'prenom.required' => 'le prénom est obligatoire.',
           'nom.required' => 'le nom est obligatoire.',
           '*.max' => 'un champ dépasse 255 caractères.',
           'team_uid.exists' => "l'équipe choisie n'existe pas.",
       ]);

       $user->prenom = $validated['prenom'];
       $user->nom = $validated['nom'];
       $user->team_uid = $validated['team_uid'] ?? null;
```

par :

```php
       if ($request->exists('num_tel')) {
           $request->merge(['num_tel' => Telephone::normaliser($request->input('num_tel'))]);
       }

       // Validation (équipe vide = aucune équipe ; téléphone facultatif pour les anciens comptes, son propre numéro est accepté)
       $validated = $request->validate(
           InscriptionParticipant::regles($user, telephoneObligatoire: false) + ['team_uid' => ['nullable', 'exists:teams,uid']],
           InscriptionParticipant::messages() + ['team_uid.exists' => "l'équipe choisie n'existe pas."]
       );

       $user->prenom = $validated['prenom'];
       $user->nom = $validated['nom'];
       $user->team_uid = $validated['team_uid'] ?? null;
       if (array_key_exists('num_tel', $validated)) {
           $user->num_tel = $validated['num_tel'];
       }
```

Dans `resources/views/telethon/edit_user.blade.php`, juste après le bloc `<label>` du nom (celui qui contient `name="nom"`), ajouter :

```blade
                    <label class="input_groupe">
                        <p class="titre">Numéro de téléphone :</p>
                        <input type="tel" name="num_tel" class="input" inputmode="tel" placeholder="06 12 34 56 78"
                            value="{{ old('num_tel', \App\Support\Telephone::afficher($user->num_tel)) }}" />
                    </label>
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan view:clear && php artisan test --filter='Telethon|Inscription'`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add app/Http/Controllers/TelethonController.php resources/views/telethon/edit_user.blade.php tests/Feature/TelethonUpdateUserTest.php
git commit -m "Téléthon : téléphone modifiable dans la page Modifier"
```

---

### Task 6: Comptes admins par commande, fin de l'inscription avec compte

**Files:**
- Create: `app/Console/Commands/TelethonAdmin.php`
- Modify: `routes/web.php` (routes `/register` commentées)
- Modify: `resources/views/login.blade.php` (lien « Créer un compte » retiré)
- Test: `tests/Feature/TelethonAdminCommandTest.php`

**Interfaces:**
- Produces: commande `telethon:admin {prenom} {nom} {email}`, question `Mot de passe (8 caractères minimum)`, rôle `orga telethon`.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonAdminCommandTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TelethonAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private const QUESTION = 'Mot de passe (8 caractères minimum)';

    public function test_la_commande_cree_un_admin_qui_ouvre_le_dashboard(): void
    {
        $this->artisan('telethon:admin', ['prenom' => 'Baptiste', 'nom' => 'Orga', 'email' => 'orga@exemple.fr'])
            ->expectsQuestion(self::QUESTION, 'motdepasse')
            ->assertSuccessful();

        $admin = User::where('email', 'orga@exemple.fr')->firstOrFail();
        $this->assertTrue(Hash::check('motdepasse', $admin->password));
        $this->actingAs($admin)->get('/telethon/dashboard')->assertOk();
    }

    public function test_relancer_la_commande_ne_cree_pas_de_doublon(): void
    {
        foreach (['premier1', 'second22'] as $motDePasse) {
            $this->artisan('telethon:admin', ['prenom' => 'Baptiste', 'nom' => 'Orga', 'email' => 'orga@exemple.fr'])
                ->expectsQuestion(self::QUESTION, $motDePasse)
                ->assertSuccessful();
        }

        $this->assertSame(1, User::where('email', 'orga@exemple.fr')->count());
        $this->assertTrue(Hash::check('second22', User::where('email', 'orga@exemple.fr')->value('password')));
    }

    public function test_mot_de_passe_trop_court_refuse(): void
    {
        $this->artisan('telethon:admin', ['prenom' => 'Baptiste', 'nom' => 'Orga', 'email' => 'orga@exemple.fr'])
            ->expectsQuestion(self::QUESTION, 'court')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_l_inscription_avec_compte_est_desactivee(): void
    {
        $this->get('/register')->assertRedirect('/');
        $this->get('/login')->assertOk()->assertDontSee('Créer un compte');
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonAdminCommandTest`
Expected: FAIL — `The command "telethon:admin" does not exist.` et `/register` répond 200.

- [ ] **Step 3: Command**

`app/Console/Commands/TelethonAdmin.php` :

```php
<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Crée un organisateur du Téléthon (ou donne ce rôle à un compte existant, identifié par son e-mail)
class TelethonAdmin extends Command
{
    protected $signature = 'telethon:admin {prenom} {nom} {email}';

    protected $description = "Crée un compte organisateur du Téléthon (ou donne ce rôle à un compte existant)";

    private const ROLE = 'orga telethon';

    public function handle(): int
    {
        $email = $this->argument('email');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Adresse e-mail invalide.');
            return self::FAILURE;
        }

        $motDePasse = (string) $this->secret('Mot de passe (8 caractères minimum)');

        if (mb_strlen($motDePasse) < 8) {
            $this->error('Le mot de passe doit faire au moins 8 caractères.');
            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $motDePasse) {
            // Entité "telethon" (aucun seeder ne la crée)
            DB::table('entites')->insertOrIgnore([
                'uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (!DB::table('entites_perms')->where('entite_uid', 'telethon')->exists()) {
                DB::table('entites_perms')->insert(['entite_uid' => 'telethon', 'perm' => 0]);
            }

            // Rôle organisateur
            $role = DB::table('roles_list')->where('name', self::ROLE)->value('uid');
            if (!$role) {
                $role = (string) Str::uuid();
                DB::table('roles_list')->insert(['uid' => $role, 'name' => self::ROLE, 'pole_uid' => null, 'ordre' => 0, 'create_by' => null]);
                DB::table('perm_role_list')->insert(['role_uid' => $role, 'perm' => 0]);
            }

            $admin = User::firstOrNew(['email' => $email]);
            $admin->prenom = $this->argument('prenom');
            $admin->nom = $this->argument('nom');
            $admin->password = Hash::make($motDePasse);
            $admin->save();

            DB::table('roles')->insertOrIgnore(['entite_uid' => 'telethon', 'user_uid' => $admin->uid, 'role_uid' => $role]);
        });

        $this->info("Organisateur prêt : $email (connexion sur /login).");

        return self::SUCCESS;
    }
}
```

- [ ] **Step 4: Disable account registration**

Dans `routes/web.php`, remplacer :

```php
    Route::get('/register', 'registerPage');
    Route::post('/register', 'register')->name('register');
```

par :

```php
    // HypAIR désactivé pour le Téléthon : les participants s'inscrivent sans compte sur /inscription,
    // les admins sont créés avec `php artisan telethon:admin`
    // Route::get('/register', 'registerPage');
    // Route::post('/register', 'register')->name('register');
```

Dans `resources/views/login.blade.php`, supprimer le paragraphe :

```blade
            <p style="margin-top: 4rem;">
                Vous n'avez pas encore de compte ?
                <a href="{{ route('register') }}" class="couleur">
                    Créer un compte
                </a>
            </p>
```

(il appelle `route('register')`, qui n'existe plus : la page planterait).

Ne pas supprimer `LoginController::registerPage()`, `LoginController::register()` ni `resources/views/register.blade.php` : ils deviennent du code mort, à signaler dans le compte rendu final.

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan view:clear && php artisan test --filter='Telethon|Inscription'`
Expected: PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Console/Commands/TelethonAdmin.php routes/web.php resources/views/login.blade.php tests/Feature/TelethonAdminCommandTest.php
git commit -m "Téléthon : commande telethon:admin, inscription avec compte désactivée"
```

---

### Task 7: Accueil et page télé

**Files:**
- Modify: `app/Http/Controllers/TelethonController.php` (`index`, `tele`)
- Modify: `resources/views/telethon/home.blade.php`
- Modify: `resources/views/layouts/telethon.blade.php`
- Test: `tests/Feature/TelethonAccueilTest.php`

**Interfaces:**
- Consumes: `User::participants()`, routes `inscription` et `login`, `TelethonFixtures`.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonAccueilTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonAccueilTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin(['team_uid' => 'e1']);

        // L'admin a beaucoup de points : il ne doit pourtant apparaître dans aucun classement
        DB::table('points_telethon')->insert([
            'uid' => (string) Str::uuid(), 'user_uid' => $this->admin->uid, 'nb_points' => 9999, 'justificatif' => '',
        ]);
        User::factory()->create(['prenom' => 'Victor', 'nom' => 'Pages', 'team_uid' => 'e2']);
    }

    public function test_un_visiteur_est_invite_a_s_inscrire(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="' . route('inscription') . '"', false)
            ->assertSee('Je m\'inscris')
            ->assertSee('Espace organisateurs')
            ->assertDontSee('Se Connecter');
    }

    public function test_les_admins_ne_sont_pas_dans_les_classements(): void
    {
        $this->get('/')->assertSee('Victor Pages')->assertDontSee('Ada Admin');

        $this->actingAs($this->admin)->get('/telethon/tele')
            ->assertOk()
            ->assertDontSee('Ada Admin');
    }

    public function test_un_admin_connecte_voit_l_accueil_et_le_lien_admin(): void
    {
        $this->actingAs($this->admin)->get('/')
            ->assertOk()
            ->assertSee('/telethon/dashboard', false)
            ->assertSee('Se Déconnecter')
            ->assertSee('ENSEMBLE,', false); // le bloc du haut est affiché pour tous
    }

    public function test_la_mise_en_page_commune_propose_l_inscription(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Je m\'inscris')
            ->assertSee('Espace organisateurs');
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonAccueilTest`
Expected: FAIL — « Je m'inscris » absent, admin présent dans les classements.

- [ ] **Step 3: Controller**

Dans `TelethonController`, remplacer toute la méthode `index()` par :

```php
    public function index(Request $request){

        $user = Auth::user();

        // Classements : participants seulement (les organisateurs ne jouent pas)
        $players = User::participants()->withSum('pointsTelethon', 'nb_points')
            ->orderByDesc('points_telethon_sum_nb_points')->limit(5)
            ->get();
        $teams = Team::withSum('pointsTelethon', 'nb_points')
            ->orderByRaw('COALESCE(points_telethon_sum_nb_points, 0) DESC')
            ->get();

        // Les participants ne se connectent plus : plus de score personnel (bloc commenté dans la vue)
        $admin_telethon = $user && $user->organizerWithinEntities()->where("uid","telethon")->exists();

        return view('telethon.home', compact('teams', 'players', 'admin_telethon'));
    }
```

Dans `tele()`, remplacer :

```php
        $players = User::withSum('pointsTelethon', 'nb_points')
            ->orderByDesc('points_telethon_sum_nb_points')
            ->get();
```

par :

```php
        $players = User::participants()->withSum('pointsTelethon', 'nb_points')
            ->orderByDesc('points_telethon_sum_nb_points')
            ->get();
```

Note : `Team::withSum('pointsTelethon')` compte aussi les points d'un admin qui aurait une équipe ; c'est voulu hors périmètre (un admin n'a normalement ni équipe ni points).

- [ ] **Step 4: Home view**

Dans `resources/views/telethon/home.blade.php` (éditer le fichier tel quel) :

a) Remplacer :

```blade
                @if(Auth::check())
                <a href="/deconnexion" class="nav-button">Se Déconnecter</a>
                @else
                <a href="/login" class="nav-button">Se Connecter</a>
                @endif
            </header>

            @if (!Auth::check())

```

par :

```blade
                @if(Auth::check())
                <a href="/deconnexion" class="nav-button">Se Déconnecter</a>
                @else
                <a href="{{ route('inscription') }}" class="nav-button">Je m'inscris</a>
                @endif
            </header>

```

b) Remplacer :

```blade
                        <a href="/login" class="btn-primary">
                            Participer à l'aventure →
                        </a>
```

par :

```blade
                        <a href="{{ route('inscription') }}" class="btn-primary">
                            Je m'inscris →
                        </a>
```

c) Remplacer :

```blade
                    FAISONS LA DIFFÉRENCE ★
                </div>
            </div>
            @endif
```

par :

```blade
                    FAISONS LA DIFFÉRENCE ★
                </div>
            </div>
```

d) Remplacer :

```blade
                            @auth
                            @if (auth()->user()->team_uid === $team->uid)
                            <span class="my-team-badge">★ MON ÉQUIPE</span>
                            @endif
                            @endauth
```

par :

```blade
                            {{-- Désactivé : les participants ne se connectent pas (pas de « mon équipe »)
                            @auth
                            @if (auth()->user()->team_uid === $team->uid)
                            <span class="my-team-badge">★ MON ÉQUIPE</span>
                            @endif
                            @endauth
                            --}}
```

e) Remplacer le bloc qui commence par `            @auth` / `            <!-- SCORE PERSONNEL -->` et finit par `            </section>` / `            @endauth` par (même contenu, mis en commentaire, sans la balise `</section>` orpheline) :

```blade
            {{-- Désactivé : les participants ne se connectent pas (pas de score personnel)
            @auth
            <!-- SCORE PERSONNEL -->
            <div class="personal-score">

                <div class="personal-score-icon">⭐</div>

                <span class="personal-tag">TON SCORE PERSONNEL</span>

                <h3>Bravo, champion !</h3>

                <div class="personal-points">
                    {{ $personalPoints }} <span>PTS</span>
                </div>

                <div class="personal-divider"></div>

                <div class="personal-stats">
                    <div>
                        <strong>#{{ $personalRanking }}</strong>
                        <span>Classement individuel</span>
                    </div>

                    <div>
                        <strong>{{ $personalPoints }}</strong>
                        <span>Points gagnés</span>
                    </div>
                </div>

                <p>
                    Continue tes efforts pour faire grimper
                    le score de ton équipe !
                </p>

            </div>
            @endauth
            --}}
```

f) Remplacer :

```blade
                    <span>FAIT AVEC ❤️ POUR LE TÉLÉTHON</span>
```

par :

```blade
                    <span>FAIT AVEC ❤️ POUR LE TÉLÉTHON · <a href="{{ route('login') }}" title="Espace organisateurs" style="color: inherit;">ESPACE ORGANISATEURS</a></span>
```

(Le `title` porte le libellé en casse normale, vérifié par les tests : le texte affiché est en capitales.)

- [ ] **Step 5: Shared layout**

Dans `resources/views/layouts/telethon.blade.php`, remplacer :

```blade
                <a href="/login" class="nav-button">Se Connecter</a>
```

par :

```blade
                <a href="{{ route('inscription') }}" class="nav-button">Je m'inscris</a>
```

et remplacer :

```blade
                    <a href="{{ route('confidentialite') }}" target="_blank" rel="noopener noreferrer">CONFIDENTIALITÉ</a>
                </span>
```

par :

```blade
                    <a href="{{ route('confidentialite') }}" target="_blank" rel="noopener noreferrer">CONFIDENTIALITÉ</a>
                    ·
                    <a href="{{ route('login') }}" title="Espace organisateurs">ESPACE ORGANISATEURS</a>
                </span>
```

- [ ] **Step 6: Run tests to verify they pass**

Run: `php artisan view:clear && php artisan test --filter='Telethon|Inscription'`
Expected: PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/TelethonController.php resources/views/telethon/home.blade.php resources/views/layouts/telethon.blade.php tests/Feature/TelethonAccueilTest.php
git commit -m "Téléthon : accueil sans connexion participant, admins hors classements"
```

---

### Task 8: Vérification complète sur le serveur de développement

**Files:** aucun nouveau (corrections éventuelles dans les fichiers des tâches précédentes).

- [ ] **Step 1: Full test suite**

Run: `php artisan test`
Expected: tout passe sauf `Tests\Feature\ExampleTest` (échec antérieur connu : pas de `RefreshDatabase`).

- [ ] **Step 2: Migrate the dev database and rebuild assets**

Run: `php artisan migrate && npx vite build --config vite.config.local.js && php artisan view:clear`
Expected: migration `2026_11_29_120000_participants_sans_compte` DONE ; `✓ built`.

- [ ] **Step 3: Check the scripts' syntax**

Run (serveur lancé avec `php artisan serve`, session admin dans un fichier cookies) : récupérer `/telethon/dashboard`, extraire le contenu de `<script>` et lancer `node --check` dessus.
Expected: aucune erreur de syntaxe.

- [ ] **Step 4: Manual flows with curl**

- `GET /inscription` → 200 ; `POST /inscription` avec un numéro de test `0699999901` → 302 vers `/inscription/resultat`, page avec le nom d'une équipe ; `GET /inscription` avec le cookie → 302 vers le résultat.
- Doublon `06 99 99 99 01` → message « Ce numéro est déjà inscrit ».
- Admin : `POST /telethon/membres` → message « … ajouté(e) dans l'équipe … » ; erreur → cadre rouvert (`data-ouvrir="1"`).
- `GET /register`, `GET /telethon/questions` → 302 vers `/`.
- Nettoyer ensuite les participants de test créés (`num_tel` commençant par `069999`).

- [ ] **Step 5: Ask Baptiste to check in the browser**

Ouverture et fermeture du cadre « Ajouter un membre », réouverture automatique après une erreur, rendu de `/inscription` et de la page résultat sur téléphone.
