<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
                    <a href="#evenements">Les événements</a>
                    <a href="#classement">Notre mission</a>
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
                    <span class="tag">★ ÉDITION TV THON 2026 ★</span>

                    <h1>
                        ENSEMBLE,<br>
                        ON FAIT<br>
                        <span>BOUGER</span><br>
                        LES CHOSES !
                    </h1>

                    <p>
                        Le BDH se mobilise pour le Téléthon !
                        Une semaine de défis, de jeux et d'animations
                        pour une seule mission : faire avancer la recherche.
                    </p>

                    <div class="hero-buttons">
                        <a href="{{ route('inscription') }}" class="btn-primary">
                            Je m'inscris →
                        </a>
                        <a href="#evenements" class="btn-secondary">
                            Découvrir les activités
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


            <!-- BANDEAU -->
            <div class="marquee">
                <div class="marquee-content">
                    ★ ENSEMBLE POUR LA RECHERCHE ★
                    FAISONS LA DIFFÉRENCE ★
                    CHAQUE GESTE COMPTE ★
                    ENSEMBLE POUR LA RECHERCHE ★
                    FAISONS LA DIFFÉRENCE ★
                </div>
            </div>

            <!-- HERO -->

            <!-- CLASSEMENT DES ÉQUIPES -->
            <section class="leaderboard" id="classement">

                <div class="section-title">
                    <span class="section-tag">🏆 LE CLASSEMENT</span>
                    <h2>
                        QUI SERA <span>LE GRAND GAGNANT ?</span>
                    </h2>
                    <p>
                        Chaque défi compte ! Découvre les scores des équipes
                        et suis ta progression.
                    </p>
                </div>

                <div class="leaderboard-container">

                    <div class="teams-ranking">

                        <div class="ranking-header">
                            <h3>🏆 Classement des équipes</h3>
                            <span>ÉDITION 2026</span>
                        </div>
                        @foreach ($teams as $index => $team)
                        <div class="team-ranking {{ $index === 0 ? 'first' : '' }}" @if ($team->couleur) style="--couleur-equipe: {{ $team->couleur }}"@endif>
                            <span class="rank-position">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </span>

                            <img src="/images/telethon/logo_{{ $team->uid }}.png"
                                alt="Logo {{ $team->label }}">

                            <div class="team-info">
                                <strong>{{ $team->label }}</strong>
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
                            <span>ÉDITION 2026</span>
                        </div>

                        <form id="recherche-classement" class="ranking-search" action="{{ route('accueil') }}#classement" method="get" role="search">
                            <input type="search" name="recherche" value="{{ $recherche }}"
                                placeholder="Rechercher un prénom ou un nom…" aria-label="Rechercher dans le classement individuel"
                                autocomplete="off">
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
                            <p class="ranking-empty">{{ $recherche !== '' ? 'Personne ne correspond à cette recherche.' : 'Aucun participant pour le moment.' }}</p>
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


    <!-- EVENEMENTS -->
    <section class="events" id="evenements">

        <div class="section-title">
            <span class="section-tag">✦ LE PROGRAMME ✦</span>
            <h2>
                DU FUN,<br>
                DU FUN ET <span>ENCORE DU FUN !</span>
            </h2>
            <p>
                Prépare-toi ! Le comité Téléthon t'a concocté
                un programme plein de surprises.
            </p>
        </div>

        <div class="event-grid">

            <article class="event-card turquoise">
                <div class="event-icon">🎯</div>
                <span class="event-number">01</span>
                <h3>Défis & challenges</h3>
                <p>
                    Question pour un champion, Burger quizz et les énigmes et défie du fort.
                </p>
            </article>

            <article class="event-card yellow">
                <div class="event-icon">🎮</div>
                <span class="event-number">02</span>
                <h3>Jeux & animations</h3>
                <p>
                    Viens t'amuser et partager un moment
                    convivial devant un dessin animé et une partie de jeux vidéo.
                </p>
            </article>

            <article class="event-card orange">
                <div class="event-icon">🏆</div>
                <span class="event-number">03</span>
                <h3>Compétitions</h3>
                <p>
                    Défends tes couleurs et tente
                    de décrocher la victoire !
                </p>
            </article>

            <article class="event-card green">
                <div class="event-icon">🎨</div>
                <span class="event-number">04</span>
                <h3>Ateliers créatifs</h3>
                <p>
                    Exprime ta créativité à travers
                    des activités originales.
                </p>
            </article>

            <article class="event-card pink">
                <div class="event-icon">🎤</div>
                <span class="event-number">05</span>
                <h3>Animations surprises</h3>
                <p>
                    Des moments inattendus pour
                    mettre de l'ambiance !
                </p>
            </article>

            <article class="event-card turquoise">
                <div class="event-icon">❤️</div>
                <span class="event-number">06</span>
                <h3>Solidarité</h3>
                <p>
                    Chaque participation contribue
                    à soutenir la recherche.
                </p>
            </article>

        </div>

    </section>


    <!-- FOOTER -->
    <footer>
        <div class="footer-top">
            <div class="footer-logo">
                <img src="/images/telethon/logo.png" alt="Téléthon">
                <div>
                    <strong>BDH × TÉLÉTHON</strong>
                    <p>Unis par la solidarité, motivés par l'espoir.</p>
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
                const texte = form.elements.recherche.value.trim();
                return @json(route('accueil')) + (texte ? '?recherche=' + encodeURIComponent(texte) : '') + '#classement';
            }

            form.addEventListener('input', function() {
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