<?php

namespace App\Http\Controllers;

use App\Models\Donation;
use App\Models\Goal;
use App\Models\Item_ventes;
use App\Models\points_telethon;
use App\Models\Team;
use App\Models\User;
use App\Support\InscriptionParticipant;
use App\Support\Telephone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            $chiffres = preg_replace('/\D/', '', $search); // "06 12" cherche aussi "0612" dans les numéros
            $query->where(function ($q) use ($search, $chiffres) {
                $q->where('prenom', 'like', '%' . $search . '%')
                  ->orWhere('nom', 'like', '%' . $search . '%');
                if ($chiffres !== '') {
                    $q->orWhere('num_tel', 'like', '%' . $chiffres . '%');
                }
            });
        }

        // Pagination
        $users = $query
            ->orderBy('nom')
            ->paginate(20);

        $teams=Team::all();

        $item_ventes =Item_ventes::all();

        // Envoi des données à la vue
        return view('telethon.dashboard', compact(
            'users',
            'item_ventes',
            'teams',
            'search',
            'selectedColor'
        ));
    }

    public function index(Request $request){


        $user = Auth::user();

        $players = User::withSum('pointsTelethon', 'nb_points')
            ->orderByDesc('points_telethon_sum_nb_points')->limit(5)
            ->get();
        $teams = Team::withSum('pointsTelethon', 'nb_points')
            ->orderByRaw('COALESCE(points_telethon_sum_nb_points, 0) DESC')
            ->get();

        if(!$user){
            return view('telethon.home',["teams"=>$teams,"players"=>$players]);
        }



        $admin_telethon = false;
        if($user->organizerWithinEntities()->where("uid","telethon")->first()){
            $admin_telethon = true;
        }

        $personalPoints = $user->pointsTelethon()->sum('nb_points');



        $personalRanking = User::withSum('pointsTelethon', 'nb_points')
            ->orderByDesc('points_telethon_sum_nb_points')
            ->get()
            ->search(fn ($u) => $u->uid === $user->uid);

        $personalRanking = $personalRanking !== false ? $personalRanking + 1 : '-';
        return view('telethon.home',["players"=>$players,"teams"=>$teams,"user"=>$user,"personalPoints"=>$personalPoints,"personalRanking"=>$personalRanking,"admin_telethon"=>$admin_telethon]);
    }


    public function tele(Request $request){
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

        $teams = Team::withSum('pointsTelethon', 'nb_points')
            ->orderByRaw('COALESCE(points_telethon_sum_nb_points, 0) DESC')
            ->get();

        $players = User::withSum('pointsTelethon', 'nb_points')
            ->orderByDesc('points_telethon_sum_nb_points')
            ->get();


        $somme = round(points_telethon::sum('nb_points')/100, 2);

        $goals_fait = Goal::where("somme","<=",$somme)->orderBy("somme",'desc')->limit(3)->get();
        $goals_non_fait = Goal::where("somme",">",$somme)->orderBy("somme",'asc')->limit(3)->get();

        return view('telethon.tele',["teams"=>$teams,"players"=>$players,"somme"=>$somme,"goals_fait"=>$goals_fait,"goals_non_fait"=>$goals_non_fait]);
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

       foreach(Donation::all() as $don){
        $don->delete();
       }
       // Ajouter les points
       Donation::create([
            "amount"=>$validated["somme"]
        ])->save();


       return back()
           ->with('success',"");
   }
   public function addPoints(Request $request, User $user){
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

       // Validation
       $validated = $request->validate([
           'points' => ['required', 'integer'],
       ]);

       // Ajouter les points
        points_telethon::create([
            "user_uid"=>$user->uid,
            "nb_points"=>$validated['points'],
            "justificatif"=>""
        ])->save();


       return back()
           ->with('success', $validated['points'] . ' point(s) ajouté(s) à ' . $user->prenom . ' ' . $user->nom . '.');
   }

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

   public function editUser(Request $request, User $user)
   {
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

        $teams = Team::all();

        // Recherche et filtre du dashboard, pour y revenir au même endroit
        $retour = array_filter($request->only(['search', 'couleur_equipe', 'page']));

        return view('telethon.edit_user', compact('user', 'teams', 'retour'));
   }

   public function updateUser(Request $request, User $user)
   {
        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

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
       $user->save();

       $retour = array_filter($request->only(['search', 'couleur_equipe', 'page']));

       return redirect()
           ->route('telethon.dashboard', $retour)
           ->with('success', $user->prenom . ' ' . $user->nom . ' a été modifié(e).');
   }

   public function destroy_user(User $user)
   {

        $user2 = Auth::user();

        if(!$user2) abort(403);

        $admin_telethon = $user2->organizerWithinEntities()->where("uid","telethon")->firstOrFail();

       $userName = $user->prenom . ' ' . $user->nom;

       $user->delete();

       return redirect()
           ->route('telethon.dashboard')
           ->with('success', 'L\'utilisateur ' . $userName . ' a été supprimé.');
   }
}
