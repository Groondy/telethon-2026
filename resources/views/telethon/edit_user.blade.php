@extends('layouts.telethon')

@section('titre', 'Modifier ' . $user->prenom . ' ' . $user->nom)

@pushonce('styles')
    @vite(['resources/css/telethon_admin.scss'])
@endpushonce

@section('content')

    <main id="main-content">
        <section>
            <h1>Modifier une personne</h1>

            <p class="explication">
                {{ $user->prenom }} {{ $user->nom }} — {{ $user->email }}
            </p>

            @if ($user->compte_special)
            <p class="explication"><strong>Compte spécial</strong> : il ne peut être ni modifié ni supprimé. Ses points comptent pour la cagnotte{{ $user->team ? ' et pour l\'équipe ' . $user->team->label : '' }}, mais il n'apparaît pas dans le classement individuel.</p>
            @else
            <form method="POST" action="{{ route('users.update', $user->uid) }}">
                @csrf

                {{-- Pour revenir au dashboard avec la même recherche et le même filtre --}}
                @foreach($retour as $cle => $valeur)
                    <input type="hidden" name="{{ $cle }}" value="{{ $valeur }}">
                @endforeach

                @if ($errors->any())
                    <div class="erreurs">
                        @foreach ($errors->all() as $error)
                            <div>{{ ucfirst($error) }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="groupe card">
                    <label class="input_groupe">
                        <p class="titre">* Prénom :</p>
                        <input type="text" name="prenom" class="input" required maxlength="255"
                            value="{{ old('prenom', $user->prenom) }}" />
                    </label>

                    <label class="input_groupe">
                        <p class="titre">* Nom :</p>
                        <input type="text" name="nom" class="input" required maxlength="255"
                            value="{{ old('nom', $user->nom) }}" />
                    </label>

                    <label class="input_groupe">
                        <p class="titre">Contact :</p>
                        <input type="text" name="contact" class="input" maxlength="255" placeholder="Téléphone, e-mail…"
                            value="{{ old('contact', $user->contact) }}" />
                    </label>

                    <label class="input_groupe">
                        <p class="titre">Équipe :</p>
                        <select name="team_uid" class="input">
                            <option value="">Aucune équipe</option>
                            @foreach($teams as $team)
                                <option value="{{ $team->uid }}" @selected(old('team_uid', $user->team_uid) == $team->uid)>
                                    {{ $team->label }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <span class="note-obligatoire">* Les champs marqués d'une astérisque sont obligatoires</span>

                <button type="submit" class="bouton primaire" style="float:right;">
                    <span>ENREGISTRER</span>
                </button>
            </form>
            @endif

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

            <p style="margin-top: 2rem;">
                <a href="{{ route('telethon.dashboard', $retour) }}" class="couleur">
                    ← Annuler et revenir au tableau de bord
                </a>
            </p>
        </section>
    </main>

@endsection
