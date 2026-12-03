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
                    <p class="titre">* Comment te contacter ?</p>
                    <p class="description">Un numéro de téléphone ou une adresse e-mail, par exemple</p>
                    <input type="text" name="contact" class="input" required maxlength="255"
                        placeholder="06 12 34 56 78 ou prenom.nom@mail.fr" value="{{ old('contact') }}" />
                </label>
            </div>

            {{-- ========== QUESTIONS À ÉCRIRE ==========
                     Questions « pour l'ambiance » : leurs réponses (q1, q2, q3...) sont envoyées
                     mais ni vérifiées ni enregistrées côté serveur ;
                     elles sont obligatoires dans le formulaire (attribut required). Remplacer les exemples ci-dessous. --}}
            <h2>Quelques questions</h2>

            <div class="groupe card">
                <label class="input_groupe">
                    <p class="titre">* Que préférerais tu manger ?</p>
                    <select name="q1" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Un escargot', 'Une grenouille', 'Des criquets', 'Un oeuf de 100 ans'] as $reponse)
                        <option @selected(old('q1')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="input_groupe">
                    <p class="titre">* Tu préfères quelle chaîne ?</p>
                    <select name="q2" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['TF1', 'M6', 'CNews', 'Arte'] as $reponse)
                        <option @selected(old('q2')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Si tu étais obligé(e), tu participerais à quelle émission ?</p>
                    <select name="q3" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Koh Lanta', 'Fort Boyard', 'Pékin Express', 'Les Marseillais'] as $reponse)
                        <option @selected(old('q3')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Tu préfères ?</p>
                    <select name="q4" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Serpent cru', 'Sandwich de pied'] as $reponse)
                        <option @selected(old('q4')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Tu es plus ?</p>
                    <select name="q5" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Aventure', 'Cuisine', 'Culture générale', 'Drama'] as $reponse)
                        <option @selected(old('q5')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Tu préfères ?</p>
                    <select name="q6" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Te faire engueuler par Philippe Etchebest', 'Te prendre un 0 de Chris Marques', 'Te faire interviewer par Élise Lucet (pour fraude fiscale)', 'Te prendre un tunnel de Stéphane Bern'] as $reponse)
                        <option @selected(old('q6')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Tu es plutôt ?</p>
                    <select name="q7" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Netflix', 'Amazon Prime', 'Youtube', 'Disney +'] as $reponse)
                        <option @selected(old('q7')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Plutôt ?</p>
                    <select name="q8" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Pop corn salé', 'Pop corn sucré'] as $reponse)
                        <option @selected(old('q8')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Selon toi, quelle est la taille de télé optimale ?</p>
                    <select name="q9" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['32 pouces', '43 pouces', '50 pouces', '65 pouces'] as $reponse)
                        <option @selected(old('q9')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* De quelle couleur est le chat blanc dans Garfield ?</p>
                    <select name="q10" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Jaune', 'Orange', 'Rouge', 'Bleu canard'] as $reponse)
                        <option @selected(old('q10')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="input_groupe">
                    <p class="titre">* Dans l'arc 2 de Ninjago, que dit Luffy à maître Chifou à la frame 2435 ?</p>
                    <select name="q11" class="input" required>
                        <option value="">Choisir une réponse</option>
                        @foreach (['Bonjour Gunther', 'Où est donc ornicar', '3 petits douaisiens', 'Bien vu Sherlock !', 'Gotham a besoin de moi', 'Roi bobbbb !'] as $reponse)
                        <option @selected(old('q11')===$reponse)>{{ $reponse }}</option>
                        @endforeach
                    </select>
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