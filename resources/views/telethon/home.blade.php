<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Téléthon 2026 – IMT Nord Europe</title>
    <meta name="description" content="Le comité Téléthon d'IMT Nord Europe se mobilise pour l'édition 2026 : une semaine de défis, de jeux et d'animations pour faire avancer la recherche. Inscris-toi !">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/telethon/favicon/icon-192.png">
    <link rel="apple-touch-icon" href="/images/telethon/favicon/apple-touch-icon.png">
    @vite(['resources/css/telethon.scss'])
</head>

<body style="margin: 0;">

    <div id="app">


        <div class="home">

            <!-- NAVBAR -->
            <header class="navbar">
                <a href="/" class="logo">
                    <img src="/images/telethon/logo.png" alt="Téléthon">
                    <span>ÉDITION<br>2026</span>
                </a>

                <nav>
                    <a href="#accueil">Accueil</a>
                    @if ($goals->isNotEmpty())
                    <a href="#objectifs">Sub goal</a>
                    @endif
                    <a href="#classement">Classement</a>
                    <a href="#evenements">Programme</a>
                    @if ($admin_telethon ?? "")
                    <a href="/telethon/dashboard">Admin</a>
                    @endif
                </nav>

                @if(Auth::check())
                <a href="/deconnexion" class="nav-button">Se Déconnecter</a>
                @else
                <a href="{{ route('inscription') }}" class="nav-button">Je m'inscris</a>
                @endif
            </header>

            <section class="hero" id="accueil">

                <div class="hero-content">
                    <span class="tag">★ ÉDITION TV THON ★</span>

                    <h1>
                        ENSEMBLE,<br>
                        ON FAIT<br>
                        <span>BOUGER</span><br>
                        LES CHOSES !
                    </h1>

                    <p>
                        Le Téléthon se mobilise !
                        Une semaine de défis, de jeux et d'animations
                        pour une seule mission : faire avancer la recherche.
                    </p>

                    <div class="hero-buttons">
                        <a href="{{ route('inscription') }}" class="btn-primary">
                            Je m'inscris →
                        </a>
                        <a href="#evenements" class="btn-secondary">
                            Découvrir le programme
                        </a>
                    </div>


                </div>

                <div class="hero-decoration">
                    <div class="sun"></div>
                    <div class="hero-circle">
                        <img src="/images/telethon/logo.png" alt="Logo Téléthon">
                    </div>
                    <div class="sticker">
                        <span>100%</span>
                        <small>SOLIDAIRE !</small>
                    </div>
                    <div class="star star-one">✦</div>
                    <div class="star star-two">✳</div>
                </div>

            </section>


            @php
            // 1234.5 → « 1 234,50 € », 150 → « 150 € »
            $euros = fn ($montant) => number_format($montant, fmod($montant, 1) == 0 ? 0 : 2, ',', ' ') . ' €';

            // Bandeau FLASH, comme sur l'écran télé : vrais chiffres puis slogans
            $leader = $teams->first();
            $flash = array_filter([
            $euros($totalEuros) . ' déjà collectés pour la recherche',
            $leader && $leader->points_telethon_sum_nb_points > 0
            ? $leader->label . ' en tête avec ' . $leader->points_telethon_sum_nb_points . ' pts' : null,
            $prochainObjectif
            ? 'Plus que ' . $euros($prochainObjectif->somme - $totalEuros) . ' avant : ' . $prochainObjectif->title : null,
            'Ensemble pour la recherche',
            'Chaque geste compte',
            ]);
            $flash = mb_strtoupper(implode(' ★ ', $flash)) . ' ★ ';
            @endphp

            <!-- BANDEAU FLASH (texte en double pour une boucle sans à-coup) -->
            <div class="flash">
                <span class="flash-label"><i></i>FLASH</span>
                <div class="flash-fenetre">
                    <div class="flash-piste" style="--duree: {{ max(20, round(mb_strlen($flash) / 5)) }}s">
                        <span>{{ $flash }}</span>
                        <span aria-hidden="true">{{ $flash }}</span>
                    </div>
                </div>
            </div>

            <!-- OBJECTIFS DE DONS -->
            @if ($goals->isNotEmpty())
            <section class="goals" id="objectifs">

                <div class="section-title">
                    <span class="section-tag">💰 SUB GOAL</span>
                    <h2>
                        CHAQUE EURO, <span>C'EST DES POINTS !</span>
                    </h2>

                </div>

                <div class="goals-container">

                    <div class="goals-total">
                        <span class="goals-label">Déjà collecté cette semaine</span>
                        <strong class="goals-amount">{{ $euros($totalEuros) }}</strong>

                        <div class="goals-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progression }}">
                            <div class="goals-bar-fill" style="width: {{ $progression }}%"></div>
                        </div>

                        <p class="goals-next">
                            @if ($prochainObjectif)
                            Plus que <strong>{{ $euros($prochainObjectif->somme - $totalEuros) }}</strong> avant : {{ $prochainObjectif->title }}
                            @else
                            🎉 Tous les objectifs sont atteints !
                            @endif
                        </p>
                    </div>

                    <div class="goals-side">
                        <ol class="goals-list" id="goals-list">
                            @foreach ($goals as $goal)
                            <li class="goal-item{{ $goal->somme <= $totalEuros ? ' reached' : '' }}">
                                <span class="goal-check" aria-hidden="true">{{ $goal->somme <= $totalEuros ? '✓' : '' }}</span>
                                <span class="goal-title">{{ $goal->title }}</span>
                                <span class="goal-sum">{{ $euros($goal->somme) }}</span>
                                @if ($goal->somme <= $totalEuros)
                                    <span class="visually-hidden">(atteint)</span>
                                    @endif
                            </li>
                            @endforeach
                        </ol>

                        {{-- Flèches ajoutées par le script en bas de page (sans JS : liste complète) --}}
                        <nav class="ranking-pages goals-pages" id="goals-pages" aria-label="Pages des objectifs" hidden>
                            <button type="button" class="ranking-arrow" data-sens="-1" aria-label="Objectifs précédents">‹</button>
                            <span></span>
                            <button type="button" class="ranking-arrow" data-sens="1" aria-label="Objectifs suivants">›</button>
                        </nav>
                    </div>

                </div>

            </section>
            @endif

            <!-- HERO -->

            <!-- CLASSEMENT DES ÉQUIPES -->
            <section class="leaderboard" id="classement">

                <div class="section-title">
                    <span class="section-tag">🏆 CLASSEMENT</span>
                    <h2>
                        QUI SERA <span>LE GRAND GAGNANT ?</span>
                    </h2>
                    <p>
                        Chaque don compte ! Découvre les scores des équipes
                        et suis ta progression.
                    </p>
                </div>

                <div class="leaderboard-container">

                    <div class="teams-ranking">

                        <div class="ranking-header">
                            <h3>🏆 Classement des équipes</h3>
                        </div>
                        @php $maxPoints = $teams->max('points_telethon_sum_nb_points') ?? 0; @endphp
                        @foreach ($teams as $index => $team)
                        <div class="team-ranking {{ $index === 0 ? 'first' : '' }}" @if ($team->couleur) style="--couleur-equipe: {{ $team->couleur }}"@endif>
                            <span class="rank-position">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </span>

                            <img src="/images/telethon/logo_{{ $team->uid }}.png"
                                alt="Logo {{ $team->label }}">

                            <div class="team-info">
                                <strong>{{ $team->label }}</strong>
                                {{-- Barre proportionnelle à l'équipe en tête, comme sur l'écran télé --}}
                                <div class="team-bar" aria-hidden="true">
                                    <div style="width: {{ $maxPoints > 0 ? round(100 * ($team->points_telethon_sum_nb_points ?? 0) / $maxPoints, 1) : 0 }}%"></div>
                                </div>
                            </div>
                            {{-- Désactivé : les participants ne se connectent pas (pas de « mon équipe »)
                            @auth
                            @if (auth()->user()->team_uid === $team->uid)
                            <span class="my-team-badge">★ MON ÉQUIPE</span>
                            @endif
                            @endauth
                            --}}

                            <span class="team-points">
                                {{ $team->points_telethon_sum_nb_points ?? 0 }}
                                <small>PTS</small>
                            </span>
                        </div>
                        @endforeach

                    </div>


                    <div class="teams-ranking" style="margin-top:60px">

                        <div class="ranking-header">
                            <h3>🏆 Classement individuel</h3>
                        </div>

                        <form id="recherche-classement" class="ranking-search" action="{{ route('accueil') }}#classement" method="get" role="search">
                            <input type="search" name="recherche" value="{{ $recherche }}"
                                placeholder="Rechercher un prénom ou un nom…" aria-label="Rechercher dans le classement individuel"
                                autocomplete="off">
                            <select name="equipe" aria-label="Filtrer le classement individuel par équipe">
                                <option value="">Toutes les équipes</option>
                                @foreach ($teams->sortBy('label') as $team)
                                <option value="{{ $team->uid }}" @selected($equipe === $team->uid)>{{ $team->label }}</option>
                                @endforeach
                            </select>
                        </form>

                        <div id="classement-individuel">
                            @forelse ($players as $player)
                            <div class="team-ranking {{ $player->rang === 1 ? 'first' : '' }}" @if ($player->team?->couleur) style="--couleur-equipe: {{ $player->team->couleur }}"@endif>
                                <span class="rank-position">{{ str_pad($player->rang, 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="team-info">
                                    <strong>{{ $player->prenom }} {{ $player->nom }}</strong>
                                    @if ($player->team)
                                    <span class="team-pill">{{ $player->team->label }}</span>
                                    @endif
                                </div>

                                <span class="team-points">
                                    {{ $player->points_telethon_sum_nb_points ?? 0 }}
                                    <small>PTS</small>
                                </span>
                            </div>
                            @empty
                            <p class="ranking-empty">{{ $recherche !== '' || $equipe !== '' ? 'Personne ne correspond à cette recherche.' : 'Aucun participant pour le moment.' }}</p>
                            @endforelse

                            @if ($players->hasPages())
                            <nav class="ranking-pages" aria-label="Pages du classement individuel">
                                @if ($players->onFirstPage())
                                <span class="ranking-arrow disabled" aria-hidden="true">‹</span>
                                @else
                                <a class="ranking-arrow" href="{{ $players->previousPageUrl() }}" aria-label="Page précédente">‹</a>
                                @endif

                                <span>Page {{ $players->currentPage() }} / {{ $players->lastPage() }}</span>

                                @if ($players->hasMorePages())
                                <a class="ranking-arrow" href="{{ $players->nextPageUrl() }}" aria-label="Page suivante">›</a>
                                @else
                                <span class="ranking-arrow disabled" aria-hidden="true">›</span>
                                @endif
                            </nav>
                            @endif
                        </div><!-- fin classement-individuel -->

                    </div>
                </div>


            </section>
            {{-- Désactivé : les participants ne se connectent pas (pas de score personnel)
            @auth
            <!-- SCORE PERSONNEL -->
            <div class="personal-score">

                <div class="personal-score-icon">⭐</div>

                <span class="personal-tag">TON SCORE PERSONNEL</span>

                <h3>Bravo, champion !</h3>

                <div class="personal-points">
                    {{ $personalPoints }} <span>PTS</span>
        </div>

        <div class="personal-divider"></div>

        <div class="personal-stats">
            <div>
                <strong>#{{ $personalRanking }}</strong>
                <span>Classement individuel</span>
            </div>

            <div>
                <strong>{{ $personalPoints }}</strong>
                <span>Points gagnés</span>
            </div>
        </div>

        <p>
            Continue tes efforts pour faire grimper
            le score de ton équipe !
        </p>

    </div>
    @endauth
    --}}


    <!-- PROGRAMME DE LA SEMAINE (contenu dans config/telethon.php) -->
    <section class="events" id="evenements">

        <div class="section-title">
            <span class="section-tag">✦ LE PROGRAMME ✦</span>
            <h2>
                UNE SEMAINE POUR TOUT <span>CASSER !</span>
            </h2>
            <p>
                Du jeudi 3 au mercredi 9 décembre.
            </p>
        </div>

        <div class="semaine" id="semaine">
            @foreach ($programme as $index => $jour)
            <article class="jour {{ $jour['etat'] }} c{{ $index % 5 + 1 }}">
                <div class="jour-tete">
                    <small>{{ ucfirst($jour['date']->isoFormat('dddd')) }}</small>
                    <strong>{{ $jour['date']->format('d') }}</strong>
                    <span>{{ mb_strtoupper($jour['date']->isoFormat('MMM')) }}</span>
                </div>
                <div class="jour-corps">
                    @if ($jour['etat'] === 'aujourdhui')
                    <span class="jour-badge">AUJOURD'HUI</span>
                    @endif
                    @foreach ($jour['activites'] as [$heure, $titre])
                    <div class="activite"><em>{{ $heure }}</em>{{ $titre }}</div>
                    @endforeach
                </div>
            </article>
            @endforeach
        </div>

    </section>


    <!-- FOOTER -->
    <footer>
        <div class="footer-top">
            <div class="footer-logo">
                <img src="/images/telethon/logo.png" alt="Téléthon">
                <div>
                    <strong>TÉLÉTHON</strong>
                    <p>Unis par la solidarité.</p>
                </div>
            </div>

            <a href="#accueil" class="back-top">↑ RETOUR EN HAUT</a>
        </div>

        <div class="footer-bottom">
            <span>© 2026 BDH - Tous droits réservés</span>
            <span>FAIT AVEC ❤️ POUR LE TÉLÉTHON · <a href="{{ route('login') }}" title="Espace organisateurs" style="color: inherit;">ESPACE ORGANISATEURS</a></span>
        </div>
    </footer>

    </div>

    </div>

    <script>
        // Programme sur mobile (défilement horizontal) : ouvrir sur la carte du jour
        (function() {
            const semaine = document.getElementById('semaine');
            const jour = semaine && semaine.querySelector('.aujourdhui');
            if (jour && semaine.scrollWidth > semaine.clientWidth) {
                semaine.scrollLeft = jour.offsetLeft - semaine.offsetLeft - 4;
            }
        })();

        // Objectifs de dons : 5 par page avec flèches, en ouvrant sur la page du prochain objectif
        (function() {
            const liste = document.getElementById('goals-list');
            const nav = document.getElementById('goals-pages');
            if (!liste || !nav) return;

            const objectifs = Array.from(liste.children);
            const parPage = 5;
            const nbPages = Math.ceil(objectifs.length / parPage);
            if (nbPages < 2) return;

            const prochain = objectifs.findIndex(function(li) {
                return !li.classList.contains('reached');
            });
            let page = Math.floor((prochain === -1 ? objectifs.length - 1 : prochain) / parPage);
            const [precedent, suivant] = nav.querySelectorAll('button');

            function afficher() {
                objectifs.forEach(function(li, i) {
                    li.hidden = Math.floor(i / parPage) !== page;
                });
                nav.querySelector('span').textContent = 'Page ' + (page + 1) + ' / ' + nbPages;
                precedent.disabled = page === 0;
                suivant.disabled = page === nbPages - 1;
                precedent.classList.toggle('disabled', precedent.disabled);
                suivant.classList.toggle('disabled', suivant.disabled);
            }

            nav.addEventListener('click', function(e) {
                const bouton = e.target.closest('button');
                if (!bouton || bouton.disabled) return;
                page += Number(bouton.dataset.sens);
                afficher();
            });

            nav.hidden = false;
            afficher();
        })();

        // Recherche en direct et flèches du classement individuel, sans recharger la page
        (function() {
            const form = document.getElementById('recherche-classement');
            const zone = document.getElementById('classement-individuel');
            let minuteur = null;
            let derniereRequete = 0;

            function charger(url) {
                const numero = ++derniereRequete;
                fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(function(reponse) {
                        if (!reponse.ok) throw new Error(reponse.status);
                        return reponse.text();
                    })
                    .then(function(html) {
                        if (numero !== derniereRequete) return; // une requête plus récente est partie entre-temps
                        const nouvelle = new DOMParser().parseFromString(html, 'text/html').getElementById('classement-individuel');
                        if (!nouvelle) return;
                        zone.innerHTML = nouvelle.innerHTML;
                        history.replaceState(null, '', url); // rechargement = même recherche et même page
                    })
                    .catch(function() {
                        window.location.href = url; // souci réseau : chargement classique
                    });
            }

            function urlRecherche() {
                const parametres = new URLSearchParams();
                const texte = form.elements.recherche.value.trim();
                if (texte) parametres.set('recherche', texte);
                if (form.elements.equipe.value) parametres.set('equipe', form.elements.equipe.value);
                const suite = parametres.toString();
                return @json(route('accueil')) + (suite ? '?' + suite : '') + '#classement';
            }

            // Choix d'une équipe : tout de suite ; frappe dans la recherche : après une courte pause
            form.addEventListener('change', function(e) {
                if (e.target.name !== 'equipe') return;
                clearTimeout(minuteur);
                charger(urlRecherche());
            });

            form.addEventListener('input', function(e) {
                if (e.target.name !== 'recherche') return;
                clearTimeout(minuteur);
                minuteur = setTimeout(function() {
                    charger(urlRecherche());
                }, 300);
            });

            form.addEventListener('submit', function(e) {
                e.preventDefault();
                clearTimeout(minuteur);
                charger(urlRecherche());
            });

            zone.addEventListener('click', function(e) {
                const lien = e.target.closest('.ranking-pages a[href]');
                if (!lien || e.ctrlKey || e.metaKey || e.shiftKey) return; // Ctrl+clic = nouvel onglet
                e.preventDefault();
                charger(lien.href);
            });
        })();
    </script>

</body>

</html>