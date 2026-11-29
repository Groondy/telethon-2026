@extends('layouts.app')

@section('title', 'Tableau de bord Administrateur')

@pushonce('styles')
    @vite(['resources/css/telethon_admin.scss','resources/css/formulaire.scss'])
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

            <a href="/telethon/tele" class="btn btn-primary">
                Affichage Télé
            </a>

        </div>

    </div>


    {{-- Carte principale --}}
    <div class="dashboard-card">

        {{-- Recherche et filtre --}}
        <form action="{{ route('telethon.dashboard') }}" method="GET">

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
                                {{ request('couleur_equipe') == $team->couleur ? 'selected' : '' }}
                            >
                                {{ $team->label ?? ''}}
                            </option>

                        @endforeach

                    </select>

                </div>

            </div>


            {{-- En-tête du tableau --}}
            <div class="table-header">

                <h2>Liste des utilisateurs</h2>

            </div>


            {{-- Boutons de recherche --}}
            <div class="d-flex gap-2 mb-3">

                <button type="submit" class="btn btn-primary">
                    Rechercher
                </button>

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


        {{-- Tableau --}}
        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Prénom</th>
                        <th>Nom</th>
                        <th>Équipe</th>
                        <th>Points</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($users as $user)

                        <tr>

                            <td>{{ $user->uid }}</td>

                            <td>{{ $user->prenom }}</td>

                            <td>{{ $user->nom }}</td>

                            <td>
                                {{ $user->team->label ?? "" }}
                            </td>

                            <td>{{ $user->points_telethon_sum_nb_points }}</td>

                            <td class="actions-cell">

                                <div class="d-flex justify-content-end gap-2 flex-wrap">

                                    {{-- Actions désactivées pour le moment --}}


                                    {{-- Modifier utilisateur :

                                    <a
                                        href="{{ route('users.edit', $user->uid) }}"
                                        class="btn btn-sm btn-warning"
                                    >
                                        Modifier
                                    </a>- --}}

                                    Ajouter des points :

                                    <form
                                        action="{{ route('users.addPoints', $user->uid) }}"
                                        method="POST"
                                        class="d-flex gap-1"
                                    >
                                        @csrf

                                        <input
                                            type="number"
                                            name="points"
                                            class="form-control form-control-sm"
                                            placeholder="Points"
                                            required
                                            style="width: 90px;color: black"

                                        >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-success"
                                        >
                                            Ajouter
                                        </button>

                                    </form>


                                    @foreach($item_ventes as $iv)
                                        <form
                                        action="{{ route('users.addPoints', $user->uid) }}"
                                        method="POST"
                                        class="d-flex gap-1"
                                    >
                                        @csrf

                                        <input
                                            type="number"
                                            name="points"
                                            class="form-control form-control-sm"
                                            placeholder="Points"
                                            required
                                            style="width: 90px; display: none;"
                                            value="{{ $iv->value }}"
                                            >

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-success"
                                        >
                                            {{ $iv->label }}
                                        </button>

                                    </form>
                                    @endforeach

                                    {{--Supprimer utilisateur :

                                    <form
                                        action="{{ route('users.destroy', $user->uid) }}"
                                        method="POST"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button
                                            type="submit"
                                            class="btn btn-sm btn-danger"
                                        >
                                            Supprimer
                                        </button>
                                    </form>--}}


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



</div>

@endsection
