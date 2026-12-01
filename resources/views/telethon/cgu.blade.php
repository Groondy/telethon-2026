@extends('layouts.telethon')

@section('titre', "Conditions générales d'utilisation")

@section('content')

    <main id="main-content">
        <section class="texte-legal">

            <h1>Conditions générales d'utilisation</h1>
            <p class="texte-legal-date">Dernière mise à jour : 30 novembre 2026</p>

            <h2>1. Présentation du site</h2>
            <p>
                Le site <strong>telethon.imt-ne.fr</strong> accompagne la semaine du Téléthon 2026 organisée à
                IMT Nord Europe. Il permet de s'inscrire à l'événement, d'être réparti dans une équipe, de suivre
                les points gagnés, les classements des équipes et des participants, ainsi que les objectifs de dons.
            </p>
            <p>
                Les sommes collectées pendant l'événement sont reversées au Téléthon. Aucun paiement n'est réalisé
                sur le site : les achats et les dons se font sur place, auprès des organisateurs.
            </p>

            <h2>2. Éditeur et hébergement</h2>
            <p>
                Le site est édité par le <strong>BUREAU DE L'HUMANITAIRE DE L'IMT NORD EUROPE</strong> (BDH),
                association régie par la loi du 1er juillet 1901, immatriculée sous le numéro RNA
                <strong>W593000469</strong>, dont le siège est situé à Douai.
            </p>
            <p>Contact : <a href="mailto:bdh-douai@etu.imt-nord-europe.fr" class="couleur">bdh-douai@etu.imt-nord-europe.fr</a></p>
            <p>
                Le site est hébergé sur le serveur de l'AIR, le club informatique d'IMT Nord Europe, chez
                <strong>OVH SAS</strong>, 2 rue Kellermann, 59100 Roubaix, France.
            </p>

            <h2>3. Acceptation des conditions</h2>
            <p>
                Les présentes conditions générales d'utilisation (CGU) fixent les règles d'utilisation du site.
                L'inscription à l'événement implique de les avoir lues et acceptées. La personne qui ne les accepte
                pas ne doit pas s'inscrire ; elle peut tout de même consulter les pages publiques du site.
            </p>

            <h2>4. Inscription</h2>
            <p>L'inscription est ouverte à tous, gratuitement, sans création de compte.</p>
            <ul>
                <li>Elle demande un prénom, un nom et un moyen de contact (numéro de téléphone ou adresse électronique, par exemple).</li>
                <li>Une personne ne peut s'inscrire qu'une seule fois : un même prénom et nom ne peuvent pas être inscrits deux fois.</li>
                <li>Les informations fournies doivent être exactes. Il est interdit d'inscrire une autre personne sans son accord ou d'utiliser une fausse identité.</li>
                <li>L'équipe est attribuée automatiquement, parmi les équipes les moins remplies.</li>
            </ul>
            <p>
                Les organisateurs peuvent aussi inscrire une personne depuis leur espace, à sa demande, par exemple
                sur un stand.
            </p>

            <h2>5. Points et classements</h2>
            <ul>
                <li>Les points sont ajoutés uniquement par les organisateurs.</li>
                <li>Un achat ou un don rapporte des points : 100 points correspondent à 1 € collecté.</li>
                <li>Certaines activités rapportent des points sans contrepartie en argent.</li>
                <li>Les organisateurs peuvent corriger ou retirer des points en cas d'erreur, de fraude ou de non-respect des présentes CGU.</li>
            </ul>
            <p>
                Les classements sont publics : le classement individuel de l'accueil affiche le
                <strong>prénom et le nom</strong> des participants avec leur équipe et leurs points ; l'écran
                diffusé pendant l'événement affiche le prénom et l'initiale du nom. Le moyen de contact
                n'est jamais affiché publiquement.
            </p>
            <p>
                Les classements ont un but ludique. Les éventuelles récompenses sont annoncées par les organisateurs,
                qui tranchent en cas de litige sur les points.
            </p>

            <h2>6. Espace organisateurs</h2>
            <p>
                L'espace organisateurs est réservé aux membres du BDH habilités, qui s'y connectent avec un
                identifiant et un mot de passe personnels. Ils s'engagent à :
            </p>
            <ul>
                <li>ne pas partager leurs identifiants ;</li>
                <li>n'utiliser les données des participants que pour l'organisation de l'événement ;</li>
                <li>ne pas copier, exporter ou transmettre ces données à des personnes non autorisées ;</li>
                <li>signaler sans délai toute perte d'identifiants ou utilisation anormale des données.</li>
            </ul>

            <h2>7. Règles de comportement</h2>
            <p>Il est notamment interdit :</p>
            <ul>
                <li>de créer de fausses inscriptions ou d'inscrire des personnes en masse, notamment avec un script ;</li>
                <li>d'usurper l'identité d'une autre personne ;</li>
                <li>de tenter de contourner les contrôles d'accès ou d'accéder à l'espace organisateurs sans autorisation ;</li>
                <li>de rechercher ou d'exploiter une faille de sécurité, ou de perturber le fonctionnement du site ;</li>
                <li>de collecter les données affichées sur le site à d'autres fins que la participation à l'événement.</li>
            </ul>
            <p>
                Une inscription qui ne respecte pas ces règles peut être supprimée, avec les points associés,
                sans préjudice d'éventuelles poursuites.
            </p>

            <h2>8. Données personnelles</h2>
            <p>
                La collecte et l'utilisation des données personnelles, leur durée de conservation et les droits des
                participants sont décrites dans la
                <a href="{{ route('confidentialite') }}" class="couleur">politique de confidentialité</a>.
            </p>

            <h2>9. Disponibilité du site</h2>
            <p>
                Le site est mis en ligne pour la durée de l'événement. Le BDH et l'AIR s'efforcent de le maintenir
                accessible, sans pouvoir garantir l'absence d'interruption ou d'erreur, notamment lors d'opérations
                de maintenance, de mises à jour ou d'incidents techniques. Le site peut être fermé après l'événement.
            </p>

            <h2>10. Responsabilité</h2>
            <p>
                Chaque utilisateur est responsable de l'utilisation qu'il fait du site et des informations qu'il
                fournit. Dans les limites autorisées par la loi, le BDH ne peut être tenu responsable des dommages
                résultant d'une mauvaise utilisation du site, d'une indisponibilité temporaire ou d'un événement
                échappant à son contrôle. Aucune clause des présentes CGU n'a pour effet d'exclure une
                responsabilité qui ne peut légalement l'être.
            </p>

            <h2>11. Suppression d'une inscription</h2>
            <p>
                Un participant peut demander à tout moment la suppression de son inscription en écrivant à
                <a href="mailto:bdh-douai@etu.imt-nord-europe.fr" class="couleur">bdh-douai@etu.imt-nord-europe.fr</a>.
                Ses points sont alors retirés des classements. Les sommes déjà collectées restent acquises au Téléthon.
            </p>

            <h2>12. Modification des CGU</h2>
            <p>
                Les présentes CGU peuvent être modifiées pour tenir compte de l'évolution du site ou de l'événement.
                La version applicable est celle publiée sur le site au moment de son utilisation.
            </p>

            <h2>13. Droit applicable</h2>
            <p>
                Les présentes CGU sont soumises au droit français. En cas de différend, une solution amiable sera
                recherchée en priorité ; à défaut, le litige sera porté devant les juridictions compétentes.
            </p>

            <h2>14. Contact</h2>
            <p>
                BUREAU DE L'HUMANITAIRE DE L'IMT NORD EUROPE (BDH)<br>
                Courriel : <a href="mailto:bdh-douai@etu.imt-nord-europe.fr" class="couleur">bdh-douai@etu.imt-nord-europe.fr</a>
            </p>

        </section>
    </main>

@endsection
