import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
    formaterNombre, formaterEuros, progression, largeurBarre,
    objectifsFranchis, leaderUid, messagesFlash, texteFlash, couleurTexte,
} from '../../resources/js/telethon_tele/logique.mjs';

const E = ' '; // espace fine insécable (séparateur de milliers)

const donnees = (surcharge = {}) => ({
    total_euros: 1284.5,
    equipes: [
        { uid: 'e3', label: 'Père Fouras', couleur: '#70c247', points: 48200 },
        { uid: 'e1', label: 'Etchebest', couleur: '#ff815a', points: 41050 },
    ],
    top10: [],
    objectif_atteint: { id: 1, titre: 'Karaoké', somme: 1000 },
    objectifs_suivants: [
        { id: 2, titre: 'Rasage', somme: 1500 },
        { id: 3, titre: 'Nuit blanche', somme: 3000 },
    ],
    derniers_points: [{ nom: 'Baptiste J.', equipe: 'Père Fouras', points: 500 }],
    ...surcharge,
});

test('formats', () => {
    assert.equal(formaterNombre(48200), `48${E}200`);
    assert.equal(formaterNombre(999.99), '999');
    assert.equal(formaterEuros(1284.5), `1${E}284 €`);
    assert.equal(formaterEuros(0), '0 €');
});

test('progression entre le dernier objectif atteint et le prochain', () => {
    const p = progression(donnees());
    assert.equal(p.prochain.titre, 'Rasage');
    assert.equal(Math.round(p.pourcent), 57); // (1284.5 - 1000) / (1500 - 1000)
});

test('progression sans objectif atteint part de 0', () => {
    const p = progression(donnees({ total_euros: 300, objectif_atteint: null }));
    assert.equal(p.pourcent, 20); // 300 / 1500
});

test('progression : tous atteints ou aucun objectif → barre pleine', () => { // Review Focus 3
    assert.deepEqual(progression(donnees({ objectifs_suivants: [] })), { pourcent: 100, prochain: null });
    assert.deepEqual(progression(donnees({ objectif_atteint: null, objectifs_suivants: [] })), { pourcent: 100, prochain: null });
});

test('largeur des barres, sans division par zéro', () => { // Review Focus 5
    assert.equal(largeurBarre(24100, 48200), 50);
    assert.equal(largeurBarre(0, 0), 0);
    assert.equal(largeurBarre(-50, 100), 0);
});

test('objectifs franchis entre deux mises à jour', () => {
    const ancien = donnees();
    assert.deepEqual(objectifsFranchis(ancien, donnees({ total_euros: 3200 })).map(o => o.id), [2, 3]);
    assert.deepEqual(objectifsFranchis(ancien, donnees({ total_euros: 1300 })), []);
    assert.deepEqual(objectifsFranchis(null, donnees()), []); // premier chargement : pas d'annonce
});

test('pas d\'annonce quand le total baisse', () => { // Review Focus 2
    const ancien = donnees({ total_euros: 1600, objectif_atteint: { id: 2, titre: 'Rasage', somme: 1500 }, objectifs_suivants: [{ id: 3, titre: 'Nuit blanche', somme: 3000 }] });
    assert.deepEqual(objectifsFranchis(ancien, donnees({ total_euros: 1400 })), []);
});

test('leader : aucun tant que personne n\'a de points', () => {
    assert.equal(leaderUid(donnees()), 'e3');
    assert.equal(leaderUid(donnees({ equipes: [{ uid: 'e1', label: 'X', couleur: '#000', points: 0 }] })), null);
    assert.equal(leaderUid(donnees({ equipes: [] })), null);
});

test('messages du bandeau', () => {
    assert.deepEqual(messagesFlash(donnees(), 'e3'), [
        '+500 pts pour Baptiste J. (Père Fouras)',
        `Plus que 216 € avant : Rasage`,
        'Père Fouras conserve la tête',
        '100 points = 1 € reversé au Téléthon',
    ]);
});

test('messages : changement de leader et objectifs tous atteints', () => {
    const m = messagesFlash(donnees({ objectifs_suivants: [], derniers_points: [] }), 'e1');
    assert.deepEqual(m, ['Tous les objectifs sont atteints !', 'Père Fouras passe en tête !', '100 points = 1 € reversé au Téléthon']);
});

test('messages : premier chargement = conserve la tête', () => {
    assert.ok(messagesFlash(donnees(), null).includes('Père Fouras conserve la tête'));
});

test('bandeau : « passe en tête » comparé au dernier texte affiché, pas au dernier appel', () => {
    // Etchebest menait au dernier passage affiché ; Père Fouras passe devant, puis plusieurs mises à jour
    // arrivent avant la fin du passage : le texte suivant doit quand même annoncer le changement.
    const affiche = texteFlash(donnees(), 'e1');
    assert.ok(affiche.texte.includes('Père Fouras passe en tête !'));
    assert.equal(affiche.leader, 'e3');
    assert.ok(texteFlash(donnees(), affiche.leader).texte.includes('Père Fouras conserve la tête'));
});

test('couleur du texte lisible sur la couleur d\'une équipe', () => {
    assert.equal(couleurTexte('#3333aa'), '#ffffff'); // Lepers : bleu foncé
    assert.equal(couleurTexte('#70c247'), '#101010'); // Père Fouras : vert clair
    assert.equal(couleurTexte('#ff815a'), '#101010');
    assert.equal(couleurTexte('pas une couleur'), '#101010');
});
