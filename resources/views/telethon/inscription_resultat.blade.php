@extends('layouts.telethon')

@section('titre', 'Ton équipe')

@section('content')

    <main id="main-content">
        <section class="resultat-equipe">

            @if ($equipe)
                <p class="explication">Bravo {{ $participant->prenom }}, tu es inscrit(e) !</p>

                <h1>
                    Tu es dans l'équipe
                    <span style="color: {{ $equipe->couleur }}">{{ $equipe->label }}</span> !
                </h1>

                <img class="resultat-logo" src="/images/telethon/logo_{{ $equipe->uid }}.png"
                    alt="Logo de l'équipe {{ $equipe->label }}" style="border-color: {{ $equipe->couleur }}">
            @else
                <h1>Tu es inscrit(e) !</h1>
                <p class="explication">Ton équipe sera annoncée par les organisateurs.</p>
            @endif

            <p><a href="/" class="couleur">← Retour à l'accueil</a></p>

        </section>
    </main>

@endsection
