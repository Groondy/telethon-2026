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
