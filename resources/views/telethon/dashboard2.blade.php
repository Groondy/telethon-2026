@extends('layouts.app')

@section('titre', 'Membres')

@pushonce('styles')
    @vite([
        'resources/css/jstable.scss',
        'resources/css/formulaire.scss',
        'resources/css/documentation-popup.scss',
        'resources/css/membre/index_admin.scss',
    ])
@endpushonce

@section('content')

    <main id="main-content">
        <section>
            <h1><span class="icon-security-safe" title="page accessible aux administrateurs"></span> Gestion du Téléthon</h1>

		    <div>
                <a href="{{ route("accueil") }}" class="bouton tertiaire">Accueil</a>
                <a href="/telethon/tele" class="bouton tertiaire">Tele</a>
            </div>



            <div class="section-content">
                <h2>Donnation :</h2>
                <form method="POST" action="">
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
            </div>


            <div class="section-content">
                <h2>Ajouter des points :</h2>
                <form method="POST" action="{{ " " }}">
                    @csrf
                    <div class="groupe card">
                        <label class="input_groupe">
                            <p class="titre">Nom de la personne:</p>
                            <p class="description">Rentrer le nom de la personne.</p>
                            <input id="user_name" type="text" name="user_name" required class="input"
                                value="{{ old('user_name') ?? '' }}" list="users-list" autocomplete="off" />
                            <input id="user_uid" type="text" name="user_uid" required class="input"
                                value="{{ old('user_uid') ?? '' }}" autocomplete="off" style="display: none"/>
                            <datalist id="users-list">
                                @foreach($listUsers as $user)
                                    <option value="{{ $user->prenom }} {{ $user->nom }}" data-uid="{{ $user->uid }}">
                                        {{ $user->prenom . " " . $user->nom}}</option>
                                @endforeach
                            </datalist>
                        </label>

                        <label class="input_groupe">
                            <p class="titre">* Type :</p>
                            <select name="type" class="input" spellcheck="false" required select="">
                                @foreach ($item_ventes as $case)
                                    <option value="{{ $case->id }}">{{  $case->label }} ({{  $case->prix }} €)</option>
                                @endforeach
                                <option value="autre">Autre</option>
                            </select>
                        </label>

                        <label class="input_groupe">
                            <p class="titre">Nombre de point:</p>
                            <input type="number" name="points" required class="input"
                                value="{{ old('points') ?? '' }}" autocomplete="off" />
                        </label>
                        <div style="display:flex;justify-content: flex-end;">
                            <button type="submit" class="bouton primaire valider_role">VALIDER</button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </main>


    <script>
        // Affichage des droits du rôle
        var roles = []
        var roleInput = document.getElementById('role-input');
        var droitDuRole = document.getElementById('droits-role');


        document.getElementById('user_name').addEventListener('input', function () {
            const value = this.value;
            const options = document.querySelectorAll('#users-list option');
            const uidInput = document.getElementById('user_uid');

            uidInput.value = '';

            options.forEach(option => {
                if (option.value === value) {
                    uidInput.value = option.dataset.uid;
                }
            });
        });

        roleInput.addEventListener('change', (event) => {
            var id = roleInput.value - 1;

            var text =
                `${roles[id].gerer_post == 1 ? 'les posts, ' : ''}${roles[id].gerer_evenement == 1 ? 'les évènements, ' : ''}${roles[id].gerer_entite == 1 ? 'l\'entite, ' : ''}${roles[id].gerer_membre == 1 ? 'les membres, ' : ''}${roles[id].gerer_reseau == 1 ? 'les réseaux sociaux, ' : ''}`
            console.log(roles[id].gerer_evenement == 1)
            droitDuRole.innerText = (text.length > 0 ? "Peut gérer " : '') + text.slice(0, -2) //remove last comma
        })


        // Bouton suppresion
        function demander_suppression_membre(membre) {
            document.getElementById("gerer").innerHTML = `
            <form method="POST" action="{{ "" }}">
                @csrf
                <input name="user_uid" value="${membre.getAttribute('user_uid')}" style="display:none">
                <input name="role_uid" value="${membre.getAttribute('role_uid')}" style="display:none">
                <input name="type" value="supp" style="display:none">
                <button type="submit" class="bouton ombre_petite administrateur" style="margin:15px;">Valider</button>
            </form>`;
            document.getElementById("message").innerText = " Voulez-vous vraiment retirer le rôle « " + membre.getAttribute('role_name') + " » à " + membre.getAttribute('user_name') + " ?";

            document.getElementById("info").classList.add("visible");
        }

        function retour(){
            document.getElementById("info").classList.remove("visible");
        }
    </script>
@endsection
