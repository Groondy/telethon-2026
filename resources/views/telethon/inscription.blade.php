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
                     mais ni vérifiées ni enregistrées côté serveur ;
                     elles sont obligatoires dans le formulaire (attribut required). Remplacer les exemples ci-dessous. --}}
                <h2>Quelques questions</h2>

                <div class="groupe card">
                    <label class="input_groupe">
                        <p class="titre">* Exemple : quel est ton dessert préféré ?</p>
                        <select name="q1" class="input" required>
                            <option value="">Choisir une réponse</option>
                            @foreach (['Les crêpes', 'Les gaufres', 'Les bonbons'] as $reponse)
                                <option @selected(old('q1') === $reponse)>{{ $reponse }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="input_groupe">
                        <p class="titre">* Exemple : plutôt sport ou jeux de société ?</p>
                        <select name="q2" class="input" required>
                            <option value="">Choisir une réponse</option>
                            @foreach (['Sport', 'Jeux de société', 'Les deux !'] as $reponse)
                                <option @selected(old('q2') === $reponse)>{{ $reponse }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label class="input_groupe">
                        <p class="titre">* Exemple : un mot pour décrire ton énergie du jour ?</p>
                        <input type="text" name="q3" class="input" required maxlength="255" value="{{ old('q3') }}" />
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

                <span class="note-obligatoire">* Les champs marqués d'une astérisque sont obligatoires</span>

                <button type="submit" class="bouton primaire" style="float:right;">
                    <span>DÉCOUVRIR MON ÉQUIPE</span>
                </button>

            </form>

        </section>
    </main>

@endsection
