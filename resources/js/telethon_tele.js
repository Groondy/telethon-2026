// Affichage télé : affiche les données de #tele-donnees, puis les rafraîchit toutes les 5 s
// sans recharger la page. Tout texte venant de la base passe par textContent.
import {
    formaterNombre,
    formaterEuros,
    progression,
    largeurBarre,
    objectifsFranchis,
    texteFlash,
    couleurTexte,
} from "./telethon_tele/logique.mjs";

const INTERVALLE = 5000;
const DUREE_ANNONCE = 6000;
const VITESSE_FLASH = 120; // pixels par seconde

const racine = document.getElementById("tele");
const $ = (id) => document.getElementById(id);

// ---------- Utilitaires ----------

function element(balise, classe, texte) {
    const el = document.createElement(balise);
    if (classe) el.className = classe;
    if (texte !== undefined) el.textContent = texte;
    return el;
}

/** Fait défiler un nombre de son ancienne valeur à la nouvelle (~1 s). */
function animerNombre(el, valeur, format) {
    const depart = Number(el.dataset.valeur ?? valeur);
    el.dataset.valeur = valeur;
    if (depart === valeur) {
        el.textContent = format(valeur);
        return;
    }

    const debut = performance.now();
    const etape = (maintenant) => {
        const t = Math.min(1, (maintenant - debut) / 1000);
        const lisse = 1 - Math.pow(1 - t, 3);
        el.textContent = format(depart + (valeur - depart) * lisse);
        if (t < 1 && el.dataset.valeur === String(valeur))
            requestAnimationFrame(etape);
    };
    requestAnimationFrame(etape);
}

/** Remet les éléments dans le nouvel ordre en animant le déplacement (technique FLIP). */
function reordonner(conteneur, elements) {
    const avant = new Map(
        [...conteneur.children].map((el) => [
            el,
            el.getBoundingClientRect().top,
        ]),
    );
    [...conteneur.children].forEach((el) => {
        if (!elements.includes(el)) el.remove();
    });
    // Ne déplacer que les lignes mal placées : réinsérer un élément rejoue ses animations CSS
    elements.forEach((el, index) => {
        if (conteneur.children[index] !== el)
            conteneur.insertBefore(el, conteneur.children[index] ?? null);
    });

    elements.forEach((el) => {
        if (!avant.has(el)) {
            el.classList.add("entree");
            // Retirée une fois jouée : un futur déplacement de la ligne ne la rejouera pas
            el.addEventListener(
                "animationend",
                () => el.classList.remove("entree"),
                { once: true },
            );
            return;
        }
        const decalage = avant.get(el) - el.getBoundingClientRect().top;
        if (decalage) {
            el.animate(
                [
                    { transform: `translateY(${decalage}px)` },
                    { transform: "none" },
                ],
                { duration: 700, easing: "ease-in-out" },
            );
        }
    });
}

// ---------- Blocs de l'écran ----------

const lignesEquipes = new Map();
function afficherEquipes(equipes) {
    const max = equipes[0]?.points ?? 0;
    const lignes = equipes.map((equipe, index) => {
        let ligne = lignesEquipes.get(equipe.uid);
        if (!ligne) {
            ligne = element("li", "tele-equipe");
            ligne.append(
                element("span", "tele-equipe-rang"),
                element("span", "tele-equipe-nom"),
            );
            const piste = element("div", "tele-equipe-piste");
            const barre = element("div", "tele-equipe-barre");
            barre.append(element("span", "tele-equipe-points"));
            piste.append(barre);
            ligne.append(piste);
            lignesEquipes.set(equipe.uid, ligne);
        }
        const premier = index === 0 && equipe.points > 0;
        ligne.classList.toggle("premier", premier);
        ligne.querySelector(".tele-equipe-rang").textContent = index + 1;
        ligne.querySelector(".tele-equipe-nom").textContent = equipe.label;
        const barre = ligne.querySelector(".tele-equipe-barre");
        barre.style.background = equipe.couleur;
        barre.style.color = couleurTexte(equipe.couleur);
        barre.style.width = largeurBarre(equipe.points, max) + "%";
        animerNombre(
            barre.querySelector(".tele-equipe-points"),
            equipe.points,
            formaterNombre,
        );
        return ligne;
    });
    reordonner($("equipes"), lignes);
}

const lignesJoueurs = new Map();
function afficherTop10(joueurs) {
    const lignes = joueurs.map((joueur, index) => {
        let ligne = lignesJoueurs.get(joueur.uid);
        if (!ligne) {
            ligne = element("li", "tele-joueur");
            ligne.append(
                element("span", "tele-joueur-rang"),
                element("span", "tele-joueur-nom"),
                element("span", "tele-joueur-points"),
            );
            lignesJoueurs.set(joueur.uid, ligne);
        }
        ligne.classList.toggle("premier", index === 0);
        const rang = ligne.querySelector(".tele-joueur-rang");
        rang.textContent = index + 1;
        rang.style.background = joueur.couleur;
        rang.style.color = couleurTexte(joueur.couleur);
        ligne.querySelector(".tele-joueur-nom").textContent = joueur.nom;
        animerNombre(
            ligne.querySelector(".tele-joueur-points"),
            joueur.points,
            formaterNombre,
        );
        return ligne;
    });
    [...lignesJoueurs.keys()].forEach((uid) => {
        if (!joueurs.some((j) => j.uid === uid)) lignesJoueurs.delete(uid);
    });
    reordonner($("top10"), lignes);
}

function afficherObjectifs(donnees) {
    const atteint = $("objectif-atteint");
    atteint.hidden = !donnees.objectif_atteint;
    if (donnees.objectif_atteint) {
        atteint.textContent = `✅ ${donnees.objectif_atteint.titre} · ${formaterEuros(donnees.objectif_atteint.somme)}`;
    }

    $("objectifs-suivants").replaceChildren(
        ...donnees.objectifs_suivants.map((objectif, index) =>
            element(
                "li",
                "tele-objectif" + (index === 0 ? " prochain" : ""),
                `${index === 0 ? "🎯 " : ""}${formaterEuros(objectif.somme)} · ${objectif.titre}`,
            ),
        ),
    );
}

function afficherArgent(donnees) {
    animerNombre($("total"), donnees.total_euros, formaterEuros);
    const { pourcent, prochain } = progression(donnees);
    $("barre-argent").style.width = pourcent + "%";
    $("palier").textContent = prochain
        ? `Prochain palier : ${formaterEuros(prochain.somme)}`
        : donnees.objectif_atteint
          ? "Tous les objectifs sont atteints !"
          : "";
}

// ---------- Bandeau FLASH : le texte ne change qu'à la fin d'un passage ----------

const flash = $("flash-texte");
let dernieresDonnees = null;
let leaderAffiche = null; // leader au passage précédent : « passe en tête » reste visible un passage entier

function passageFlash() {
    const { texte, leader } = texteFlash(dernieresDonnees, leaderAffiche);
    leaderAffiche = leader;
    flash.textContent = texte;
    const distance = flash.scrollWidth; // padding-left 100 % + texte
    flash.style.setProperty(
        "--duree",
        Math.max(10, distance / VITESSE_FLASH) + "s",
    );
    // Changer la durée d'une animation en cours la ferait sauter : on la relance depuis le bord droit
    flash.style.animation = "none";
    void flash.offsetWidth;
    flash.style.animation = "";
}
flash.addEventListener("animationiteration", passageFlash);

// ---------- Annonce plein écran ----------

const fileAnnonces = [];
let annonceEnCours = false;

// Préchargement du fichier audio
const audioAnnonce = [
    new Audio("/sons/allo.mp3"),
    new Audio("/sons/finkielkraut.mp3"),
    new Audio("/sons/mer_noire.mp3"),
    //new Audio("/sons/patron.mp3"),
    new Audio("/sons/tigre.mp3")
];
let audioAnnonce_num=0;
audioAnnonce.forEach(a => {
    a.preload = "auto";
});

// Autorisation audio après la première interaction
let audioAutorise = false;

function autoriserAudio() {
    if (audioAutorise) return;

    audioAutorise = true;

    audioAnnonce[audioAnnonce_num].play()
        .then(() => {
            audioAnnonce[audioAnnonce_num].pause();
            audioAnnonce[audioAnnonce_num].currentTime = 0;
        })
        .catch(() => {});

    document.removeEventListener("click", autoriserAudio);
    document.removeEventListener("keydown", autoriserAudio);
}

document.addEventListener("click", autoriserAudio);
document.addEventListener("keydown", autoriserAudio);


// Ajouter des annonces
function annoncer(objectifs) {
    fileAnnonces.push(...objectifs);

    if (!annonceEnCours) {
        suivante();
    }
}


// Afficher et lire l'annonce suivante
async function suivante() {
    audioAnnonce_num=Math.floor(Math.random() * 4);
    const objectif = fileAnnonces.shift();
    const annonce = $("annonce");

    if (!objectif) {
        annonce.hidden = true;
        annonceEnCours = false;
        return;
    }

    annonceEnCours = true;

    $("annonce-titre").textContent =
        `🎉 ${objectif.titre} · ${formaterEuros(objectif.somme)}`;

    annonce.hidden = false;

    // Rejouer l'animation
    annonce.style.animation = "none";
    void annonce.offsetWidth;
    annonce.style.animation = "";

    // Lecture du MP3
    if (audioAutorise) {
        try {
            audioAnnonce[audioAnnonce_num].pause();
            audioAnnonce[audioAnnonce_num].currentTime = 0;

            await audioAnnonce[audioAnnonce_num].play();

            // Attendre la fin du MP3
            await new Promise(resolve => {
                audioAnnonce[audioAnnonce_num].onended = resolve;
                audioAnnonce[audioAnnonce_num].onerror = resolve;
            });

        } catch (erreur) {
            console.warn("Impossible de lire le MP3 :", erreur);
        }
    }

    // Attendre la durée minimale d'affichage
    setTimeout(suivante, DUREE_ANNONCE);
}

// ---------- Horloge ----------

function horloge() {
    $("horloge").textContent = new Date().toLocaleTimeString("fr-FR", {
        hour: "2-digit",
        minute: "2-digit",
    });
}
horloge();
setInterval(horloge, 10000);

// ---------- Boucle ----------

let etat = JSON.parse($("tele-donnees").textContent);

function appliquer(donnees, ancien) {
    afficherEquipes(donnees.equipes);
    afficherTop10(donnees.top10);
    afficherObjectifs(donnees);
    afficherArgent(donnees);
    dernieresDonnees = donnees;
    if (!flash.textContent) passageFlash();
    annoncer(objectifsFranchis(ancien, donnees));
}

async function rafraichir() {
    try {
        const reponse = await fetch(racine.dataset.url, {
            headers: { Accept: "application/json" },
            cache: "no-store",
        });
        if (reponse.ok) {
            const nouveau = await reponse.json();
            appliquer(nouveau, etat);
            etat = nouveau;
        }
    } catch {
        // réseau coupé ou serveur indisponible : on garde l'affichage et on réessaie
    } finally {
        setTimeout(rafraichir, INTERVALLE);
    }
}

appliquer(etat, null);
setTimeout(rafraichir, INTERVALLE);
