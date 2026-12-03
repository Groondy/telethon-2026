<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\Goal;
use App\Models\Item_ventes;
use App\Models\points_telethon;
use App\Models\Team;
use App\Models\User;
use App\Support\AffichageTele;
use App\Support\InscriptionParticipant;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Support\Historique;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TelethonController extends Controller
{
    public function dashboard(Request $request){


        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

                // Recherche
        $search = $request->input('search', '');

        // Filtre par équipe
        $selectedColor = $request->input('couleur_equipe', '');

        // Correspondance des équipes

        // Requête utilisateurs
        $query = User::query()->participants()->withSum('pointsTelethon', 'nb_points');

        // Filtrer par équipe
        if (!empty($selectedColor)) {
            $query->where('team_uid', $selectedColor);
        }

        // Recherche par nom ou prénom
        if (!empty($search)) {
            $sansEspaces = str_replace(' ', '', $search); // "06 12" et "0612" trouvent le contact "06 12 34 56 78"
            $query->where(function ($q) use ($search, $sansEspaces) {
                $q->where('prenom', 'like', '%' . $search . '%')
                  ->orWhere('nom', 'like', '%' . $search . '%')
                  ->orWhereRaw("REPLACE(contact, ' ', '') like ?", ['%' . $sansEspaces . '%']);
            });
        }

        // Pagination
        $users = $query
            ->orderByDesc('compte_special') // comptes spéciaux en tête
            ->orderBy('nom')
            ->paginate(20);

        $teams=Team::all();

        $item_ventes =Item_ventes::all();

        $goals = Goal::orderBy('somme')->orderBy('id')->get();

        // Envoi des données à la vue
        return view('telethon.dashboard', compact(
            'users',
            'item_ventes',
            'teams',
            'search',
            'selectedColor',
            'goals'
        ));
    }

    public function index(Request $request){

        $user = Auth::user();

        // Classements : participants seulement (les organisateurs ne jouent pas)
        $players = $this->classementIndividuel($request);
        $teams = Team::withSum('pointsTelethon', 'nb_points')
            ->orderByRaw('COALESCE(points_telethon_sum_nb_points, 0) DESC')
            ->get();

        // Les participants ne se connectent plus : plus de score personnel (bloc commenté dans la vue)
        $admin_telethon = $user && $user->organizerWithinEntities()->where("uid","telethon")->exists();

        $recherche = (string) $request->input('recherche', '');
        $equipe = (string) $request->input('equipe', '');

        // Objectifs de dons : même total que l'écran télé ; barre du dernier objectif atteint (ou 0) au prochain
        $goals = Goal::orderBy('somme')->orderBy('id')->get();
        $totalEuros = AffichageTele::totalEuros();
        $prochainObjectif = $goals->first(fn (Goal $goal) => $goal->somme > $totalEuros);
        $depuis = (int) ($goals->filter(fn (Goal $goal) => $goal->somme <= $totalEuros)->last()?->somme ?? 0);
        $progression = $prochainObjectif
            ? (int) floor(100 * ($totalEuros - $depuis) / ($prochainObjectif->somme - $depuis))
            : 100;

        // Programme de la semaine : chaque jour est passé, en cours ou à venir (heure de Paris)
        $aujourdhui = now('Europe/Paris')->toDateString();
        $programme = collect(config('telethon.programme', []))
            ->map(fn ($activites, $date) => [
                'date' => Carbon::parse($date)->locale('fr'),
                'activites' => $activites,
                'etat' => $date < $aujourdhui ? 'passe' : ($date === $aujourdhui ? 'aujourdhui' : ''),
            ])
            ->values();

        return view('telethon.home', compact(
            'teams', 'players', 'admin_telethon', 'recherche', 'equipe',
            'goals', 'totalEuros', 'prochainObjectif', 'progression', 'programme'
        ));
    }

    /**
     * Classement individuel, 10 par page, filtré par prénom/nom (2 lettres minimum)
     * et par équipe (uid).
     * Le rang est calculé sur tous les participants : à égalité de points, même rang.
     * Calcul en PHP : quelques centaines de participants, et la recherche ignore
     * accents et majuscules quelle que soit la base.
     */
    private function classementIndividuel(Request $request): LengthAwarePaginator
    {
        $joueurs = User::joueurs()->with('team')->withSum('pointsTelethon', 'nb_points')->get()
            ->sortBy([['points_telethon_sum_nb_points', 'desc'], ['nom', 'asc'], ['prenom', 'asc']])
            ->values();

        // Liste triée : le rang ne change que quand les points baissent (1, 2, 2, 4…)
        foreach ($joueurs as $index => $joueur) {
            $precedent = $joueurs[$index - 1] ?? null;
            $joueur->rang = $precedent && (int) $precedent->points_telethon_sum_nb_points === (int) $joueur->points_telethon_sum_nb_points
                ? $precedent->rang
                : $index + 1;
        }

        $normaliser = fn ($texte) => Str::lower(Str::ascii(trim(preg_replace('/\s+/', ' ', (string) $texte))));
        $recherche = $normaliser($request->input('recherche', ''));
        if (mb_strlen($recherche) >= 2) {
            $joueurs = $joueurs->filter(function ($joueur) use ($recherche, $normaliser) {
                return str_contains($normaliser($joueur->prenom . ' ' . $joueur->nom), $recherche)
                    || str_contains($normaliser($joueur->nom . ' ' . $joueur->prenom), $recherche);
            })->values();
        }

        $equipe = (string) $request->input('equipe', '');
        if ($equipe !== '' && Team::whereKey($equipe)->exists()) { // équipe inconnue : tout le monde
            $joueurs = $joueurs->where('team_uid', $equipe)->values();
        }

        $parPage = 10;
        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator($joueurs->forPage($page, $parPage)->values(), $joueurs->count(), $parPage, $page, [
            'path' => $request->url(),
            'fragment' => 'classement',
        ]))->withQueryString();
    }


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

    // Données de l'affichage télé, interrogées toutes les 5 s par l'écran
    public function teleDonnees(Request $request)
    {
        abort_unless(AffichageTele::cleValide($request->query('cle')), 404);

        return response()->json(AffichageTele::donnees())->header('Cache-Control', 'no-store');
    }

   public function don(Request $request, User $user)
   {

        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

       // Validation
       $validated = $request->validate([
           'somme' => ['required', 'integer'],
       ]);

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


       return back()
           ->with('success',"");
   }
   // Ajout de points : soit un article (ses points ; payant si son prix est > 0, sinon c'est une activité),
   // soit un nombre libre avec la case « payé » (décochée par défaut)
   public function addPoints(Request $request, User $user){
       $this->verifierAdmin();

       if ($request->filled('item')) {
           $validated = $request->validate([
               'item' => ['required', 'string', 'exists:item_ventes,uid'],
           ], [
               'item.exists' => 'Cet article n\'existe plus.',
           ]);
           $item = Item_ventes::findOrFail($validated['item']);
           $points = (int) $item->value;
           $payant = (float) $item->prix > 0;
           $justificatif = $item->label;
       } else {
           $validated = $request->validate([
               'points' => ['required', 'integer'],
               'payant' => ['nullable', 'boolean'],
           ]);
           $points = (int) $validated['points'];
           $payant = $request->boolean('payant');
           $justificatif = 'Ajout manuel';
       }

       points_telethon::create([
           'user_uid' => $user->uid,
           'nb_points' => $points,
           'justificatif' => $justificatif,
           'payant' => $payant,
           'admin_uid' => Auth::id(),
       ]);

       Historique::noter('points.ajout', $points . ' point(s) à ' . $user->prenom . ' ' . $user->nom . ' — ' . $justificatif . ', '
           . ($payant ? 'payé (' . Historique::euros($points / 100) . ')' : 'sans argent'));

       return back()
           ->with('success', $points . ' point(s) ajouté(s) à ' . $user->prenom . ' ' . $user->nom
               . ($payant ? ' (' . number_format($points / 100, 2, ',', ' ') . ' €).' : ' (sans argent).'));
   }

   // Ajout d'un participant par un admin (même règles que l'inscription publique)
   public function ajouterMembre(Request $request)
   {
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

       // Sac d'erreurs "ajout" : le dashboard rouvre le cadre avec les erreurs et la saisie
       $valide = $request->validateWithBag('ajout', InscriptionParticipant::regles(), InscriptionParticipant::messages());

       try {
           $membre = InscriptionParticipant::creer($valide, rgpd: false);
       } catch (ValidationException $e) {
           throw $e->errorBag('ajout');
       }

       Historique::noter('participant.ajout', $membre->prenom . ' ' . $membre->nom . ' ajouté(e) dans l\'équipe ' . $membre->team->label);

       return back()
           ->with('success', $membre->prenom . ' ' . $membre->nom . ' a été ajouté(e) dans l\'équipe ' . $membre->team->label . '.');
   }

   public function editUser(Request $request, User $user)
   {
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

        $teams = Team::all();

        // Recherche et filtre du dashboard, pour y revenir au même endroit
        $retour = array_filter($request->only(['search', 'couleur_equipe', 'page']));

        // Détail des ajouts de points, avec l'admin qui les a faits (NULL avant le suivi des admins)
        $points = $user->pointsTelethon()->with('admin')->orderByDesc('created_at')->get();

        return view('telethon.edit_user', compact('user', 'teams', 'retour', 'points'));
   }

   public function updateUser(Request $request, User $user)
   {
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

       $retour = array_filter($request->only(['search', 'couleur_equipe', 'page']));
       if ($user->compte_special) {
           return redirect()->route('telethon.dashboard', $retour)->with('error', 'Un compte spécial ne peut pas être modifié.');
       }

       // Validation (équipe vide = aucune équipe ; contact facultatif pour les anciens comptes)
       $validated = $request->validate(
           InscriptionParticipant::regles(contactObligatoire: false) + ['team_uid' => ['nullable', 'exists:teams,uid']],
           InscriptionParticipant::messages() + ['team_uid.exists' => "l'équipe choisie n'existe pas."]
       );
       InscriptionParticipant::verifierDoublon($validated['prenom'], $validated['nom'], ignorer: $user);

       // État avant modification, pour l'historique
       $nomAvant = $user->prenom . ' ' . $user->nom;
       $avant = $this->champsHistorique($user);

       $user->prenom = $validated['prenom'];
       $user->nom = $validated['nom'];
       $user->team_uid = $validated['team_uid'] ?? null;
       if (array_key_exists('contact', $validated)) {
           $user->contact = $validated['contact'];
       }
       $user->save();

       $changements = [];
       foreach ($this->champsHistorique($user) as $champ => $valeur) {
           if ($valeur !== $avant[$champ]) {
               $changements[] = $champ . ' : « ' . $avant[$champ] . ' » → « ' . $valeur . ' »';
           }
       }
       if ($changements) {
           Historique::noter('participant.modification', $nomAvant . ' — ' . implode(' ; ', $changements));
       }

       return redirect()
           ->route('telethon.dashboard', $retour)
           ->with('success', $user->prenom . ' ' . $user->nom . ' a été modifié(e).');
   }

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

   // Suppression définitive d'un participant (ses points partent avec lui, cascade en base).
   // Le cadre du dashboard demande de taper SUPPRIMER : on le revérifie ici.
   public function destroy_user(Request $request, User $user)
   {
       $this->verifierAdmin();

       // Seuls les participants peuvent être supprimés d'ici, jamais un admin
       if (!User::participants()->whereKey($user->getKey())->exists()) abort(404);
       if ($user->compte_special) {
           return back()->with('error', 'Un compte spécial ne peut pas être supprimé.');
       }

       $request->validateWithBag('suppression', [
           'confirmation' => ['required', 'in:SUPPRIMER'],
       ], [
           'confirmation.*' => 'Tapez SUPPRIMER pour confirmer la suppression.',
       ]);

       $userName = $user->prenom . ' ' . $user->nom;

       $equipe = $user->team->label ?? 'aucune';
       $total = (int) $user->pointsTelethon()->sum('nb_points');

       $user->delete();

       Historique::noter('participant.suppression', $userName . ' supprimé(e) — équipe ' . $equipe . ', ' . $total . ' point(s)');

       return back()->with('success', 'Le participant ' . $userName . ' a été supprimé.');
   }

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

    private function decrireObjectif(string $titre, int|string $somme): string
    {
        return '« ' . $titre . ' » (' . Historique::euros($somme) . ')';
    }

    public function ajouterObjectif(Request $request)
    {
        $this->verifierAdmin();
        $valide = $this->validerObjectif($request);

        Goal::create(['title' => $valide['titre'], 'somme' => $valide['somme']]);
        Historique::noter('objectif.ajout', 'Objectif ' . $this->decrireObjectif($valide['titre'], $valide['somme']));

        return redirect(route('telethon.dashboard') . '#objectifs')
            ->with('success', 'Objectif « ' . $valide['titre'] . ' » ajouté.');
    }

    public function modifierObjectif(Request $request, Goal $goal)
    {
        $this->verifierAdmin();
        $valide = $this->validerObjectif($request);

        $avant = $this->decrireObjectif($goal->title, $goal->somme);
        $goal->update(['title' => $valide['titre'], 'somme' => $valide['somme']]);
        $apres = $this->decrireObjectif($goal->title, $goal->somme);

        if ($avant !== $apres) {
            Historique::noter('objectif.modification', 'Objectif ' . $avant . ' → ' . $apres);
        }

        return redirect(route('telethon.dashboard') . '#objectifs')
            ->with('success', 'Objectif « ' . $valide['titre'] . ' » modifié.');
    }

    public function supprimerObjectif(Goal $goal)
    {
        $this->verifierAdmin();
        $goal->delete();
        Historique::noter('objectif.suppression', 'Objectif ' . $this->decrireObjectif($goal->title, $goal->somme));

        return redirect(route('telethon.dashboard') . '#objectifs')
            ->with('success', 'Objectif « ' . $goal->title . ' » supprimé.');
    }

    // ---------- Articles vendus et activités ----------
    // Chaque ajout de points garde sa propre copie (points, payant) : modifier ou supprimer
    // un article ne change ni les points ni l'argent déjà gagnés.

    // Un seul champ « valeur » selon le type : article = prix en € (points = prix × 100),
    // activité = points (prix 0, pas d'argent).
    private function validerArticle(Request $request): array
    {
        $activite = $request->input('type') === 'activite';

        $valide = $request->validateWithBag('articles', [
            'nom' => ['required', 'string', 'max:50'],
            'type' => ['required', 'in:article,activite'],
            'valeur' => $activite
                ? ['required', 'integer', 'min:1', 'max:1000000']
                : ['required', 'numeric', 'min:0.01', 'max:10000', 'decimal:0,2'],
        ], [
            'nom.required' => 'Le nom est obligatoire.',
            'nom.max' => 'Le nom ne doit pas dépasser 50 caractères.',
            'type.*' => 'Choisissez « Article » ou « Activité ».',
            'valeur.required' => $activite ? 'Indiquez les points de l\'activité.' : 'Indiquez le prix de l\'article.',
            'valeur.integer' => 'Les points doivent être un nombre entier.',
            'valeur.numeric' => 'Le prix doit être un nombre.',
            'valeur.min' => $activite ? 'Une activité rapporte au moins 1 point.' : 'Le prix doit être d\'au moins 0,01 € (sinon, c\'est une activité).',
            'valeur.max' => $activite ? 'Le nombre de points est trop grand.' : 'Le prix est trop grand.',
            'valeur.decimal' => 'Le prix a au plus deux décimales (centimes).',
        ]);

        if ($activite) {
            return ['label' => $valide['nom'], 'prix' => '0', 'value' => (string) (int) $valide['valeur']];
        }

        $prix = round((float) $valide['valeur'], 2);

        return ['label' => $valide['nom'], 'prix' => (string) $prix, 'value' => (string) (int) round($prix * 100)];
    }

    // « Crêpe » (1,50 €) pour un article, « Karaoké » (20 points) pour une activité
    private function decrireArticle(Item_ventes $article): string
    {
        $valeur = (float) $article->prix > 0 ? Historique::euros($article->prix) : $article->value . ' points';

        return '« ' . $article->label . ' » (' . $valeur . ')';
    }

    public function ajouterArticle(Request $request)
    {
        $this->verifierAdmin();
        $article = Item_ventes::create($this->validerArticle($request));
        Historique::noter('article.ajout', 'Article ' . $this->decrireArticle($article));

        return redirect(route('telethon.dashboard') . '#articles')
            ->with('success', 'Article « ' . $article->label . ' » ajouté.');
    }

    public function modifierArticle(Request $request, Item_ventes $article)
    {
        $this->verifierAdmin();
        $valide = $this->validerArticle($request);
        $avant = $this->decrireArticle($article);
        $article->update($valide);
        $apres = $this->decrireArticle($article);

        if ($avant !== $apres) {
            Historique::noter('article.modification', 'Article ' . $avant . ' → ' . $apres);
        }

        return redirect(route('telethon.dashboard') . '#articles')
            ->with('success', 'Article « ' . $article->label . ' » modifié. Les points déjà gagnés ne changent pas.');
    }

    public function supprimerArticle(Item_ventes $article)
    {
        $this->verifierAdmin();
        $article->delete();
        Historique::noter('article.suppression', 'Article ' . $this->decrireArticle($article));

        return redirect(route('telethon.dashboard') . '#articles')
            ->with('success', 'Article « ' . $article->label . ' » supprimé. Les points déjà gagnés ne changent pas.');
    }
}
