<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Formulaire</title>


    @vite(['resources/css/default.scss',
    'resources/css/importants/layout-without-sidebar.scss',
    'resources/css/components/select-popup.scss',
    'resources/css/formulaire.scss',
    'resources/css/components/pwa-popup.scss'])
</head>
<body>


    <main id="main-content">
        <section>

            <h1>Formulaire de satisfaction</h1>

            <p class="explication">
                Merci de prendre quelques minutes pour répondre à ce formulaire.
            </p>

            <form action="/" method="">
                @csrf

                @if ($errors->any())
                    <div class="erreurs">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="groupe card">
                    <label class="input_groupe">
                        <p class="titre">
                            * Quel est votre niveau de satisfaction ?
                        </p>

                        <p class="description">
                            Sélectionnez la réponse qui correspond à votre avis.
                        </p>

                        <select name="satisfaction" class="input" required>
                            <option value="">Choisir une réponse</option>

                            <option value="Très satisfait"
                                @selected(old('satisfaction') == 'Très satisfait')>
                                Très satisfait
                            </option>

                            <option value="Satisfait"
                                @selected(old('satisfaction') == 'Satisfait')>
                                Satisfait
                            </option>

                            <option value="Moyen"
                                @selected(old('satisfaction') == 'Moyen')>
                                Moyen
                            </option>

                            <option value="Insatisfait"
                                @selected(old('satisfaction') == 'Insatisfait')>
                                Insatisfait
                            </option>

                            <option value="Très insatisfait"
                                @selected(old('satisfaction') == 'Très insatisfait')>
                                Très insatisfait
                            </option>
                        </select>
                    </label>


                    <label class="input_groupe">
                        <p class="titre">
                            * Quel est votre niveau de satisfaction ?
                        </p>

                        <p class="description">
                            Sélectionnez la réponse qui correspond à votre avis.
                        </p>

                        <select name="satisfaction" class="input" required>
                            <option value="">Choisir une réponse</option>

                            <option value="Très satisfait"
                                @selected(old('satisfaction') == 'Très satisfait')>
                                Très satisfait
                            </option>

                            <option value="Satisfait"
                                @selected(old('satisfaction') == 'Satisfait')>
                                Satisfait
                            </option>

                            <option value="Moyen"
                                @selected(old('satisfaction') == 'Moyen')>
                                Moyen
                            </option>

                            <option value="Insatisfait"
                                @selected(old('satisfaction') == 'Insatisfait')>
                                Insatisfait
                            </option>

                            <option value="Très insatisfait"
                                @selected(old('satisfaction') == 'Très insatisfait')>
                                Très insatisfait
                            </option>
                        </select>
                    </label>

                </div>

                <span>
                    * Les champs marqués d'une astérisque sont obligatoires
                </span>

                <button
                    type="submit"
                    class="bouton primaire ombre_petite"
                    style="float:right;"
                >
                    <span>ENVOYER</span>
                </button>

            </form>

        </section>
    </main>


</body>
</html>
