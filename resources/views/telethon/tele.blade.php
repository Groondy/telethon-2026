

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Téléthon 2026 – Affichage télé</title>
    @vite(['resources/css/telethon_tele.scss'])
</head>


@php

// =====================================
// DONATIONS
// =====================================

$donations = $somme;
$donationGoal = 1000000;
if(count($goals_non_fait) > 0){
    $donationGoal = $goals_non_fait[0]->somme;
}


// Formatage de l'argent
$formatMoney = function ($value) {
    return number_format($value, 0, ',', ' ') . ' €';
};

$formattedDonations = $formatMoney($donations);
$formattedGoal = $formatMoney($donationGoal);


// Progression des dons
$donationProgress = $donationGoal > 0
    ? min(100, round(($donations / $donationGoal) * 100))
    : 0;





// =====================================
// HORLOGE
// =====================================

$currentTime = date('H:i:s');


// =====================================
// OBJECTIFS DU TÉLÉTHON
// =====================================

$completedGoals = $goals_fait;


$futureGoals = $goals_non_fait;

@endphp


<body style="margin: 0;">

    <div id="app">
        <div class="dashboard">

            {{-- ÉQUIPES --}}
            <section class="teams-section">
                <div class="teams-grid">

                    @foreach ($teams as $index => $team)

                        <article
                            class="team-card {{ $index === 0 ? 'leader' : '' }}"
                            style="background-color: {{ $team['couleur'] }}"
                        >

                            <div class="rank">
                                #{{ $index + 1 }}
                            </div>


                            <div class="team-logo">
                                @if ($team['uid'])
                                    <img
                                        src="/images/telethon/logo_{{ $team['uid'] }}.png"
                                        alt="{{ $team['label'] }}"
                                    >
                                @endif
                            </div>

                            <div class="team-contenu">
                                <div class="team-name">
                                    {{ $team['label'] }}
                                </div>
                                <div class="team-points">
                                    {{ number_format($team['points_telethon_sum_nb_points'], 0, ',', ' ') }}
                                </div>

                                <div class="points-label">
                                    POINTS
                                </div>
                            </div>

                            @if ($index === 0)
                                <div class="leader-badge">
                                    👑 EN TÊTE
                                </div>
                            @endif

                        </article>

                    @endforeach

                </div>
            </section>


            {{-- DONATION GOAL --}}
            <section class="donation-section">

                <div class="donation-left">

                    <span class="eyebrow">
                        ❤️ ENSEMBLE POUR LA RECHERCHE
                    </span>

                    <h2>DONATION GOAL</h2>

                    <p>
                        Chaque don nous rapproche de notre objectif !
                    </p>

                </div>

                <div class="donation-right">

                    <div class="donation-amounts">

                        <strong>
                            {{ $formattedDonations }}
                        </strong>

                        <span>
                            / {{ $formattedGoal }}
                        </span>

                    </div>

                    <div class="progress-bar">

                        <div
                            class="progress-fill"
                            style="width: {{ $donationProgress }}%;"
                        ></div>

                    </div>

                    <div class="progress-info">

                        <span>
                            {{ $donationProgress }} % DE L'OBJECTIF ATTEINT
                        </span>

                        <span>
                            OBJECTIF : {{ $formattedGoal }}
                        </span>

                    </div>

                </div>

            </section>


            {{-- OBJECTIFS --}}
            <section class="objectives-section">

                <div class="objectives-grid">



                    {{-- OBJECTIFS FUTURS --}}
                    <div class="objectives-card future-card">

                        <h3>🚀 PROCHAINS OBJECTIFS</h3>

                        @forelse ($futureGoals as $goal)

                            <div class="goal-item future">

                                <span class="goal-icon">
                                    🎯
                                </span>

                                <div>
                                    <strong>
                                        {{ $goal['title'] }} ({{ $goal['somme'] }} €)
                                    </strong>

                                    <small>
                                        {{ $goal['description'] }}
                                    </small>
                                </div>

                                <span class="goal-status">
                                    À FAIRE
                                </span>

                            </div>

                        @empty

                            <p class="empty">
                                Tous les objectifs sont atteints !
                            </p>

                        @endforelse

                    </div>


                    {{-- OBJECTIFS RÉUSSIS --}}
                    <div class="objectives-card completed-card">

                        <h3>🏆 OBJECTIFS RÉUSSIS</h3>

                        @forelse ($completedGoals as $goal)

                            <div class="goal-item completed">

                                <span class="goal-icon">
                                    ✅
                                </span>

                                <div>
                                    <strong>
                                        {{ $goal['title'] }} ({{ $goal['somme'] }} €)
                                    </strong>

                                    <small>
                                        {{ $goal['description'] }}
                                    </small>
                                </div>

                                <span class="goal-status">
                                    RÉUSSI
                                </span>

                            </div>

                        @empty

                            <p class="empty">
                                Aucun objectif atteint pour le moment.
                            </p>

                        @endforelse

                    </div>
                </div>

            </section>


            {{-- CLASSEMENT INDIVIDUEL --}}
            <section class="players-section">

                <div class="players-container">

                    @foreach ($players as $index => $player)

                        <div class="player-row">

                            <div class="player-rank">

                                @if ($index === 0)
                                    🥇
                                @elseif ($index === 1)
                                    🥈
                                @elseif ($index === 2)
                                    🥉
                                @else
                                    #{{ $index + 1 }}
                                @endif

                            </div>

                            <div
                                class="player-team-color"
                                style="background: {{ $player->team?->couleur ?? '#999999' }};"
                            ></div>

                            <div class="player-info">

                                <strong>
                                    {{ $player['nom'] }} {{ $player['prenom'] }}
                                </strong>

                                <span>
                                    {{ $player->team?->label ?? 'Équipe inconnue' }}
                                </span>

                            </div>

                            <div class="player-points">

                                {{ $player['points_telethon_sum_nb_points'] ?? '0'}}

                                <small>PTS</small>

                            </div>

                        </div>

                    @endforeach

                </div>

            </section>

        </div>
    </div>

</body>

<script>
    setTimeout(()=>{
        window.location.reload()
    },30000)
</script>
