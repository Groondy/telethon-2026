@extends('layouts.telethon')

@section('titre', 'Tableau de bord Administrateur')

@pushonce('styles')
    @vite(['resources/css/telethon_admin.scss'])
@endpushonce

@section('content')

<div class="dashboard-page">

    {{-- En-tête --}}
    <div class="dashboard-header">

        <h1>Tableau de bord Administrateur</h1>

        <div class="user-actions">

            <a href="/" class="btn btn-secondary">
                Accueil
            </a>

            <a href="{{ route('telethon.historique') }}" class="btn btn-secondary">
                Historique
            </a>

            @if(config('telethon.tele_cle'))
                <a href="{{ url('/telethon/tele') }}?cle={{ urlencode(config('telethon.tele_cle')) }}" class="btn btn-primary" target="_blank">
                    Affichage Télé
                </a>
            @else
                <span class="btn btn-secondary" title="Renseigner TELETHON_TELE_CLE dans .env">Affichage Télé (clé non configurée)</span>
            @endif

        </div>

    </div>


    {{-- Carte principale --}}
    <div class="dashboard-card">

        {{-- Recherche et filtre : mis à jour sans recharger la page (script en bas) --}}
        <form action="{{ route('telethon.dashboard') }}" method="GET" id="recherche-form">

            <div class="filters-section">

                {{-- Recherche --}}
                <div class="form-group">

                    <label for="search">
                        Rechercher un utilisateur :
                    </label>

                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="form-control"
                        placeholder="Nom, prénom..."
                        value="{{ request('search') }}"
                    >

                </div>

                {{-- Filtre équipe --}}
                <div class="form-group">

                    <label for="couleur_equipe">
                        Filtrer par équipe :
                    </label>

                    <select
                        name="couleur_equipe"
                        id="couleur_equipe"
                        class="form-control"
                    >

                        <option value="">Toutes</option>

                        @foreach($teams as $team)

                            <option
                                value="{{ $team->uid }}"
                                {{ request('couleur_equipe') == $team->uid ? 'selected' : '' }}
                            >
                                {{ $team->label ?? ''}}
                            </option>

                        @endforeach

                    </select>

                </div>

            </div>


            {{-- En-tête du tableau --}}
            <div class="table-header">

                <h2>Liste des participants</h2>

                <button type="button" class="btn btn-primary" id="ouvrir-ajout">
                    Ajouter un membre
                </button>

            </div>


            {{-- Bouton de réinitialisation --}}
            <div class="d-flex gap-2 mb-3">

                <a
                    href="{{ route('telethon.dashboard') }}"
                    class="btn btn-secondary"
                >
                    Réinitialiser
                </a>

            </div>

        </form>


        {{-- Messages --}}
        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        @if($errors->suppression->any())
            <div class="alert alert-danger">
                {{ $errors->suppression->first() }} Aucun participant n'a été supprimé.
            </div>
        @endif

        {{-- Résultats (tableau + pagination) : zone remplacée par la recherche dynamique --}}
        <div id="resultats">

        {{-- Tableau --}}
        <div class="table-container">

            <table class="table-participants">

                <thead>
                    <tr>
                        <th>Prénom</th>
                        <th>Nom</th>
                        <th>Contact</th>
                        <th>Équipe</th>
                        <th>Points</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($users as $user)

                        <tr>

                            <td>{{ $user->prenom }}@if($user->compte_special) <span class="badge-special">Compte spécial</span>@endif</td>

                            <td>{{ $user->nom }}</td>

                            <td>{{ $user->contact }}</td>

                            <td>
                                {{ $user->team->label ?? "" }}
                            </td>

                            <td>{{ $user->points_telethon_sum_nb_points }}</td>

                            <td class="actions-cell">

                                <div class="d-flex justify-content-end gap-2 flex-wrap">

                                    <a
                                        href="{{ route('users.edit', [$user->uid] + request()->only(['search', 'couleur_equipe', 'page'])) }}"
                                        class="btn btn-sm btn-warning"
                                    >
                                        Modifier
                                    </a>

                                    {{-- Actions désactivées pour le moment --}}


                                    {{-- Modifier utilisateur :

                                    <a
                                        href="{{ route('users.edit', $user->uid) }}"
                                        class="btn btn-sm btn-warning"
                                    >
                                        Modifier
                                    </a>- --}}

                                    {{-- Ouvre le cadre "Ajouter des points" (en bas de page) pour cette personne --}}
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-success open-points"
                                        data-points-url="{{ route('users.addPoints', $user->uid) }}"
                                        data-nom="{{ $user->prenom }} {{ $user->nom }}"
                                    >
                                        Ajouter des points
                                    </button>

                                    {{-- Ouvre le cadre de suppression (deux confirmations, script plus bas) ; jamais pour un compte spécial --}}
                                    @unless($user->compte_special)
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-danger open-suppression"
                                        data-suppression-url="{{ route('users.destroy', $user->uid) }}"
                                        data-nom="{{ $user->prenom }} {{ $user->nom }}"
                                        data-points="{{ (int) $user->points_telethon_sum_nb_points }}"
                                    >
                                        Supprimer
                                    </button>
                                    @endunless


                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="text-center py-4">

                                @if(request('search') || request('couleur_equipe'))
                                    Aucun utilisateur ne correspond à vos critères.
                                @else
                                    Aucun utilisateur n'a été créé pour le moment.
                                @endif

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- Pagination --}}
        <div class="pagination-section">

            <div class="pagination-info">
                Affichage de {{ $users->count() }}
                utilisateur(s) sur {{ $users->total() }}.
            </div>

            <div>
                {{ $users->appends(request()->query())->links() }}
            </div>

        </div>

        </div>{{-- fin #resultats --}}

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
                <input type="text" name="titre" class="form-control" placeholder="Titre (ex. Saut dans la Scarpe)"
                    required maxlength="100" value="{{ old('titre') }}">
                <input type="number" name="somme" class="form-control" placeholder="Montant en €"
                    required min="1" step="1" value="{{ old('somme') }}">
                <button type="submit" class="btn btn-success">Ajouter</button>
            </form>

            @if($goals->isEmpty())
                <p class="objectifs-vide">Aucun objectif pour l'instant.</p>
            @else
                <div class="table-container">
                    <table class="table-objectifs">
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

        {{-- Articles vendus et activités : boutons du cadre « Ajouter des points ».
             Une seule case selon le type : prix en € pour un article (points = prix × 100), points pour une activité.
             Les modifier ou les supprimer ne change pas les points déjà gagnés. --}}
        <section id="articles" class="objectifs-section articles-section">

            <div class="table-header">
                <h2>Articles et activités</h2>
            </div>

            <p class="articles-aide">Article : indiquez son prix, il rapporte 100 points par euro. Activité : indiquez ses points (pas d'argent).
                Modifier ou supprimer un article ne change pas les points ni l'argent déjà gagnés.</p>

            @if($errors->articles->any())
                <div class="alert alert-danger">
                    @foreach($errors->articles->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('articles.store') }}" class="objectif-ajout">
                @csrf
                <input type="text" name="nom" class="form-control" placeholder="Nom (ex. Affiche)"
                    required maxlength="50" value="{{ old('nom') }}">
                <select name="type" class="form-control article-type" aria-label="Type">
                    <option value="article">Article (€)</option>
                    <option value="activite" @selected(old('type') === 'activite')>Activité (points)</option>
                </select>
                <input type="number" name="valeur" class="form-control article-valeur"
                    required value="{{ old('valeur') }}">
                <button type="submit" class="btn btn-success">Ajouter</button>
            </form>

            @if($item_ventes->isEmpty())
                <p class="objectifs-vide">Aucun article pour l'instant.</p>
            @else
                <div class="table-container">
                    <table class="table-objectifs">
                        <thead>
                            <tr><th>Nom</th><th>Type</th><th>Prix ou points</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            @foreach($item_ventes as $article)
                                <tr>
                                    <td>
                                        <input type="text" name="nom" form="article-{{ $article->uid }}" class="form-control"
                                            required maxlength="50" value="{{ $article->label }}" aria-label="Nom">
                                    </td>
                                    @php($activite = (float) $article->prix <= 0)
                                    <td>
                                        <select name="type" form="article-{{ $article->uid }}" class="form-control article-type" aria-label="Type">
                                            <option value="article">Article (€)</option>
                                            <option value="activite" @selected($activite)>Activité (points)</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="valeur" form="article-{{ $article->uid }}" class="form-control article-valeur"
                                            required value="{{ $activite ? $article->value : $article->prix }}">
                                    </td>
                                    <td class="objectif-actions">
                                        <form id="article-{{ $article->uid }}" method="POST" action="{{ route('articles.update', $article) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                                        </form>
                                        <form method="POST" action="{{ route('articles.destroy', $article) }}"
                                            onsubmit="return confirm('Supprimer cet article ? Les points déjà gagnés ne changent pas.')">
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


            {{--<div class="section-content">
                <h2>Donnation :</h2>
                <form method="POST" action="/telethon/don">
                    @csrf
                    <div class="groupe card">
                        <label class="input_groupe">
                            <p class="titre">Somme:</p>
                            <input type="number" name="somme" required class="input"
                                value="{{ old('somme') ?? '' }}" autocomplete="off" />
                        </label>
                        <div style="display:flex;justify-content: flex-end;">
                            <button type="submit" class="bouton primaire valider_role">VALIDER</button>
                        </div>
                    </div>
                </form>
            </div>--}}
    </div>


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
                Contact
                <input type="text" name="contact" required maxlength="255" placeholder="Téléphone, e-mail…" value="{{ old('contact') }}">
            </label>
            <p class="ajout-note">L'équipe est choisie automatiquement parmi les moins remplies.</p>
            <button type="submit" class="btn btn-sm btn-success">Ajouter</button>
        </form>

      </div>
    </dialog>

    {{-- Cadre "Ajouter des points" : un seul pour toute la page.
         Le bouton de chaque ligne y met le nom de la personne et l'adresse d'envoi (script plus bas). --}}
    <dialog id="points-dialog" class="points-dialog" aria-labelledby="points-dialog-titre">
      <div class="points-dialog-contenu">

        <div class="points-dialog-header">
            <h2 id="points-dialog-titre">Ajouter des points à <span class="points-dialog-nom"></span></h2>
            <button type="button" class="points-dialog-close" aria-label="Fermer">✕</button>
        </div>

        {{-- Ajout manuel --}}
        <form method="POST" class="points-form points-manuel">
            @csrf
            <label for="points-manuel">Points :</label>
            <input type="number" name="points" id="points-manuel" placeholder="Ex : 200" required>
            {{-- Décochée = activité ou bonus : des points sans argent --}}
            <label class="points-payant">
                <input type="checkbox" name="payant" value="1">
                Payé (100 points = 1 €)
            </label>
            <button type="submit" class="btn btn-sm btn-success">Ajouter</button>
        </form>

        {{-- Articles : un clic ajoute directement leurs points. Prix à 0 = activité (points sans argent) --}}
        @if($item_ventes->isNotEmpty())
            <p class="points-dialog-sous-titre">Ou choisir un article ou une activité :</p>

            <div class="points-items">
                @foreach($item_ventes as $iv)
                    <form method="POST" class="points-form">
                        @csrf
                        <input type="hidden" name="item" value="{{ $iv->uid }}">
                        <button type="submit" class="points-item{{ (float) $iv->prix > 0 ? '' : ' points-item-activite' }}">
                            <strong>{{ $iv->label }}</strong>
                            <span>{{ $iv->value }} pts</span>
                            <span>{{ (float) $iv->prix > 0 ? number_format((float) $iv->prix, fmod((float) $iv->prix, 1) == 0 ? 0 : 2, ',', ' ') . ' €' : 'Activité' }}</span>
                        </button>
                    </form>
                @endforeach
            </div>
        @endif

      </div>
    </dialog>

    {{-- Cadre "Supprimer un participant" : étape 1 = avertissement, étape 2 = taper SUPPRIMER.
         Le serveur revérifie le mot ; en cas de refus, un message s'affiche en haut de page. --}}
    <dialog id="suppression-dialog" class="points-dialog" aria-labelledby="suppression-dialog-titre">
      <div class="points-dialog-contenu">

        <div class="points-dialog-header">
            <h2 id="suppression-dialog-titre">Supprimer <span class="suppression-nom"></span> ?</h2>
            <button type="button" class="points-dialog-close" aria-label="Fermer">✕</button>
        </div>

        <div class="suppression-etape-1">
            <p class="suppression-texte">
                Le participant et ses <strong class="suppression-points"></strong> points seront
                <strong>définitivement effacés</strong>. Les classements de son équipe baisseront d'autant.
                Cette action est irréversible.
            </p>
            <div class="suppression-boutons">
                <button type="button" class="btn btn-sm btn-secondary suppression-annuler">Annuler</button>
                <button type="button" class="btn btn-sm btn-danger suppression-continuer">Continuer</button>
            </div>
        </div>

        <form method="POST" class="suppression-etape-2 ajout-form" hidden>
            @csrf
            @method('DELETE')
            <label>
                Pour confirmer, tapez SUPPRIMER
                <input type="text" name="confirmation" autocomplete="off" autocapitalize="characters" required>
            </label>
            <div class="suppression-boutons">
                <button type="button" class="btn btn-sm btn-secondary suppression-annuler">Annuler</button>
                <button type="submit" class="btn btn-sm btn-danger suppression-valider" disabled>Supprimer définitivement</button>
            </div>
        </form>

      </div>
    </dialog>

</div>

@push('end-scripts')
<script>
    (function () {
        // ---------- Cadre "Ajouter des points" ----------
        const dialog = document.getElementById('points-dialog');

        // Écoute au niveau du document : marche aussi pour les lignes remplacées par la recherche
        document.addEventListener('click', function (e) {
            const bouton = e.target.closest('.open-points');
            if (!bouton) return;

            dialog.querySelector('.points-dialog-nom').textContent = bouton.dataset.nom;
            dialog.querySelectorAll('.points-form').forEach(function (form) {
                form.action = bouton.dataset.pointsUrl;
            });
            dialog.querySelector('.points-manuel').reset();
            dialog.showModal();
        });

        // ---------- Articles : la case unique devient « Prix en € » ou « Points » selon le type ----------
        function majValeur(select) {
            const valeur = select.closest('form, tr').querySelector('.article-valeur');
            const activite = select.value === 'activite';
            valeur.placeholder = activite ? 'Points' : 'Prix en €';
            valeur.setAttribute('aria-label', valeur.placeholder);
            valeur.step = activite ? '1' : '0.01';
            valeur.min = activite ? '1' : '0.01';
        }
        document.querySelectorAll('.article-type').forEach(function (select) {
            majValeur(select);
            select.addEventListener('change', function () { majValeur(select); });
        });

        // ---------- Recherche dynamique ----------
        const form = document.getElementById('recherche-form');
        const resultats = document.getElementById('resultats');
        let minuteur = null;
        let derniereRequete = 0;

        // Adresse de la recherche en cours (on repart page 1 quand la recherche change)
        function urlRecherche() {
            const params = new URLSearchParams(new FormData(form));
            [...params.keys()].forEach(function (cle) {
                if (!params.get(cle)) params.delete(cle); // URL propre : pas de "search=" vide
            });
            return form.action + (params.toString() ? '?' + params : '');
        }

        function mettreAJour() {
            charger(urlRecherche());
        }

        // Charge une adresse du dashboard en arrière-plan et remplace seulement #resultats
        function charger(url, defiler) {
            const numero = ++derniereRequete;

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (reponse) {
                    if (!reponse.ok) throw new Error(reponse.status);
                    return reponse.text();
                })
                .then(function (html) {
                    if (numero !== derniereRequete) return; // une recherche plus récente est partie entre-temps
                    const nouvelle = new DOMParser().parseFromString(html, 'text/html').getElementById('resultats');
                    if (!nouvelle) return;
                    resultats.innerHTML = nouvelle.innerHTML;
                    history.replaceState(null, '', url); // rechargement ou retour = même recherche et même page
                    if (defiler && resultats.getBoundingClientRect().top < 0) {
                        resultats.scrollIntoView({ behavior: 'smooth' }); // nouvelle page : revenir en haut du tableau
                    }
                })
                .catch(function () {
                    window.location.href = url; // en cas de souci réseau, chargement classique de la page
                });
        }

        // Pagination dynamique : les liens de page sont chargés sans recharger la page
        resultats.addEventListener('click', function (e) {
            const lien = e.target.closest('.pagination-section a[href]');
            if (!lien || e.ctrlKey || e.metaKey || e.shiftKey) return; // Ctrl+clic = nouvel onglet, comme d'habitude
            e.preventDefault();
            clearTimeout(minuteur);
            charger(lien.href, true);
        });

        form.addEventListener('input', function (e) {
            if (e.target.name !== 'search') return;
            clearTimeout(minuteur);
            minuteur = setTimeout(mettreAJour, 300);
        });

        form.addEventListener('change', function (e) {
            if (e.target.name === 'couleur_equipe') {
                clearTimeout(minuteur);
                mettreAJour();
            }
        });

        // Touche Entrée : recherche immédiate, sans recharger
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            clearTimeout(minuteur);
            mettreAJour();
        });

        // ---------- Cadre "Ajouter un membre" ----------
        const dialogAjout = document.getElementById('ajout-dialog');

        document.getElementById('ouvrir-ajout').addEventListener('click', function () {
            dialogAjout.showModal();
        });

        if (dialogAjout.dataset.ouvrir) {
            dialogAjout.showModal(); // ajout refusé : on rouvre avec les erreurs et la saisie
        }

        // ---------- Cadre "Supprimer un participant" ----------
        const dialogSuppr = document.getElementById('suppression-dialog');
        const etape1 = dialogSuppr.querySelector('.suppression-etape-1');
        const etape2 = dialogSuppr.querySelector('.suppression-etape-2');
        const saisie = etape2.querySelector('input[name="confirmation"]');
        const valider = etape2.querySelector('.suppression-valider');

        document.addEventListener('click', function (e) {
            const bouton = e.target.closest('.open-suppression');
            if (!bouton) return;

            dialogSuppr.querySelector('.suppression-nom').textContent = bouton.dataset.nom;
            dialogSuppr.querySelector('.suppression-points').textContent = bouton.dataset.points;
            etape2.action = bouton.dataset.suppressionUrl;
            etape2.reset();
            valider.disabled = true;
            etape1.hidden = false;
            etape2.hidden = true;
            dialogSuppr.showModal();
        });

        dialogSuppr.querySelector('.suppression-continuer').addEventListener('click', function () {
            etape1.hidden = true;
            etape2.hidden = false;
            saisie.focus();
        });

        // Le bouton final ne s'active qu'avec le mot exact
        saisie.addEventListener('input', function () {
            valider.disabled = saisie.value.trim().toUpperCase() !== 'SUPPRIMER';
        });

        // Le serveur attend SUPPRIMER en majuscules : on normalise avant l'envoi
        etape2.addEventListener('submit', function () {
            saisie.value = saisie.value.trim().toUpperCase();
        });

        dialogSuppr.querySelectorAll('.suppression-annuler').forEach(function (bouton) {
            bouton.addEventListener('click', function () {
                dialogSuppr.close();
            });
        });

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
    })();
</script>
@endpush

@endsection
