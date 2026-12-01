@extends('layouts.telethon')

@section('titre', 'Modifier ' . $user->prenom . ' ' . $user->nom)

@section('content')

    <main id="main-content">
        <section>
            <h1>Modifier une personne</h1>

            <p class="explication">
                {{ $user->prenom }} {{ $user->nom }} — {{ $user->email }}
            </p>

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

            <p style="margin-top: 2rem;">
                <a href="{{ route('telethon.dashboard', $retour) }}" class="couleur">
                    ← Annuler et revenir au tableau de bord
                </a>
            </p>
        </section>
    </main>

@endsection
