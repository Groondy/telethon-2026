<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>TV-Thon · En direct</title>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/telethon/favicon/icon-192.png">
    <link rel="apple-touch-icon" href="/images/telethon/favicon/apple-touch-icon.png">
    @vite(['resources/css/telethon_tele.scss', 'resources/js/telethon_tele.js'])
</head>

<body>

    {{-- Tout le contenu est rempli par resources/js/telethon_tele.js à partir de #tele-donnees,
     puis mis à jour toutes les 5 s depuis data-url. --}}
    <div id="tele" class="tele" data-url="{{ $urlDonnees }}">

        <header class="tele-haut">
            <img src="/images/telethon/logo.png" alt="TV-Thon" class="tele-logo">
            <div class="tele-direct"><i></i>EN DIRECT</div>
            <div class="tele-titre">Édition spéciale · Téléthon 2026</div>
            <div class="tele-horloge" id="horloge">--:--</div>
        </header>

        <main class="tele-centre">
            <section class="tele-gauche">
                <h2 class="tele-etiquette">Classement des équipes</h2>
                <ol class="tele-equipes" id="equipes"></ol>

                <div class="tele-objectifs-entete">
                    <h2 class="tele-etiquette">Objectifs</h2>
                    <span class="tele-objectif-atteint" id="objectif-atteint" hidden></span>
                </div>
                <ol class="tele-objectifs" id="objectifs-suivants"></ol>
            </section>

            <section class="tele-droite">
                <h2 class="tele-etiquette">Top 10 participants</h2>
                <ol class="tele-top10" id="top10"></ol>
            </section>
        </main>

        <div class="tele-argent">
            <span class="tele-etiquette tele-etiquette--rose">Récolté cette semaine</span>
            <strong class="tele-total" id="total">0 €</strong>
            <div class="tele-barre">
                <div id="barre-argent"></div>
            </div>
            <span class="tele-palier" id="palier"></span>
        </div>

        <div class="tele-flash">
            <span class="tele-flash-label">FLASH</span>
            <div class="tele-flash-fenetre"><span class="tele-flash-texte" id="flash-texte"></span></div>
        </div>

        <div class="tele-annonce" id="annonce" hidden>
            <div class="tele-annonce-breaking">BREAKING NEWS</div>
            <div class="tele-annonce-texte">Objectif débloqué !</div>
            <div class="tele-annonce-titre" id="annonce-titre"></div>
        </div>
    </div>

    {{-- JSON_HEX_TAG : un titre contenant </script> ne peut pas fermer la balise --}}
    <script type="application/json" id="tele-donnees">{!! json_encode($donnees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!}</script>

</body>

</html>