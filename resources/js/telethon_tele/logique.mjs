// Fonctions pures de l'affichage télé (sans DOM) : testées avec `node --test tests/js/`

const milliers = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

/** Entier arrondi vers le bas (on n'annonce jamais un euro pas encore récolté). */
export function formaterNombre(n) {
    return milliers.format(Math.floor(n)).replace(/\s/g, ' ');
}

export function formaterEuros(n) {
    return formaterNombre(n) + ' €';
}

/** Avancée de la barre d'argent, du dernier objectif atteint (ou 0) au prochain. */
export function progression(donnees) {
    const prochain = donnees.objectifs_suivants[0] ?? null;
    if (!prochain) return { pourcent: 100, prochain: null };

    const depuis = donnees.objectif_atteint?.somme ?? 0;
    const pourcent = ((donnees.total_euros - depuis) / (prochain.somme - depuis)) * 100;

    return { pourcent: Math.min(100, Math.max(0, pourcent)), prochain };
}

export function largeurBarre(points, max) {
    if (max <= 0) return 0;
    return Math.min(100, Math.max(0, (points / max) * 100));
}

/** Objectifs qui étaient à venir et que le nouveau total atteint (rien au premier chargement). */
export function objectifsFranchis(ancien, nouveau) {
    if (!ancien) return [];
    return ancien.objectifs_suivants.filter((objectif) => objectif.somme <= nouveau.total_euros);
}

export function leaderUid(donnees) {
    const premier = donnees.equipes[0];
    return premier && premier.points > 0 ? premier.uid : null;
}

/** Messages du bandeau FLASH. ancienLeaderUid : leader à la mise à jour précédente (null au départ). */
export function messagesFlash(donnees, ancienLeaderUid) {
    const messages = donnees.derniers_points.map(
        (ajout) => `+${formaterNombre(ajout.points)} pts pour ${ajout.nom} (${ajout.equipe})`,
    );

    const { prochain } = progression(donnees);
    if (prochain) {
        messages.push(`Plus que ${formaterEuros(Math.ceil(prochain.somme - donnees.total_euros))} avant : ${prochain.titre}`);
    } else if (donnees.objectif_atteint) {
        messages.push('Tous les objectifs sont atteints !');
    }

    const leader = leaderUid(donnees);
    if (leader) {
        const nom = donnees.equipes[0].label;
        messages.push(ancienLeaderUid && ancienLeaderUid !== leader ? `${nom} passe en tête !` : `${nom} conserve la tête`);
    }

    messages.push('100 points = 1 € reversé au Téléthon');
    return messages;
}

/**
 * Texte du prochain passage du bandeau. leaderAffiche : leader au moment du passage précédent
 * (et non de la dernière mise à jour), pour que « passe en tête » soit vu au moins une fois.
 */
export function texteFlash(donnees, leaderAffiche) {
    return { texte: messagesFlash(donnees, leaderAffiche).join('   ★   '), leader: leaderUid(donnees) };
}

/** Texte noir ou blanc selon la clarté de la couleur de fond (#rrggbb). */
export function couleurTexte(fond) {
    const rgb = /^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(fond ?? '');
    if (!rgb) return '#101010';
    const [r, g, b] = rgb.slice(1).map((h) => parseInt(h, 16));
    return 0.299 * r + 0.587 * g + 0.114 * b < 140 ? '#ffffff' : '#101010';
}
