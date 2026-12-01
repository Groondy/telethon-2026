@extends('layouts.telethon')

@section('titre', 'Politique de confidentialité')

@section('content')

    <main id="main-content">
        <section class="texte-legal">

            <h1>Politique de confidentialité</h1>
            <p class="texte-legal-date">Dernière mise à jour : 30 novembre 2026</p>

            <p>
                Cette politique explique quelles données personnelles sont collectées sur le site
                <strong>telethon.imt-ne.fr</strong>, pourquoi, combien de temps elles sont conservées et quels sont
                les droits des personnes concernées. Elle s'applique aux participants, aux organisateurs et aux
                visiteurs du site.
            </p>

            <h2>1. Responsable du traitement</h2>
            <p>
                <strong>BUREAU DE L'HUMANITAIRE DE L'IMT NORD EUROPE</strong> (BDH)<br>
                Association régie par la loi du 1er juillet 1901<br>
                RNA : <strong>W593000469</strong><br>
                Siège : Douai, France<br>
                Courriel : <a href="mailto:bdh-douai@etu.imt-nord-europe.fr" class="couleur">bdh-douai@etu.imt-nord-europe.fr</a>
            </p>
            <p>
                L'AIR, le club informatique d'IMT Nord Europe, met à disposition le serveur et assure
                l'administration technique du site pour le compte du BDH.
            </p>

            <h2>2. Données collectées</h2>
            <p><strong>Participants</strong></p>
            <ul>
                <li>prénom et nom ;</li>
                <li>moyen de contact laissé par le participant (numéro de téléphone ou adresse électronique, par exemple) ;</li>
                <li>équipe attribuée ;</li>
                <li>points gagnés, avec pour chaque ajout sa date, son origine (article, activité ou ajout manuel) et s'il correspond à une somme d'argent.</li>
            </ul>
            <p><strong>Organisateurs</strong></p>
            <ul>
                <li>prénom, nom et adresse électronique ;</li>
                <li>mot de passe, stocké uniquement sous forme hachée.</li>
            </ul>
            <p><strong>Tous les visiteurs</strong></p>
            <ul>
                <li>adresse IP et type de navigateur, enregistrés avec la session de navigation ;</li>
                <li>adresse IP utilisée pour limiter le nombre d'inscriptions envoyées en une minute ;</li>
                <li>journaux techniques du serveur (adresse IP, page demandée, date et heure).</li>
            </ul>
            <p>
                Aucune donnée bancaire n'est collectée : les paiements se font sur place. Le site ne demande ni
                date de naissance, ni photo aux participants.
            </p>

            <h2>3. Pourquoi ces données sont utilisées</h2>
            <div class="texte-legal-tableau">
                <table>
                    <thead>
                        <tr><th>Finalité</th><th>Données</th><th>Base légale</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Participer à l'événement : inscription, équipe, points</td>
                            <td>Prénom, nom, contact, équipe, points</td>
                            <td>Exécution du service demandé par le participant</td>
                        </tr>
                        <tr>
                            <td>Retrouver ou recontacter un participant pendant l'événement</td>
                            <td>Contact</td>
                            <td>Exécution du service demandé</td>
                        </tr>
                        <tr>
                            <td>Afficher les classements publics</td>
                            <td>Prénom, nom, équipe, points</td>
                            <td>Exécution du service demandé (le classement fait partie du jeu)</td>
                        </tr>
                        <tr>
                            <td>Suivre le total collecté et les objectifs de dons</td>
                            <td>Points et sommes correspondantes</td>
                            <td>Intérêt légitime du BDH à organiser la collecte</td>
                        </tr>
                        <tr>
                            <td>Gérer l'espace organisateurs</td>
                            <td>Données des organisateurs</td>
                            <td>Intérêt légitime du BDH</td>
                        </tr>
                        <tr>
                            <td>Sécuriser le site : sessions, lutte contre les fausses inscriptions, diagnostic des incidents</td>
                            <td>Adresse IP, navigateur, journaux techniques</td>
                            <td>Intérêt légitime</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p>
                Le moyen de contact n'est utilisé pour aucune autre finalité : pas de prospection, pas de
                messages publicitaires, pas de transmission à des tiers.
            </p>

            <h2>4. Ce qui est visible publiquement</h2>
            <ul>
                <li><strong>Classement individuel de l'accueil</strong> : prénom, nom, équipe et points de chaque participant. Ce classement peut être consulté et parcouru par tout visiteur du site.</li>
                <li><strong>Écran diffusé pendant l'événement</strong> : prénom, initiale du nom, équipe et points.</li>
                <li><strong>Classement des équipes</strong> : nom et points de chaque équipe.</li>
            </ul>
            <p>Le moyen de contact n'est jamais affiché publiquement.</p>

            <h2>5. Qui a accès aux données</h2>
            <ul>
                <li><strong>Les organisateurs du BDH habilités</strong>, depuis l'espace organisateurs : prénom, nom, contact, équipe et points des participants.</li>
                <li><strong>Les membres habilités de l'AIR</strong>, uniquement pour l'administration technique, la maintenance et la sécurité du serveur.</li>
                <li><strong>OVH</strong>, hébergeur du serveur, en tant que prestataire technique.</li>
            </ul>
            <p>
                Les données ne sont ni vendues, ni transmises à d'autres organismes. Elles ne sont pas
                communiquées à l'AFM-Téléthon : seules les sommes collectées lui sont reversées. L'administration
                d'IMT Nord Europe n'a pas accès aux données du site.
            </p>

            <h2>6. Hébergement</h2>
            <p>
                Le site et ses données sont hébergés en France, sur le serveur de l'AIR chez
                <strong>OVH SAS</strong> (2 rue Kellermann, 59100 Roubaix). Aucune donnée n'est transférée hors de
                l'Union européenne. Le site n'utilise aucun service tiers : ses polices de caractères et ses
                images sont servies directement par le serveur.
            </p>

            <h2>7. Durées de conservation</h2>
            <ul>
                <li><strong>Données des participants et des organisateurs</strong> : supprimées un mois après la fin de l'événement. Seuls des totaux anonymes peuvent être conservés (somme collectée, points par équipe).</li>
                <li><strong>Sessions de navigation</strong> : elles expirent après 2 heures d'inactivité, puis sont effacées automatiquement.</li>
                <li><strong>Limitation des inscriptions</strong> : le compteur lié à l'adresse IP expire au bout d'une minute.</li>
                <li><strong>Journaux techniques du serveur</strong> : durée limitée nécessaire à la sécurité, et au plus jusqu'à la suppression des données du site.</li>
            </ul>
            <p>
                Un participant peut demander la suppression de son inscription avant ces échéances (voir la
                partie 10).
            </p>

            <h2>8. Sécurité</h2>
            <p>Le BDH et l'AIR mettent en place des mesures adaptées pour protéger les données, notamment :</p>
            <ul>
                <li>une connexion chiffrée (HTTPS) sur tout le site ;</li>
                <li>un espace organisateurs réservé aux personnes habilitées, protégé par mot de passe ;</li>
                <li>des mots de passe stockés uniquement sous forme hachée ;</li>
                <li>une limite au nombre d'inscriptions envoyées depuis une même adresse IP ;</li>
                <li>une sauvegarde de la base de données avant chaque mise à jour du site.</li>
            </ul>
            <p>
                Aucun système n'étant infaillible, le BDH ne peut garantir une sécurité absolue. En cas de
                violation de données, les mesures prévues par le RGPD seront prises.
            </p>

            <h2>9. Cookies</h2>
            <p>
                Le site n'utilise que des cookies indispensables à son fonctionnement. Il n'y a ni publicité, ni
                mesure d'audience, ni traceur de réseaux sociaux : aucun consentement n'est donc demandé.
            </p>
            <div class="texte-legal-tableau">
                <table>
                    <thead>
                        <tr><th>Cookie</th><th>Rôle</th><th>Durée</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Session</td>
                            <td>Maintenir la navigation et la connexion des organisateurs</td>
                            <td>2 heures</td>
                        </tr>
                        <tr>
                            <td>XSRF-TOKEN</td>
                            <td>Protéger les formulaires contre les envois frauduleux</td>
                            <td>2 heures</td>
                        </tr>
                        <tr>
                            <td>telethon_inscription</td>
                            <td>Se souvenir qu'une personne s'est inscrite depuis cet appareil, pour lui réafficher son équipe</td>
                            <td>60 jours</td>
                        </tr>
                        <tr>
                            <td>Connexion mémorisée</td>
                            <td>Garder un organisateur connecté (espace organisateurs uniquement)</td>
                            <td>Jusqu'à la déconnexion</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p>
                Ces cookies peuvent être supprimés à tout moment depuis les réglages du navigateur. Sur un appareil
                partagé, par exemple une tablette de stand, il est conseillé de les effacer après usage.
            </p>

            <h2>10. Droits des personnes</h2>
            <p>Conformément au RGPD et à la loi Informatique et Libertés, chacun dispose des droits suivants sur ses données :</p>
            <ul>
                <li>droit d'accès ;</li>
                <li>droit de rectification ;</li>
                <li>droit à l'effacement, notamment la suppression de son inscription ;</li>
                <li>droit à la limitation du traitement ;</li>
                <li>droit d'opposition, notamment à l'affichage dans les classements publics ;</li>
                <li>droit à la portabilité, lorsque les conditions sont réunies.</li>
            </ul>
            <p>
                Pour exercer ces droits, il suffit d'écrire à
                <a href="mailto:bdh-douai@etu.imt-nord-europe.fr" class="couleur">bdh-douai@etu.imt-nord-europe.fr</a>
                en indiquant le prénom, le nom et le moyen de contact utilisés à l'inscription. Des
                informations complémentaires peuvent être demandées en cas de doute sur l'identité du demandeur.
                Une réponse est apportée dans un délai d'un mois au plus.
            </p>
            <p>
                La suppression d'une inscription retire ses points des classements ; les sommes déjà collectées
                restent acquises au Téléthon.
            </p>

            <h2>11. Réclamation auprès de la CNIL</h2>
            <p>
                Une personne qui estime, après avoir contacté le BDH, que ses droits ne sont pas respectés peut
                adresser une réclamation à la Commission nationale de l'informatique et des libertés (CNIL) :
                <a href="https://www.cnil.fr" class="couleur" target="_blank" rel="noopener noreferrer">www.cnil.fr</a>.
            </p>

            <h2>12. Mineurs</h2>
            <p>
                L'inscription est ouverte à tous, y compris aux mineurs. Le site ne collecte que les données
                strictement nécessaires à la participation. Pour un mineur de moins de 15 ans, il est recommandé
                de s'inscrire avec l'accord d'un parent, qui peut exercer les droits décrits ci-dessus en son nom.
            </p>

            <h2>13. Modification de la politique</h2>
            <p>
                Cette politique peut être modifiée pour tenir compte de l'évolution du site ou de la réglementation.
                La version applicable est celle publiée sur le site.
            </p>

            <h2>14. Contact</h2>
            <p>
                BUREAU DE L'HUMANITAIRE DE L'IMT NORD EUROPE (BDH)<br>
                Courriel : <a href="mailto:bdh-douai@etu.imt-nord-europe.fr" class="couleur">bdh-douai@etu.imt-nord-europe.fr</a>
            </p>

        </section>
    </main>

@endsection
