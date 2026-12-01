# Comptes admins individuels et historique — plan de mise en œuvre

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Chaque organisateur crée son propre compte avec un code d'invitation à usage unique, et chaque action d'admin est enregistrée et consultable (qui, quoi, quand).

**Architecture:** Trois petites classes de `app/Support` portent la logique : `AdminTelethon` (donner ou retirer le rôle, lister les admins), `CodesAdmin` (générer, normaliser, consommer un code) et `Historique` (écrire une ligne d'historique, formater un montant). Les contrôleurs existants appellent `Historique::noter()` après chaque action réussie ; deux nouveaux contrôleurs servent l'inscription admin et la page Historique. Trois commandes artisan gèrent les codes et les admins depuis le serveur.

**Tech Stack:** Laravel 13, PHP 8.5, SQLite, Blade, Vite (config locale `vite.config.local.js`), PHPUnit 12 via `php artisan test`.

**Spec:** `docs/superpowers/specs/2026-12-01-comptes-admins-historique-design.md`

## Global Constraints

- Interface, messages et commentaires en français ; messages de validation en minuscule, affichés avec `ucfirst` sur les pages formulaire.
- Codes : 8 caractères parmi `ABCDEFGHJKMNPQRSTUVWXYZ23456789`, affichés `XXXX-XXXX` ; seul le SHA-256 du code normalisé est stocké ; à usage unique ; pas d'expiration.
- Inscription admin : `POST /organisateurs/inscription` limité par `throttle:5,1` ; message unique « ce code n'est pas valable. » pour un code faux, utilisé ou annulé.
- Mot de passe oublié : uniquement le texte « Mot de passe oublié ? Contacte Baptiste. » sur la page de connexion ; aucun e-mail envoyé, aucun formulaire.
- Historique : description lisible écrite au moment de l'action ; aucune ligne pour une modification sans changement ; les commandes artisan n'écrivent pas dans l'historique.
- Heures affichées en `Europe/Paris` (la base est en UTC : `config/app.php` → `'timezone' => 'UTC'`).
- Tous les admins ont les mêmes droits ; le contrôle d'accès reste celui du dashboard (403 sans connexion, 404 si pas admin Téléthon).
- Ne jamais supprimer de code mort : le mettre en commentaire (`HypAIR désactivé pour le Téléthon` pour les routes).
- Tests : `php artisan test` (SQLite en mémoire, `RefreshDatabase`, trait `Tests\Feature\Concerns\TelethonFixtures`). `tests/Feature/ExampleTest.php` échoue déjà avant ce plan : ne pas le corriger.
- Compilation des assets : `npx vite build --config vite.config.local.js` (ne pas toucher à `vite.config.js`), à refaire avant `php artisan test` quand un fichier SCSS change.
- Commits locaux uniquement, et seulement si Baptiste a accepté les commits au lancement de l'exécution ; **jamais de `git push`** ; ne jamais ajouter `vite.config.local.js`. Messages de commit au format `Téléthon : …`.
- Pas de déploiement : la génération des 50 codes se fait sur le serveur, par Baptiste, après déploiement.

## Review Focus

1. Code tapé en minuscules, avec espaces ou sans tiret (`k7p2 xm9q`) : doit être accepté (test en Task 3).
2. E-mail déjà pris écrit avec d'autres majuscules (`Lea@X.fr` contre `lea@x.fr`) : refusé, et le code n'est pas consommé (test en Task 3).
3. Admin retiré dont la session est encore ouverte sur son téléphone : plus d'accès au dashboard ni aux actions (test en Task 2).
4. Heure de l'historique : une action faite à 20 h 30 à Lille s'affiche 20:30, pas 19:30 (test en Task 5).
5. Filtre de l'historique avec un identifiant d'admin inconnu ou bricolé dans l'URL : page vide, pas d'erreur (test en Task 5).

---

## Structure des fichiers

| Fichier | Rôle |
|---|---|
| `database/migrations/2026_12_01_130000_comptes_admins_historique.php` (créé) | Tables `codes_admin`, `historique_admin` ; colonne `points_telethon.admin_uid` |
| `app/Models/CodeAdmin.php` (créé) | Modèle des codes d'invitation, scope `utilisables()` |
| `app/Models/HistoriqueAdmin.php` (créé) | Modèle de l'historique, libellés des actions |
| `app/Models/points_telethon.php` (modifié) | `admin_uid` assignable, relation `admin()` |
| `app/Support/AdminTelethon.php` (créé) | Donner/retirer le rôle organisateur, liste des admins |
| `app/Support/CodesAdmin.php` (créé) | Générer, normaliser, vérifier, consommer, annuler des codes |
| `app/Support/Historique.php` (créé) | `noter()` et `euros()` |
| `app/Console/Commands/TelethonAdmin.php` (modifié) | Utilise `AdminTelethon::donnerRole()` |
| `app/Console/Commands/TelethonCodes.php` (créé) | `telethon:codes {nombre?} {--annuler}` |
| `app/Console/Commands/TelethonAdmins.php` (créé) | `telethon:admins` |
| `app/Console/Commands/TelethonRetirerAdmin.php` (créé) | `telethon:retirer-admin {email}` |
| `app/Http/Controllers/AdminInscriptionController.php` (créé) | Inscription d'un admin avec un code |
| `app/Http/Controllers/HistoriqueController.php` (créé) | Page Historique |
| `app/Http/Controllers/TelethonController.php` (modifié) | Appels à `Historique::noter()`, `admin_uid` des points, points sur la page Modifier |
| `routes/web.php` (modifié) | Routes `/organisateurs/inscription` et `/telethon/historique` |
| `resources/views/telethon/organisateur_inscription.blade.php` (créé) | Formulaire d'inscription admin |
| `resources/views/telethon/historique.blade.php` (créé) | Page Historique |
| `resources/views/login.blade.php` (modifié) | « Contacte Baptiste » et lien vers l'inscription admin |
| `resources/views/telethon/dashboard.blade.php` (modifié) | Bouton « Historique » |
| `resources/views/telethon/edit_user.blade.php` (modifié) | Section « Points » |
| `resources/css/telethon_admin.scss` (modifié) | Marge de la section « Points » de la page Modifier |

---

### Task 1: Base de données, rôle admin et historique

**Files:**
- Create: `database/migrations/2026_12_01_130000_comptes_admins_historique.php`
- Create: `app/Models/CodeAdmin.php`, `app/Models/HistoriqueAdmin.php`
- Create: `app/Support/AdminTelethon.php`, `app/Support/Historique.php`
- Modify: `app/Models/points_telethon.php`, `app/Console/Commands/TelethonAdmin.php`
- Test: `tests/Feature/ComptesAdminsBaseTest.php` (et `tests/Feature/TelethonAdminCommandTest.php` existant, inchangé)

**Interfaces:**
- Produces:
  - tables `codes_admin(uid, code_hash unique, user_uid?, utilise_le?, annule_le?, timestamps)`, `historique_admin(uid, admin_uid?, admin_nom, action, description, created_at)`, colonne `points_telethon.admin_uid?`
  - `App\Models\CodeAdmin` + scope `utilisables()` ; `App\Models\HistoriqueAdmin` + `const LIBELLES` + `libelle(): string`
  - `points_telethon::admin(): BelongsTo` ; `admin_uid` assignable
  - `App\Support\AdminTelethon::donnerRole(User $user): void`, `::retirer(User $user): void`, `::estAdmin(User $user): bool`, `::tous(): Builder`
  - `App\Support\Historique::noter(string $action, string $description): void`, `::euros(int|float|string|null $montant): string`

- [ ] **Step 1: Write the failing tests**

`tests/Feature/ComptesAdminsBaseTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\AdminTelethon;
use App\Support\Historique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class ComptesAdminsBaseTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    public function test_les_tables_et_colonnes_existent(): void
    {
        $this->assertTrue(Schema::hasColumns('codes_admin', ['uid', 'code_hash', 'user_uid', 'utilise_le', 'annule_le']));
        $this->assertTrue(Schema::hasColumns('historique_admin', ['uid', 'admin_uid', 'admin_nom', 'action', 'description', 'created_at']));
        $this->assertTrue(Schema::hasColumn('points_telethon', 'admin_uid'));
    }

    public function test_noter_enregistre_l_admin_connecte(): void
    {
        $admin = $this->creerAdmin();
        $this->actingAs($admin);

        Historique::noter('objectif.ajout', 'Objectif « Karaoké » (1 000 €)');

        $ligne = HistoriqueAdmin::firstOrFail();
        $this->assertSame([$admin->uid, 'Ada Admin', 'objectif.ajout', 'Objectif « Karaoké » (1 000 €)'],
            [$ligne->admin_uid, $ligne->admin_nom, $ligne->action, $ligne->description]);
        $this->assertNotNull($ligne->created_at);
        $this->assertSame('Objectif ajouté', $ligne->libelle());
    }

    public function test_euros(): void
    {
        $this->assertSame('1 500 €', Historique::euros(1500));
        $this->assertSame('1,50 €', Historique::euros('1.5'));
        $this->assertSame('0 €', Historique::euros(null));
    }

    public function test_donner_puis_retirer_le_role(): void
    {
        $user = User::factory()->create();
        $this->assertFalse(AdminTelethon::estAdmin($user));

        AdminTelethon::donnerRole($user);
        AdminTelethon::donnerRole($user); // sans doublon
        $this->assertTrue(AdminTelethon::estAdmin($user));
        $this->assertSame(1, AdminTelethon::tous()->count());

        AdminTelethon::retirer($user);
        $user->refresh();
        $this->assertFalse(AdminTelethon::estAdmin($user));
        $this->assertFalse(Hash::check('password', $user->password)); // mot de passe de la factory
        $this->assertSame(0, AdminTelethon::tous()->count());
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=ComptesAdminsBaseTest`
Expected: FAIL (tables absentes, classes `HistoriqueAdmin`, `AdminTelethon`, `Historique` introuvables)

- [ ] **Step 3: Write the migration**

`database/migrations/2026_12_01_130000_comptes_admins_historique.php` :

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Comptes admins individuels : codes d'invitation à usage unique (seul le haché est stocké),
// historique des actions des admins, et auteur de chaque ajout de points (NULL pour les anciens).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codes_admin', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->string('code_hash', 64)->unique();
            $table->foreignUuid('user_uid')->nullable()->constrained('users', 'uid')->nullOnDelete();
            $table->timestamp('utilise_le')->nullable();
            $table->timestamp('annule_le')->nullable();
            $table->timestamps();
        });

        Schema::create('historique_admin', function (Blueprint $table) {
            $table->uuid('uid')->primary();
            $table->foreignUuid('admin_uid')->nullable()->constrained('users', 'uid')->nullOnDelete();
            $table->string('admin_nom');
            $table->string('action', 50);
            $table->text('description');
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::table('points_telethon', function (Blueprint $table) {
            $table->foreignUuid('admin_uid')->nullable()->constrained('users', 'uid')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('points_telethon', function (Blueprint $table) {
            $table->dropForeign(['admin_uid']);
            $table->dropColumn('admin_uid');
        });
        Schema::dropIfExists('historique_admin');
        Schema::dropIfExists('codes_admin');
    }
};
```

- [ ] **Step 4: Write the models**

`app/Models/CodeAdmin.php` :

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

// Code d'invitation d'un organisateur : seul le SHA-256 du code normalisé est stocké (voir App\Support\CodesAdmin)
class CodeAdmin extends Model
{
    use HasUuids;

    protected $table = 'codes_admin';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['code_hash'];

    protected $casts = [
        'utilise_le' => 'datetime',
        'annule_le' => 'datetime',
    ];

    /** Codes ni utilisés ni annulés. */
    public function scopeUtilisables(Builder $query): Builder
    {
        return $query->whereNull('utilise_le')->whereNull('annule_le');
    }
}
```

`app/Models/HistoriqueAdmin.php` :

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

// Une action d'admin : qui (admin_uid + nom au moment de l'action), quoi (action + description lisible), quand.
// La description est écrite en clair pour rester lisible si le participant, l'article ou l'admin disparaît.
class HistoriqueAdmin extends Model
{
    use HasUuids;

    const UPDATED_AT = null;

    public const LIBELLES = [
        'points.ajout' => 'Points',
        'participant.ajout' => 'Participant ajouté',
        'participant.modification' => 'Participant modifié',
        'participant.suppression' => 'Participant supprimé',
        'dons.modification' => 'Dons',
        'objectif.ajout' => 'Objectif ajouté',
        'objectif.modification' => 'Objectif modifié',
        'objectif.suppression' => 'Objectif supprimé',
        'article.ajout' => 'Article ajouté',
        'article.modification' => 'Article modifié',
        'article.suppression' => 'Article supprimé',
        'admin.inscription' => 'Compte admin créé',
    ];

    protected $table = 'historique_admin';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['admin_uid', 'admin_nom', 'action', 'description'];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_uid', 'uid');
    }

    public function libelle(): string
    {
        return self::LIBELLES[$this->action] ?? $this->action;
    }
}
```

Dans `app/Models/points_telethon.php`, ajouter `'admin_uid',` à la fin de `$fillable` et, après la relation `user()` :

```php
    // Admin qui a ajouté ces points (NULL pour les points ajoutés avant le suivi des admins)
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_uid', 'uid');
    }
```

- [ ] **Step 5: Write the support classes**

`app/Support/AdminTelethon.php` (le corps de `donnerRole` reprend exactement la logique de la commande `telethon:admin`) :

```php
<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Un admin (organisateur) du Téléthon = un utilisateur ayant un rôle sur l'entité "telethon"
final class AdminTelethon
{
    private const ROLE = 'orga telethon';

    /** Donne le rôle organisateur (crée l'entité et le rôle s'ils manquent ; sans doublon). */
    public static function donnerRole(User $user): void
    {
        // Entité "telethon" (aucun seeder ne la crée). Seule la table "roles" sert à reconnaître un admin.
        DB::table('entites')->insertOrIgnore([
            'uid' => 'telethon', 'name' => 'Téléthon', 'type' => 'bureau', 'visible' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $role = DB::table('roles_list')->where('name', self::ROLE)->value('uid');
        if (!$role) {
            $role = (string) Str::uuid();
            DB::table('roles_list')->insert(['uid' => $role, 'name' => self::ROLE, 'ordre' => 0]);
        }

        DB::table('roles')->insertOrIgnore(['entite_uid' => 'telethon', 'user_uid' => $user->uid, 'role_uid' => $role]);
    }

    /**
     * Retire l'accès : plus de rôle, mot de passe et jeton « se souvenir de moi » remplacés.
     * Le compte est gardé pour que l'historique reste rattaché à lui.
     */
    public static function retirer(User $user): void
    {
        DB::table('roles')->where('entite_uid', 'telethon')->where('user_uid', $user->uid)->delete();
        $user->password = Hash::make(Str::random(40));
        $user->setRememberToken(Str::random(60));
        $user->save();
    }

    public static function estAdmin(User $user): bool
    {
        return $user->organizerWithinEntities()->where('entites.uid', 'telethon')->exists();
    }

    public static function tous(): Builder
    {
        return User::query()->whereHas('organizerWithinEntities', function ($entites) {
            $entites->where('entites.uid', 'telethon');
        });
    }
}
```

`app/Support/Historique.php` :

```php
<?php

namespace App\Support;

use App\Models\HistoriqueAdmin;
use Illuminate\Support\Facades\Auth;

// Journal des actions des admins (page /telethon/historique)
final class Historique
{
    /** Enregistre une action de l'admin connecté. $action : une clé de HistoriqueAdmin::LIBELLES. */
    public static function noter(string $action, string $description): void
    {
        $admin = Auth::user();

        HistoriqueAdmin::create([
            'admin_uid' => $admin?->uid,
            'admin_nom' => $admin ? trim($admin->prenom . ' ' . $admin->nom) : 'inconnu',
            'action' => $action,
            'description' => $description,
        ]);
    }

    /** 1500 → « 1 500 € » ; 1.5 → « 1,50 € » ; null → « 0 € ». */
    public static function euros(int|float|string|null $montant): string
    {
        $montant = (float) $montant;
        $decimales = floor($montant) == $montant ? 0 : 2;

        return number_format($montant, $decimales, ',', ' ') . ' €';
    }
}
```

- [ ] **Step 6: Use `AdminTelethon` in the existing command**

Dans `app/Console/Commands/TelethonAdmin.php`, remplacer tout le bloc `DB::transaction(...)` par :

```php
        DB::transaction(function () use ($email, $motDePasse) {
            $admin = User::firstOrNew(['email' => $email]);
            $admin->prenom = $this->argument('prenom');
            $admin->nom = $this->argument('nom');
            $admin->password = Hash::make($motDePasse);
            $admin->save();

            AdminTelethon::donnerRole($admin);
        });
```

puis supprimer la constante `ROLE` et l'import `Illuminate\Support\Str` devenus inutiles, et ajouter `use App\Support\AdminTelethon;`.
Mettre à jour la description : `"Crée un compte organisateur du Téléthon, donne ce rôle à un compte existant ou remet son mot de passe"`.

- [ ] **Step 7: Run the tests**

Run: `php artisan test --filter='ComptesAdminsBaseTest|TelethonAdminCommandTest'`
Expected: PASS (4 + 4 tests)

- [ ] **Step 8: Commit**

```bash
git add database/migrations/2026_12_01_130000_comptes_admins_historique.php app/Models/CodeAdmin.php app/Models/HistoriqueAdmin.php app/Models/points_telethon.php app/Support/AdminTelethon.php app/Support/Historique.php app/Console/Commands/TelethonAdmin.php tests/Feature/ComptesAdminsBaseTest.php
git commit -m "Téléthon : tables des codes admin et de l'historique, rôle admin factorisé"
```

---

### Task 2: Codes d'invitation et commandes de gestion

**Files:**
- Create: `app/Support/CodesAdmin.php`
- Create: `app/Console/Commands/TelethonCodes.php`, `app/Console/Commands/TelethonAdmins.php`, `app/Console/Commands/TelethonRetirerAdmin.php`
- Test: `tests/Feature/TelethonCodesAdminTest.php`

**Interfaces:**
- Consumes: `CodeAdmin`, `CodeAdmin::utilisables()`, `HistoriqueAdmin`, `AdminTelethon::tous()`, `AdminTelethon::retirer()` (Task 1)
- Produces:
  - `App\Support\CodesAdmin::generer(int $nombre): array` (codes en clair `XXXX-XXXX`), `::normaliser(string $saisie): string`, `::hacher(string $saisie): string`, `::estUtilisable(string $saisie): bool`, `::consommer(string $saisie, User $user): bool`, `::annulerRestants(): int`
  - commandes `telethon:codes {nombre?} {--annuler}`, `telethon:admins`, `telethon:retirer-admin {email}`

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonCodesAdminTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\CodeAdmin;
use App\Models\Goal;
use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\CodesAdmin;
use App\Support\Historique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonCodesAdminTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private const FORMAT = '/^[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{4}-[ABCDEFGHJKMNPQRSTUVWXYZ23456789]{4}$/';

    public function test_generer_cree_des_codes_dont_seul_le_hache_est_stocke(): void
    {
        $codes = CodesAdmin::generer(3);

        $this->assertCount(3, array_unique($codes));
        foreach ($codes as $code) {
            $this->assertMatchesRegularExpression(self::FORMAT, $code);
            $this->assertDatabaseMissing('codes_admin', ['code_hash' => $code]);
            $this->assertTrue(CodesAdmin::estUtilisable($code));
        }
        $this->assertSame(3, CodeAdmin::utilisables()->count());
    }

    public function test_la_saisie_ignore_casse_espaces_et_tiret(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->assertTrue(CodesAdmin::estUtilisable(strtolower(str_replace('-', ' ', $code))));
        $this->assertTrue(CodesAdmin::estUtilisable(str_replace('-', '', $code)));
        $this->assertFalse(CodesAdmin::estUtilisable('AAAA-AAAA'));
        $this->assertFalse(CodesAdmin::estUtilisable(''));
    }

    public function test_un_code_ne_sert_qu_une_fois(): void
    {
        [$code] = CodesAdmin::generer(1);
        $user = User::factory()->create();

        $this->assertTrue(CodesAdmin::consommer($code, $user));
        $this->assertFalse(CodesAdmin::consommer($code, $user));
        $this->assertFalse(CodesAdmin::estUtilisable($code));
        $this->assertDatabaseHas('codes_admin', ['user_uid' => $user->uid]);
    }

    public function test_la_commande_genere_et_peut_etre_relancee(): void
    {
        $this->artisan('telethon:codes', ['nombre' => 3])->assertSuccessful();
        $this->artisan('telethon:codes', ['nombre' => 3])->assertSuccessful();

        $this->assertSame(6, CodeAdmin::utilisables()->count());
    }

    public function test_la_commande_refuse_un_nombre_invalide(): void
    {
        $this->artisan('telethon:codes')->assertFailed();
        $this->artisan('telethon:codes', ['nombre' => 0])->assertFailed();
        $this->artisan('telethon:codes', ['nombre' => 'abc'])->assertFailed();

        $this->assertSame(0, CodeAdmin::count());
    }

    public function test_annuler_ne_touche_que_les_codes_restants(): void
    {
        [$utilise, $restant] = CodesAdmin::generer(2);
        CodesAdmin::consommer($utilise, User::factory()->create());

        $this->artisan('telethon:codes', ['--annuler' => true])
            ->expectsOutputToContain('1 code(s) annulé(s).')
            ->assertSuccessful();

        $this->assertFalse(CodesAdmin::estUtilisable($restant));
        $this->assertSame(1, CodeAdmin::whereNotNull('utilise_le')->whereNull('annule_le')->count());
    }

    public function test_la_liste_des_admins(): void
    {
        $admin = $this->creerAdmin(['email' => 'ada@exemple.fr']);
        $this->actingAs($admin);
        Historique::noter('objectif.ajout', 'Objectif « Karaoké » (1 000 €)');
        CodesAdmin::generer(2);

        $this->artisan('telethon:admins')
            ->expectsOutputToContain('ada@exemple.fr')
            ->expectsOutputToContain('Codes encore utilisables : 2')
            ->assertSuccessful();
    }

    public function test_retirer_un_admin_coupe_l_acces_meme_avec_une_session_ouverte(): void
    {
        $admin = $this->creerAdmin(['email' => 'ada@exemple.fr']);
        $this->actingAs($admin);
        Historique::noter('objectif.ajout', 'Objectif « Karaoké » (1 000 €)');

        $this->artisan('telethon:retirer-admin', ['email' => 'ADA@exemple.fr'])->assertSuccessful();

        // Même session : le contrôle de rôle refuse tout
        $this->actingAs($admin->fresh())->get('/telethon/dashboard')->assertNotFound();
        $this->actingAs($admin->fresh())->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->assertSame(0, Goal::count());
        // L'historique reste rattaché au compte
        $this->assertSame($admin->uid, HistoriqueAdmin::firstOrFail()->admin_uid);
    }

    public function test_retirer_un_e_mail_inconnu_echoue(): void
    {
        User::factory()->create(['email' => 'participant@exemple.fr']); // pas admin

        $this->artisan('telethon:retirer-admin', ['email' => 'inconnu@exemple.fr'])->assertFailed();
        $this->artisan('telethon:retirer-admin', ['email' => 'participant@exemple.fr'])->assertFailed();
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonCodesAdminTest`
Expected: FAIL (classe `CodesAdmin` et commandes introuvables)

- [ ] **Step 3: Write `CodesAdmin`**

`app/Support/CodesAdmin.php` :

```php
<?php

namespace App\Support;

use App\Models\CodeAdmin;
use App\Models\User;

// Codes d'invitation des organisateurs : 8 caractères sans caractères ambigus (0 O 1 I L), affichés XXXX-XXXX.
// Seul le SHA-256 du code normalisé est stocké : le code en clair n'est visible qu'à sa génération.
final class CodesAdmin
{
    private const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** @return list<string> les codes en clair, à noter tout de suite */
    public static function generer(int $nombre): array
    {
        $codes = [];

        while (count($codes) < $nombre) {
            $brut = '';
            for ($i = 0; $i < 8; $i++) {
                $brut .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            $hash = self::hacher($brut);
            if (isset($codes[$hash]) || CodeAdmin::where('code_hash', $hash)->exists()) {
                continue; // collision (très improbable) : on retire
            }

            CodeAdmin::create(['code_hash' => $hash]);
            $codes[$hash] = substr($brut, 0, 4) . '-' . substr($brut, 4);
        }

        return array_values($codes);
    }

    /** « k7p2 xm9q » ou « K7P2-XM9Q » → « K7P2XM9Q » */
    public static function normaliser(string $saisie): string
    {
        return strtoupper(preg_replace('/[\s\-]+/u', '', $saisie));
    }

    public static function hacher(string $saisie): string
    {
        return hash('sha256', self::normaliser($saisie));
    }

    public static function estUtilisable(string $saisie): bool
    {
        return CodeAdmin::utilisables()->where('code_hash', self::hacher($saisie))->exists();
    }

    /**
     * Marque le code comme utilisé par $user. Renvoie false s'il n'est pas (ou plus) utilisable.
     * Une seule requête conditionnelle : deux inscriptions simultanées avec le même code ne passent pas toutes les deux.
     */
    public static function consommer(string $saisie, User $user): bool
    {
        return CodeAdmin::utilisables()
            ->where('code_hash', self::hacher($saisie))
            ->update(['utilise_le' => now(), 'user_uid' => $user->uid, 'updated_at' => now()]) === 1;
    }

    /** Annule tous les codes non utilisés ; renvoie leur nombre. */
    public static function annulerRestants(): int
    {
        return CodeAdmin::utilisables()->update(['annule_le' => now(), 'updated_at' => now()]);
    }
}
```

- [ ] **Step 4: Write the three commands**

`app/Console/Commands/TelethonCodes.php` :

```php
<?php

namespace App\Console\Commands;

use App\Support\CodesAdmin;
use Illuminate\Console\Command;

// Génère des codes d'invitation pour les organisateurs (à usage unique), ou annule ceux qui restent
class TelethonCodes extends Command
{
    protected $signature = 'telethon:codes {nombre? : nombre de codes à générer (1 à 200)} {--annuler : annule tous les codes non utilisés}';

    protected $description = "Génère des codes d'invitation pour créer des comptes organisateurs du Téléthon";

    public function handle(): int
    {
        if ($this->option('annuler')) {
            $this->info(CodesAdmin::annulerRestants() . ' code(s) annulé(s).');

            return self::SUCCESS;
        }

        $nombre = filter_var($this->argument('nombre'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 200]]);
        if ($nombre === false) {
            $this->error('Indiquez un nombre de codes entre 1 et 200 (ex. : php artisan telethon:codes 50).');

            return self::FAILURE;
        }

        foreach (CodesAdmin::generer($nombre) as $code) {
            $this->line($code);
        }

        $this->newLine();
        $this->warn('Notez ces codes maintenant : ils ne seront plus jamais affichés.');
        $this->info('Inscription des organisateurs : ' . url('/organisateurs/inscription'));

        return self::SUCCESS;
    }
}
```

`app/Console/Commands/TelethonAdmins.php` :

```php
<?php

namespace App\Console\Commands;

use App\Models\CodeAdmin;
use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\AdminTelethon;
use Illuminate\Console\Command;

// Liste les organisateurs (avec leur nombre d'actions) et le nombre de codes d'invitation encore utilisables
class TelethonAdmins extends Command
{
    protected $signature = 'telethon:admins';

    protected $description = 'Liste les organisateurs du Téléthon et les codes encore utilisables';

    public function handle(): int
    {
        $lignes = AdminTelethon::tous()->orderBy('prenom')->orderBy('nom')->get()
            ->map(fn (User $admin) => [
                trim($admin->prenom . ' ' . $admin->nom),
                $admin->email,
                $admin->created_at?->timezone('Europe/Paris')->format('d/m/Y H:i') ?? '',
                HistoriqueAdmin::where('admin_uid', $admin->uid)->count(),
            ]);

        $this->table(['Nom', 'E-mail', 'Créé le', 'Actions'], $lignes);
        $this->info('Codes encore utilisables : ' . CodeAdmin::utilisables()->count());

        return self::SUCCESS;
    }
}
```

`app/Console/Commands/TelethonRetirerAdmin.php` :

```php
<?php

namespace App\Console\Commands;

use App\Support\AdminTelethon;
use Illuminate\Console\Command;

// Retire l'accès d'un organisateur ; son compte et ses actions restent dans l'historique
class TelethonRetirerAdmin extends Command
{
    protected $signature = 'telethon:retirer-admin {email}';

    protected $description = "Retire l'accès d'un organisateur du Téléthon (l'historique est conservé)";

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $admin = AdminTelethon::tous()->whereRaw('lower(email) = ?', [$email])->first();

        if (!$admin) {
            $this->error('Aucun organisateur avec cet e-mail.');

            return self::FAILURE;
        }

        AdminTelethon::retirer($admin);

        $this->info("{$admin->prenom} {$admin->nom} n'est plus organisateur. Ses actions restent dans l'historique.");
        $this->line("Pour lui rendre l'accès : php artisan telethon:admin \"{$admin->prenom}\" \"{$admin->nom}\" {$admin->email}");

        return self::SUCCESS;
    }
}
```

- [ ] **Step 5: Run the tests**

Run: `php artisan test --filter=TelethonCodesAdminTest`
Expected: PASS (9 tests)

- [ ] **Step 6: Commit**

```bash
git add app/Support/CodesAdmin.php app/Console/Commands/TelethonCodes.php app/Console/Commands/TelethonAdmins.php app/Console/Commands/TelethonRetirerAdmin.php tests/Feature/TelethonCodesAdminTest.php
git commit -m "Téléthon : codes d'invitation admin et commandes de gestion des admins"
```

---

### Task 3: Inscription des admins et page de connexion

**Files:**
- Create: `app/Http/Controllers/AdminInscriptionController.php`
- Create: `resources/views/telethon/organisateur_inscription.blade.php`
- Modify: `routes/web.php` (après les routes `/inscription`), `resources/views/login.blade.php` (paragraphe « Mot de passe oublié ? »)
- Test: `tests/Feature/TelethonInscriptionAdminTest.php`

**Interfaces:**
- Consumes: `CodesAdmin::estUtilisable()`, `CodesAdmin::consommer()`, `CodesAdmin::generer()`, `AdminTelethon::donnerRole()`, `AdminTelethon::estAdmin()`, `Historique::noter()`
- Produces: routes `GET /organisateurs/inscription` (nom `organisateurs.inscription`) et `POST /organisateurs/inscription` ; action d'historique `admin.inscription`

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonInscriptionAdminTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use App\Support\AdminTelethon;
use App\Support\CodesAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonInscriptionAdminTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private function donnees(string $code, array $autres = []): array
    {
        return $autres + [
            'code' => $code,
            'prenom' => 'Léa',
            'nom' => 'Martin',
            'email' => 'Lea.Martin@Exemple.fr',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
        ];
    }

    public function test_la_page_s_affiche(): void
    {
        $this->get('/organisateurs/inscription')->assertOk()->assertSee('Code d\'organisateur');
    }

    public function test_un_code_valide_cree_un_admin_connecte(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees($code))
            ->assertRedirect(route('telethon.dashboard'));

        $admin = User::where('email', 'lea.martin@exemple.fr')->firstOrFail(); // e-mail mis en minuscules
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue(AdminTelethon::estAdmin($admin));
        $this->assertTrue(Hash::check('motdepasse', $admin->password));
        $this->assertFalse(CodesAdmin::estUtilisable($code));
        $this->get('/telethon/dashboard')->assertOk();

        $ligne = HistoriqueAdmin::firstOrFail();
        $this->assertSame(['admin.inscription', 'Compte créé : Léa Martin (lea.martin@exemple.fr)'], [$ligne->action, $ligne->description]);
    }

    public function test_le_code_peut_etre_tape_en_minuscules_avec_des_espaces(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees(strtolower(str_replace('-', ' ', $code))))
            ->assertRedirect(route('telethon.dashboard'));
    }

    public function test_code_faux_utilise_ou_annule_refuse_avec_le_meme_message(): void
    {
        [$utilise, $annule] = CodesAdmin::generer(2);
        CodesAdmin::consommer($utilise, User::factory()->create());
        CodesAdmin::annulerRestants();

        foreach (['AAAA-AAAA', $utilise, $annule] as $code) {
            $this->from('/organisateurs/inscription')
                ->post('/organisateurs/inscription', $this->donnees($code))
                ->assertRedirect('/organisateurs/inscription')
                ->assertSessionHasErrors(['code' => "ce code n'est pas valable."]);
        }

        $this->assertNull(User::where('email', 'lea.martin@exemple.fr')->first());
        $this->assertGuest();
    }

    public function test_e_mail_deja_pris_refuse_sans_consommer_le_code(): void
    {
        User::factory()->create(['email' => 'lea.martin@exemple.fr']);
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees($code)) // même e-mail, autres majuscules
            ->assertSessionHasErrors(['email' => 'un compte existe déjà avec cet e-mail.']);

        $this->assertTrue(CodesAdmin::estUtilisable($code));
    }

    public function test_mots_de_passe_differents_ou_trop_courts(): void
    {
        [$code] = CodesAdmin::generer(1);

        $this->post('/organisateurs/inscription', $this->donnees($code, ['password_confirmation' => 'autrechose']))
            ->assertSessionHasErrors(['password' => 'les deux mots de passe ne sont pas identiques.']);
        $this->post('/organisateurs/inscription', $this->donnees($code, ['password' => 'court', 'password_confirmation' => 'court']))
            ->assertSessionHasErrors(['password' => 'le mot de passe doit faire au moins 8 caractères.']);

        $this->assertTrue(CodesAdmin::estUtilisable($code));
    }

    public function test_les_essais_sont_limites_a_5_par_minute(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/organisateurs/inscription', $this->donnees('AAAA-AAAA'))->assertRedirect();
        }

        $this->post('/organisateurs/inscription', $this->donnees('AAAA-AAAA'))->assertStatus(429);
    }

    public function test_la_page_de_connexion(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Mot de passe oublié ? Contacte Baptiste.')
            ->assertSee(route('organisateurs.inscription'));
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonInscriptionAdminTest`
Expected: FAIL (`/organisateurs/inscription` redirigée par le repli vers `/`, route `organisateurs.inscription` inconnue)

- [ ] **Step 3: Write the controller**

`app/Http/Controllers/AdminInscriptionController.php` :

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AdminTelethon;
use App\Support\CodesAdmin;
use App\Support\Historique;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

// Création d'un compte organisateur avec un code d'invitation (codes générés par `php artisan telethon:codes`)
class AdminInscriptionController extends Controller
{
    private const CODE_INVALIDE = "ce code n'est pas valable.";

    public function formulaire()
    {
        return view('telethon.organisateur_inscription');
    }

    public function enregistrer(Request $request)
    {
        $valide = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'prenom' => ['required', 'string', 'max:255'],
            'nom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'code.required' => 'le code est obligatoire.',
            'prenom.required' => 'le prénom est obligatoire.',
            'nom.required' => 'le nom est obligatoire.',
            'email.required' => "l'e-mail est obligatoire.",
            'email.email' => "l'e-mail n'est pas valide.",
            'password.required' => 'le mot de passe est obligatoire.',
            'password.min' => 'le mot de passe doit faire au moins 8 caractères.',
            'password.confirmed' => 'les deux mots de passe ne sont pas identiques.',
            'max' => 'un champ est trop long.',
        ]);

        $email = mb_strtolower(trim($valide['email']));

        if (!CodesAdmin::estUtilisable($valide['code'])) {
            throw ValidationException::withMessages(['code' => self::CODE_INVALIDE]);
        }
        if (User::whereRaw('lower(email) = ?', [$email])->exists()) {
            throw ValidationException::withMessages(['email' => 'un compte existe déjà avec cet e-mail.']);
        }

        $admin = DB::transaction(function () use ($valide, $email) {
            $admin = User::create([
                'prenom' => trim($valide['prenom']),
                'nom' => trim($valide['nom']),
                'email' => $email,
                'password' => Hash::make($valide['password']),
            ]);

            // Revérifié ici : le même code a pu servir entre-temps (annule la création du compte)
            if (!CodesAdmin::consommer($valide['code'], $admin)) {
                throw ValidationException::withMessages(['code' => self::CODE_INVALIDE]);
            }

            AdminTelethon::donnerRole($admin);

            return $admin;
        });

        Auth::login($admin, true);
        $request->session()->regenerate();

        Historique::noter('admin.inscription', "Compte créé : {$admin->prenom} {$admin->nom} ({$admin->email})");

        return redirect()->route('telethon.dashboard')
            ->with('success', 'Bienvenue ' . $admin->prenom . ' ! Ton compte organisateur est prêt.');
    }
}
```

- [ ] **Step 4: Write the view**

`resources/views/telethon/organisateur_inscription.blade.php` :

```blade
@extends('layouts.telethon')

@section('titre', 'Compte organisateur')

@section('content')

<main id="main-content">
    <section>
        <h1>Créer mon compte organisateur</h1>

        <p class="explication">
            Saisis le code personnel que Baptiste t'a donné. Il ne sert qu'une fois.
        </p>

        {{-- Le bouton se désactive à l'envoi pour éviter un double envoi --}}
        <form method="POST" action="{{ route('organisateurs.inscription') }}"
            onsubmit="this.querySelector('button[type=submit]').disabled = true;">
            @csrf

            @if ($errors->any())
            <div class="erreurs">
                @foreach ($errors->all() as $error)
                <div>{{ ucfirst($error) }}</div>
                @endforeach
            </div>
            @endif

            <div class="groupe card">
                <label class="input_groupe">
                    <p class="titre">* Code d'organisateur :</p>
                    <input type="text" name="code" class="input" required maxlength="20"
                        autocomplete="off" autocapitalize="characters" placeholder="K7P2-XM9Q"
                        value="{{ old('code') }}" />
                </label>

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
                    <p class="titre">* Adresse e-mail :</p>
                    <p class="description">Elle te servira à te connecter</p>
                    <input type="email" name="email" class="input" required maxlength="255"
                        autocomplete="email" autocapitalize="none" value="{{ old('email') }}" />
                </label>

                <label class="input_groupe">
                    <p class="titre">* Mot de passe (8 caractères minimum) :</p>
                    <input type="password" name="password" class="input" required minlength="8"
                        autocomplete="new-password" />
                </label>

                <label class="input_groupe">
                    <p class="titre">* Confirme le mot de passe :</p>
                    <input type="password" name="password_confirmation" class="input" required minlength="8"
                        autocomplete="new-password" />
                </label>
            </div>

            <span class="note-obligatoire">* Les champs marqués d'une astérisque sont obligatoires</span>

            <button type="submit" class="bouton primaire ombre_petite" style="float:right;">
                <span>CRÉER MON COMPTE</span>
            </button>
        </form>

        <p style="margin-top: 2rem;">
            <a href="{{ route('login') }}" class="couleur">J'ai déjà un compte : me connecter</a>
        </p>
    </section>
</main>

@endsection
```

- [ ] **Step 5: Add the routes**

Dans `routes/web.php`, ajouter `use App\Http\Controllers\AdminInscriptionController;` aux imports, puis juste après la ligne `Route::get('/inscription/resultat', ...)` :

```php
// Comptes organisateurs : création avec un code d'invitation personnel (`php artisan telethon:codes`)
Route::get('/organisateurs/inscription', [AdminInscriptionController::class, 'formulaire'])->name('organisateurs.inscription');
// 5 envois par minute et par adresse IP : empêche d'essayer des codes au hasard
Route::post('/organisateurs/inscription', [AdminInscriptionController::class, 'enregistrer'])->middleware('throttle:5,1');
```

- [ ] **Step 6: Update the login page**

Dans `resources/views/login.blade.php`, remplacer :

```blade
                <p>
                    <a href="" class="couleur">
                        Mot de passe oublié ?
                    </a>
                </p>
```

par :

```blade
                <p>Mot de passe oublié ? Contacte Baptiste.</p>

                <p>
                    <a href="{{ route('organisateurs.inscription') }}" class="couleur">
                        J'ai un code d'organisateur
                    </a>
                </p>
```

- [ ] **Step 7: Run the tests**

Run: `php artisan test --filter='TelethonInscriptionAdminTest|TelethonAdminCommandTest'`
Expected: PASS (8 + 4 tests)

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/AdminInscriptionController.php resources/views/telethon/organisateur_inscription.blade.php routes/web.php resources/views/login.blade.php tests/Feature/TelethonInscriptionAdminTest.php
git commit -m "Téléthon : création des comptes admins avec un code d'invitation"
```

---

### Task 4: Enregistrer les actions des admins

**Files:**
- Modify: `app/Http/Controllers/TelethonController.php` (`don`, `addPoints`, `ajouterMembre`, `updateUser`, `destroy_user`, objectifs, articles)
- Test: `tests/Feature/TelethonHistoriqueActionsTest.php`

**Interfaces:**
- Consumes: `Historique::noter()`, `Historique::euros()`, `HistoriqueAdmin`, `points_telethon.admin_uid` (Task 1)
- Produces: une ligne d'historique par action réussie, avec les codes de `HistoriqueAdmin::LIBELLES` ; `points_telethon.admin_uid` rempli

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonHistoriqueActionsTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\Goal;
use App\Models\HistoriqueAdmin;
use App\Models\Item_ventes;
use App\Models\User;
use App\Models\points_telethon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonHistoriqueActionsTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $admin;

    private User $lea;

    protected function setUp(): void
    {
        parent::setUp();
        $this->creerEquipes();
        $this->admin = $this->creerAdmin();
        $this->lea = User::factory()->create([
            'prenom' => 'Léa', 'nom' => 'Martin', 'contact' => '0612345678', 'team_uid' => 'e1',
        ]);
        $this->actingAs($this->admin);
    }

    private function seuleLigne(string $action): HistoriqueAdmin
    {
        $this->assertSame(1, HistoriqueAdmin::count());
        $ligne = HistoriqueAdmin::firstOrFail();
        $this->assertSame([$action, $this->admin->uid, 'Ada Admin'], [$ligne->action, $ligne->admin_uid, $ligne->admin_nom]);

        return $ligne;
    }

    public function test_ajout_de_points_avec_un_article(): void
    {
        $crepe = Item_ventes::create(['label' => 'Crêpe', 'prix' => '1.5', 'value' => '150']);

        $this->post(route('users.addPoints', $this->lea), ['item' => $crepe->uid])->assertRedirect();

        $this->assertSame($this->admin->uid, points_telethon::firstOrFail()->admin_uid);
        $this->assertSame('150 point(s) à Léa Martin — Crêpe, payé (1,50 €)', $this->seuleLigne('points.ajout')->description);
    }

    public function test_ajout_manuel_sans_argent(): void
    {
        $this->post(route('users.addPoints', $this->lea), ['points' => 20])->assertRedirect();

        $this->assertSame('20 point(s) à Léa Martin — Ajout manuel, sans argent', $this->seuleLigne('points.ajout')->description);
    }

    public function test_ajout_de_participant(): void
    {
        $this->post(route('membres.store'), ['prenom' => 'Tom', 'nom' => 'Durand', 'contact' => '0698765432'])
            ->assertRedirect();

        $this->assertStringStartsWith("Tom Durand ajouté(e) dans l'équipe ", $this->seuleLigne('participant.ajout')->description);
    }

    public function test_modification_de_participant(): void
    {
        $this->post(route('users.update', $this->lea), [
            'prenom' => 'Léa', 'nom' => 'Martine', 'contact' => '0612345678', 'team_uid' => 'e2',
        ])->assertRedirect();

        $this->assertSame('Léa Martin — nom : « Martin » → « Martine » ; équipe : « Etchebest » → « Nabilla »',
            $this->seuleLigne('participant.modification')->description);
    }

    public function test_modification_sans_changement_non_enregistree(): void
    {
        $this->post(route('users.update', $this->lea), [
            'prenom' => 'Léa', 'nom' => 'Martin', 'contact' => '0612345678', 'team_uid' => 'e1',
        ])->assertRedirect();

        $this->assertSame(0, HistoriqueAdmin::count());
    }

    public function test_suppression_de_participant_reste_lisible(): void
    {
        points_telethon::create(['user_uid' => $this->lea->uid, 'nb_points' => 300, 'justificatif' => 'Ajout manuel', 'payant' => false]);

        $this->delete(route('users.destroy', $this->lea), ['confirmation' => 'SUPPRIMER'])->assertRedirect();

        $this->assertModelMissing($this->lea);
        $this->assertSame('Léa Martin supprimé(e) — équipe Etchebest, 300 point(s)',
            $this->seuleLigne('participant.suppression')->description);
    }

    public function test_montant_des_dons(): void
    {
        Donation::create(['amount' => 1200]);

        $this->post(route('don'), ['somme' => 1500])->assertRedirect();

        $this->assertSame('Total des dons : 1 200 € → 1 500 €', $this->seuleLigne('dons.modification')->description);
    }

    public function test_objectifs(): void
    {
        $this->post(route('objectifs.store'), ['titre' => 'Karaoké', 'somme' => 1000]);
        $goal = Goal::firstOrFail();
        $this->travel(1)->seconds();
        $this->post(route('objectifs.update', $goal), ['titre' => 'Karaoké', 'somme' => 1000]); // sans changement
        $this->travel(1)->seconds();
        $this->post(route('objectifs.update', $goal), ['titre' => 'Karaoké géant', 'somme' => 1200]);
        $this->travel(1)->seconds();
        $this->delete(route('objectifs.destroy', $goal));

        $this->assertSame([
            ['objectif.ajout', 'Objectif « Karaoké » (1 000 €)'],
            ['objectif.modification', 'Objectif « Karaoké » (1 000 €) → « Karaoké géant » (1 200 €)'],
            ['objectif.suppression', 'Objectif « Karaoké géant » (1 200 €)'],
        ], HistoriqueAdmin::orderBy('created_at')->get()->map(fn ($l) => [$l->action, $l->description])->all());
    }
    public function test_articles(): void
    {
        $this->post(route('articles.store'), ['nom' => 'Crêpe', 'type' => 'article', 'valeur' => '1.5']);
        $article = Item_ventes::firstOrFail();
        $this->travel(1)->seconds();
        $this->post(route('articles.update', $article), ['nom' => 'Crêpe', 'type' => 'activite', 'valeur' => '20']);
        $this->travel(1)->seconds();
        $this->delete(route('articles.destroy', $article));

        $this->assertSame([
            ['article.ajout', 'Article « Crêpe » (1,50 €)'],
            ['article.modification', 'Article « Crêpe » (1,50 €) → « Crêpe » (20 points)'],
            ['article.suppression', 'Article « Crêpe » (20 points)'],
        ], HistoriqueAdmin::orderBy('created_at')->get()->map(fn ($l) => [$l->action, $l->description])->all());
    }

    public function test_une_action_refusee_n_est_pas_enregistree(): void
    {
        $this->actingAs($this->lea)->post(route('objectifs.store'), ['titre' => 'X', 'somme' => 10])->assertNotFound();
        $this->actingAs($this->admin)->post(route('objectifs.store'), ['titre' => '', 'somme' => 0]); // validation

        $this->assertSame(0, HistoriqueAdmin::count());
    }
}
```

Les appels `travel(1)->seconds()` séparent les heures des lignes : plusieurs actions dans la même seconde n'auraient pas d'ordre fiable.

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonHistoriqueActionsTest`
Expected: FAIL (aucune ligne d'historique, `admin_uid` vide) ; `test_une_action_refusee_n_est_pas_enregistree` et `test_modification_sans_changement_non_enregistree` passent déjà.

- [ ] **Step 3: Log the actions in `TelethonController`**

Ajouter `use App\Support\Historique;` aux imports de `app/Http/Controllers/TelethonController.php`.

**`don`** — remplacer le bloc depuis `foreach(Donation::all() as $don){` jusqu'à `])->save();` par :

```php
       $avant = Donation::first()?->amount;

       foreach(Donation::all() as $don){
        $don->delete();
       }
       Donation::create([
            "amount"=>$validated["somme"]
        ])->save();

       if ((float) $avant !== (float) $validated['somme']) {
           Historique::noter('dons.modification', 'Total des dons : ' . Historique::euros($avant) . ' → ' . Historique::euros($validated['somme']));
       }
```

**`addPoints`** — remplacer l'appel `points_telethon::create([...]);` par :

```php
       points_telethon::create([
           'user_uid' => $user->uid,
           'nb_points' => $points,
           'justificatif' => $justificatif,
           'payant' => $payant,
           'admin_uid' => Auth::id(),
       ]);

       Historique::noter('points.ajout', $points . ' point(s) à ' . $user->prenom . ' ' . $user->nom . ' — ' . $justificatif . ', '
           . ($payant ? 'payé (' . Historique::euros($points / 100) . ')' : 'sans argent'));
```

**`ajouterMembre`** — juste avant le `return back()` :

```php
       Historique::noter('participant.ajout', $membre->prenom . ' ' . $membre->nom . ' ajouté(e) dans l\'équipe ' . $membre->team->label);
```

**`updateUser`** — juste après `InscriptionParticipant::verifierDoublon(...)` :

```php
       // État avant modification, pour l'historique
       $nomAvant = $user->prenom . ' ' . $user->nom;
       $avant = $this->champsHistorique($user);
```

et juste après `$user->save();` :

```php
       $changements = [];
       foreach ($this->champsHistorique($user) as $champ => $valeur) {
           if ($valeur !== $avant[$champ]) {
               $changements[] = $champ . ' : « ' . $avant[$champ] . ' » → « ' . $valeur . ' »';
           }
       }
       if ($changements) {
           Historique::noter('participant.modification', $nomAvant . ' — ' . implode(' ; ', $changements));
       }
```

et ajouter cette méthode privée sous `updateUser` :

```php
   // Champs suivis par l'historique quand un admin modifie un participant
   private function champsHistorique(User $user): array
   {
       return [
           'prénom' => (string) $user->prenom,
           'nom' => (string) $user->nom,
           'contact' => (string) $user->contact,
           'équipe' => $user->team_uid ? (Team::find($user->team_uid)?->label ?? 'aucune') : 'aucune',
       ];
   }
```

**`destroy_user`** — remplacer `$user->delete();` par :

```php
       $equipe = $user->team->label ?? 'aucune';
       $total = (int) $user->pointsTelethon()->sum('nb_points');

       $user->delete();

       Historique::noter('participant.suppression', $userName . ' supprimé(e) — équipe ' . $equipe . ', ' . $total . ' point(s)');
```

**Objectifs** — ajouter sous `validerObjectif` :

```php
    private function decrireObjectif(string $titre, int|string $somme): string
    {
        return '« ' . $titre . ' » (' . Historique::euros($somme) . ')';
    }
```

puis :
- dans `ajouterObjectif`, avant le `return` : `Historique::noter('objectif.ajout', 'Objectif ' . $this->decrireObjectif($valide['titre'], $valide['somme']));`
- dans `modifierObjectif`, remplacer `$goal->update([...]);` par :

```php
        $avant = $this->decrireObjectif($goal->title, $goal->somme);
        $goal->update(['title' => $valide['titre'], 'somme' => $valide['somme']]);
        $apres = $this->decrireObjectif($goal->title, $goal->somme);

        if ($avant !== $apres) {
            Historique::noter('objectif.modification', 'Objectif ' . $avant . ' → ' . $apres);
        }
```

- dans `supprimerObjectif`, après `$goal->delete();` : `Historique::noter('objectif.suppression', 'Objectif ' . $this->decrireObjectif($goal->title, $goal->somme));`

**Articles** — ajouter sous `validerArticle` :

```php
    // « Crêpe » (1,50 €) pour un article, « Karaoké » (20 points) pour une activité
    private function decrireArticle(Item_ventes $article): string
    {
        $valeur = (float) $article->prix > 0 ? Historique::euros($article->prix) : $article->value . ' points';

        return '« ' . $article->label . ' » (' . $valeur . ')';
    }
```

puis :
- dans `ajouterArticle`, avant le `return` : `Historique::noter('article.ajout', 'Article ' . $this->decrireArticle($article));`
- dans `modifierArticle`, remplacer `$article->update($this->validerArticle($request));` par :

```php
        $valide = $this->validerArticle($request);
        $avant = $this->decrireArticle($article);
        $article->update($valide);
        $apres = $this->decrireArticle($article);

        if ($avant !== $apres) {
            Historique::noter('article.modification', 'Article ' . $avant . ' → ' . $apres);
        }
```

- dans `supprimerArticle`, après `$article->delete();` : `Historique::noter('article.suppression', 'Article ' . $this->decrireArticle($article));`

- [ ] **Step 4: Run the tests**

Run: `php artisan test --filter=TelethonHistoriqueActionsTest`
Expected: PASS (10 tests)

Si `test_montant_des_dons` échoue sur la route `don` (paramètre `User $user` sans segment d'URL), lire l'erreur avant de toucher au code : la route existe déjà ainsi et le test existant du dashboard doit rester inchangé.

- [ ] **Step 5: Run the whole suite**

Run: `php artisan test`
Expected: tout passe sauf `Tests\Feature\ExampleTest` (échec connu, antérieur).

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/TelethonController.php tests/Feature/TelethonHistoriqueActionsTest.php
git commit -m "Téléthon : historique des actions des admins et auteur de chaque ajout de points"
```

---

### Task 5: Page Historique

**Files:**
- Create: `app/Http/Controllers/HistoriqueController.php`
- Create: `resources/views/telethon/historique.blade.php`
- Modify: `routes/web.php` (après la route `/telethon/dashboard`), `resources/views/telethon/dashboard.blade.php` (bloc `user-actions` de l'en-tête)
- Test: `tests/Feature/TelethonPageHistoriqueTest.php`

**Interfaces:**
- Consumes: `HistoriqueAdmin`, `HistoriqueAdmin::libelle()` (Task 1)
- Produces: route `GET /telethon/historique` (nom `telethon.historique`), paramètre de filtre `?admin=<uid>`

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonPageHistoriqueTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonPageHistoriqueTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    private User $ada;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ada = $this->creerAdmin();
        $this->bob = $this->creerAdmin(['prenom' => 'Bob', 'nom' => 'Bénévole']);
    }

    private function ligne(User $admin, string $description, string $quandUtc): void
    {
        $this->travelTo($quandUtc);
        HistoriqueAdmin::create([
            'admin_uid' => $admin->uid, 'admin_nom' => $admin->prenom . ' ' . $admin->nom,
            'action' => 'points.ajout', 'description' => $description,
        ]);
        $this->travelBack();
    }

    public function test_les_lignes_du_plus_recent_au_plus_ancien_en_heure_de_paris(): void
    {
        $this->ligne($this->ada, 'Première action', '2026-12-05 19:30:00');
        $this->ligne($this->bob, 'Deuxième action', '2026-12-05 19:45:00');

        $this->actingAs($this->ada)->get('/telethon/historique')
            ->assertOk()
            ->assertSeeInOrder(['Deuxième action', 'Première action'])
            ->assertSee('05/12 20:30') // 19 h 30 UTC = 20 h 30 à Paris en décembre
            ->assertSee('Points')
            ->assertSee('Bob Bénévole');
    }

    public function test_filtre_par_admin(): void
    {
        $this->ligne($this->ada, 'Action de Ada', '2026-12-05 19:30:00');
        $this->ligne($this->bob, 'Action de Bob', '2026-12-05 19:45:00');

        $this->actingAs($this->ada)->get('/telethon/historique?admin=' . $this->bob->uid)
            ->assertOk()
            ->assertSee('Action de Bob')
            ->assertDontSee('Action de Ada');
    }

    public function test_filtre_inconnu_donne_une_page_vide(): void
    {
        $this->ligne($this->ada, 'Action de Ada', '2026-12-05 19:30:00');

        $this->actingAs($this->ada)->get('/telethon/historique?admin=nimporte%27quoi')
            ->assertOk()
            ->assertSee('Aucune action enregistrée.')
            ->assertDontSee('Action de Ada');
    }

    public function test_reservee_aux_admins(): void
    {
        $this->get('/telethon/historique')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/telethon/historique')->assertNotFound();
    }

    public function test_lien_depuis_le_dashboard(): void
    {
        $this->actingAs($this->ada)->get('/telethon/dashboard')
            ->assertOk()
            ->assertSee(route('telethon.historique'));
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonPageHistoriqueTest`
Expected: FAIL (route `telethon.historique` inconnue, `/telethon/historique` redirigée vers `/`)

- [ ] **Step 3: Write the controller**

`app/Http/Controllers/HistoriqueController.php` :

```php
<?php

namespace App\Http\Controllers;

use App\Models\HistoriqueAdmin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Page « Historique » : qui a fait quoi et quand, visible par tous les admins
class HistoriqueController extends Controller
{
    public function index(Request $request)
    {
        // Même contrôle que le dashboard : 403 sans connexion, 404 si pas admin Téléthon
        $admin = Auth::user();
        if (!$admin) abort(403);
        $admin->organizerWithinEntities()->where('uid', 'telethon')->firstOrFail();

        $filtre = (string) $request->query('admin', '');

        $lignes = HistoriqueAdmin::query()
            ->when($filtre !== '', fn ($requete) => $requete->where('admin_uid', $filtre))
            ->orderByDesc('created_at')
            ->paginate(50)
            ->withQueryString();

        // Admins ayant au moins une action (y compris ceux dont l'accès a été retiré)
        $admins = User::whereIn('uid', HistoriqueAdmin::query()->whereNotNull('admin_uid')->select('admin_uid'))
            ->orderBy('prenom')->orderBy('nom')->get();

        return view('telethon.historique', compact('lignes', 'admins', 'filtre'));
    }
}
```

- [ ] **Step 4: Write the view**

`resources/views/telethon/historique.blade.php` (classes existantes de `telethon_admin.scss` : `table-objectifs` passe en cartes sur téléphone) :

```blade
@extends('layouts.telethon')

@section('titre', 'Historique des actions')

@pushonce('styles')
    @vite(['resources/css/telethon_admin.scss'])
@endpushonce

@section('content')

<div class="dashboard-page">

    <div class="dashboard-header">
        <h1>Historique des actions</h1>

        <div class="user-actions">
            <a href="{{ route('telethon.dashboard') }}" class="btn btn-secondary">Tableau de bord</a>
        </div>
    </div>

    <div class="dashboard-card">

        <form method="GET" action="{{ route('telethon.historique') }}">
            <div class="filters-section">
                <div class="form-group">
                    <label for="admin">Filtrer par admin :</label>
                    <select name="admin" id="admin" class="form-control" onchange="this.form.submit()">
                        <option value="">Tous</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->uid }}" @selected($filtre === $admin->uid)>
                                {{ $admin->prenom }} {{ $admin->nom }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <noscript><button type="submit" class="btn btn-primary">Filtrer</button></noscript>
        </form>

        <div class="table-container">
            <table class="table-objectifs">
                <thead>
                    <tr><th>Heure</th><th>Admin</th><th>Action</th><th>Détail</th></tr>
                </thead>
                <tbody>
                    @forelse($lignes as $ligne)
                        <tr>
                            <td>{{ $ligne->created_at?->timezone('Europe/Paris')->format('d/m H:i') }}</td>
                            <td>{{ $ligne->admin_nom }}</td>
                            <td>{{ $ligne->libelle() }}</td>
                            <td>{{ $ligne->description }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Aucune action enregistrée.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-section">
            {{ $lignes->links() }}
        </div>

    </div>

</div>

@endsection
```

- [ ] **Step 5: Add the route and the dashboard link**

Dans `routes/web.php`, ajouter `use App\Http\Controllers\HistoriqueController;` aux imports et, juste après la ligne `Route::get('/telethon/dashboard', ...)` :

```php
// Historique des actions des admins (qui a fait quoi et quand)
Route::get('/telethon/historique', [HistoriqueController::class, 'index'])->name('telethon.historique');
```

Dans `resources/views/telethon/dashboard.blade.php`, dans `<div class="user-actions">`, juste après le lien « Accueil » :

```blade
            <a href="{{ route('telethon.historique') }}" class="btn btn-secondary">
                Historique
            </a>
```

- [ ] **Step 6: Run the tests**

Run: `php artisan test --filter=TelethonPageHistoriqueTest`
Expected: PASS (5 tests)

- [ ] **Step 7: Commit**

```bash
git add app/Http/Controllers/HistoriqueController.php resources/views/telethon/historique.blade.php routes/web.php resources/views/telethon/dashboard.blade.php tests/Feature/TelethonPageHistoriqueTest.php
git commit -m "Téléthon : page Historique des actions des admins"
```

---

### Task 6: Points d'un participant sur la page « Modifier »

**Files:**
- Modify: `app/Http/Controllers/TelethonController.php` (`editUser`)
- Modify: `resources/views/telethon/edit_user.blade.php` (avant le lien « ← Annuler »)
- Modify: `resources/css/telethon_admin.scss` (fin du fichier)
- Test: `tests/Feature/TelethonPointsParticipantTest.php`

**Interfaces:**
- Consumes: `User::pointsTelethon()`, `points_telethon::admin()` (Task 1), `points_telethon.admin_uid` rempli (Task 4)
- Produces: variable de vue `$points` (collection de `points_telethon` avec `admin` chargé, du plus récent au plus ancien)

- [ ] **Step 1: Write the failing tests**

`tests/Feature/TelethonPointsParticipantTest.php` :

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\points_telethon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\TelethonFixtures;
use Tests\TestCase;

class TelethonPointsParticipantTest extends TestCase
{
    use RefreshDatabase, TelethonFixtures;

    public function test_la_page_modifier_liste_les_points_et_leur_auteur(): void
    {
        $this->creerEquipes();
        $admin = $this->creerAdmin();
        $lea = User::factory()->create(['prenom' => 'Léa', 'nom' => 'Martin', 'team_uid' => 'e1']);

        $this->travelTo('2026-12-05 18:00:00');
        points_telethon::create(['user_uid' => $lea->uid, 'nb_points' => 40, 'justificatif' => 'Ancien ajout', 'payant' => false]);
        $this->travelTo('2026-12-05 19:30:00');
        points_telethon::create(['user_uid' => $lea->uid, 'nb_points' => 150, 'justificatif' => 'Crêpe', 'payant' => true, 'admin_uid' => $admin->uid]);
        $this->travelBack();

        $this->actingAs($admin)->get(route('users.edit', $lea))
            ->assertOk()
            ->assertSeeInOrder(['Points', '05/12 20:30', 'Crêpe', 'Ada Admin', '05/12 19:00', 'Ancien ajout', 'inconnu']);
    }

    public function test_aucun_point(): void
    {
        $this->creerEquipes();
        $admin = $this->creerAdmin();
        $lea = User::factory()->create(['team_uid' => 'e1']);

        $this->actingAs($admin)->get(route('users.edit', $lea))
            ->assertOk()
            ->assertSee('Aucun point pour le moment.');
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test --filter=TelethonPointsParticipantTest`
Expected: FAIL (la page ne montre pas les points)

- [ ] **Step 3: Load the points in `editUser`**

Dans `editUser`, remplacer :

```php
        return view('telethon.edit_user', compact('user', 'teams', 'retour'));
```

par :

```php
        // Détail des ajouts de points, avec l'admin qui les a faits (NULL avant le suivi des admins)
        $points = $user->pointsTelethon()->with('admin')->orderByDesc('created_at')->get();

        return view('telethon.edit_user', compact('user', 'teams', 'retour', 'points'));
```

- [ ] **Step 4: Show them in the view**

Dans `resources/views/telethon/edit_user.blade.php` :

1. Juste après `@section('titre', ...)`, ajouter :

```blade
@pushonce('styles')
    @vite(['resources/css/telethon_admin.scss'])
@endpushonce
```

2. Juste avant `<p style="margin-top: 2rem;">` (le lien « ← Annuler »), ajouter :

```blade
            {{-- Détail des points : qui les a ajoutés et quand --}}
            <h2 style="clear: both; padding-top: 2rem;">Points</h2>

            @if($points->isEmpty())
                <p class="explication">Aucun point pour le moment.</p>
            @else
                <div class="dashboard-page points-participant">
                    <div class="table-container">
                        <table class="table-objectifs">
                            <thead>
                                <tr><th>Heure</th><th>Points</th><th>Justificatif</th><th>Payé</th><th>Admin</th></tr>
                            </thead>
                            <tbody>
                                @foreach($points as $point)
                                    <tr>
                                        <td>{{ $point->created_at?->timezone('Europe/Paris')->format('d/m H:i') }}</td>
                                        <td>{{ $point->nb_points }}</td>
                                        <td>{{ $point->justificatif }}</td>
                                        <td>{{ $point->payant ? 'Oui' : 'Non' }}</td>
                                        <td>{{ $point->admin ? $point->admin->prenom . ' ' . $point->admin->nom : 'inconnu' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
```

3. À la fin de `resources/css/telethon_admin.scss` :

```scss
// Tableau des points sur la page « Modifier » d'un participant : sans la marge de page du dashboard
.dashboard-page.points-participant {
    padding: 0;
}
```

- [ ] **Step 5: Build the assets and run the tests**

Run: `npx vite build --config vite.config.local.js && php artisan test --filter='TelethonPointsParticipantTest|TelethonUpdateUserTest'`
Expected: build OK ; PASS (2 tests + tests existants de modification)

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/TelethonController.php resources/views/telethon/edit_user.blade.php resources/css/telethon_admin.scss tests/Feature/TelethonPointsParticipantTest.php
git commit -m "Téléthon : points d'un participant et admin auteur sur la page Modifier"
```

---

### Task 7: Vérification complète

**Files:** aucun nouveau fichier (corrections éventuelles seulement)

- [ ] **Step 1: Full test suite**

Run: `npx vite build --config vite.config.local.js && php artisan test`
Expected: tout passe sauf `Tests\Feature\ExampleTest` (échec connu, antérieur). Noter le nombre de tests passés.

- [ ] **Step 2: Migration on the development database**

Run: `php artisan migrate`
Expected: `2026_12_01_130000_comptes_admins_historique` appliquée sans erreur ; les points existants ont `admin_uid` à `NULL`.

- [ ] **Step 3: Manual check on the development server**

Lancer `php artisan serve --port=8000`, puis :
1. `php artisan telethon:codes 2` → deux codes `XXXX-XXXX` affichés ;
2. ouvrir `http://localhost:8000/login` : « Mot de passe oublié ? Contacte Baptiste. » et lien « J'ai un code d'organisateur » ;
3. créer un compte avec le premier code tapé en minuscules → arrivée sur le dashboard avec « Bienvenue … » ;
4. ajouter des points à un participant, modifier un objectif ;
5. ouvrir « Historique » : les trois lignes (compte créé, points, objectif) avec la bonne heure ; tester le filtre ;
6. ouvrir « Modifier » sur le participant : la ligne de points avec le nom de l'admin ;
7. réessayer le même code → « Ce code n'est pas valable. » ;
8. vérifier l'affichage de l'historique et de l'inscription à 390 px de large (voir la mémoire « Captures mobiles » pour la capture) ;
9. `php artisan telethon:admins` puis `php artisan telethon:retirer-admin <e-mail du compte créé>` → le dashboard renvoie 404 pour ce compte.

- [ ] **Step 4: Report to Baptiste**

Résumer : nombre de tests, vérifications manuelles faites, et rappeler les étapes de déploiement à faire **avec son accord** :
`php artisan migrate` sur le serveur, puis `php artisan telethon:codes 50` (copier les codes aussitôt), et `php artisan telethon:codes 10` plus tard pour de nouveaux admins.
