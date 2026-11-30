{{-- Mise en page commune des pages Téléthon (connexion, inscription, dashboard, questions).
     L'en-tête et le pied de page reprennent ceux de telethon/home.blade.php (copie volontaire). --}}
@php
$admin_telethon = Auth::check()
&& Auth::user()->organizerWithinEntities()->where('uid', 'telethon')->exists();
@endphp
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Téléthon 2026 @hasSection('titre')– @yield('titre')@endif</title>
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="192x192" href="/images/telethon/favicon/icon-192.png">
    <link rel="apple-touch-icon" href="/images/telethon/favicon/apple-touch-icon.png">
    @vite(['resources/css/telethon.scss', 'resources/css/telethon_form.scss'])
    @stack('styles')
</head>

<body style="margin: 0;">

    <div class="home telethon-layout">

        <header class="navbar">
            <a href="/" class="logo">
                <img src="/images/telethon/logo.png" alt="Téléthon">
                <span>ÉDITION<br>2026</span>
            </a>

            <nav>
                <a href="/">Accueil</a>
                @if ($admin_telethon)
                <a href="/telethon/dashboard">Admin</a>
                @endif
            </nav>

            @if (Auth::check())
            <a href="/deconnexion" class="nav-button">Se Déconnecter</a>
            @else
            <a href="{{ route('inscription') }}" class="nav-button">Je m'inscris</a>
            @endif
        </header>

        <main class="telethon-main">
            @yield('content')
        </main>

        <footer>
            <div class="footer-top">
                <div class="footer-logo">
                    <img src="/images/telethon/logo.png" alt="Téléthon">
                    <div>
                        <strong>TÉLÉTHON</strong>
                        <p>Unis par la solidarité, motivés par l'espoir.</p>
                    </div>
                </div>
            </div>

            <div class="footer-bottom">
                <span>© 2026 BDH - Tous droits réservés</span>
                <span>
                    <a href="{{ route('cgu') }}" target="_blank" rel="noopener noreferrer">CGU</a>
                    ·
                    <a href="{{ route('confidentialite') }}" target="_blank" rel="noopener noreferrer">CONFIDENTIALITÉ</a>
                    ·
                    <a href="{{ route('login') }}" title="Espace organisateurs">ESPACE ORGANISATEURS</a>
                </span>
            </div>
        </footer>

    </div>

    @stack('end-scripts')
</body>

</html>