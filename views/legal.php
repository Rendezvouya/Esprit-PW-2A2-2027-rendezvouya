<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
?>

<div class="mb-16">
    <a href="index.php?action=home" class="back-link">&larr; Retour à l'accueil</a>
</div>

<header class="page-header">
    <div class="badge-row mb-16">
        <span class="badge badge-danger"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Conformité Tunisie</span>
        <span class="badge badge-info">CNOM · Décret n° 93-1155</span>
        <span class="badge badge-success">INPDP · Loi n° 2004-63</span>
    </div>
    <h1>Conformité CNOM, Protection INPDP &amp; Mentions Légales</h1>
    <p>Cadre déontologique médical tunisien, gouvernance des données personnelles, limites de l'orientation IA et licences open source de la plateforme Rendezvouya.</p>
</header>

<section class="card mb-24" id="urgence-vitale" aria-labelledby="legal-emergency-title">
    <div class="section-title">
        <h2 id="legal-emergency-title">
            <i class="fa-solid fa-truck-medical text-red" aria-hidden="true"></i>
            Urgences vitales en Tunisie
        </h2>
        <span class="badge badge-danger mono">SAMU 190 · Protection Civile 198</span>
    </div>
    <p class="prose">
        Rendezvouya n'est pas un service d'urgence médicale. En cas de douleur thoracique, détresse respiratoire,
        perte de connaissance, hémorragie ou toute urgence vitale, appelez immédiatement le
        <strong class="mono">SAMU 190</strong> ou la <strong class="mono">Protection Civile 198</strong>, ou rendez-vous
        aux urgences hospitalières les plus proches.
    </p>
</section>

<section class="card mb-24" id="cnom" aria-labelledby="legal-cnom-title">
    <div class="section-title">
        <h2 id="legal-cnom-title">
            <i class="fa-solid fa-scale-balanced text-red" aria-hidden="true"></i>
            1. Code de Déontologie Médicale Tunisien (Décret n° 93-1155 &amp; CNOM)
        </h2>
        <span class="badge badge-info">Décret n° 93-1155 du 17 mai 1993</span>
    </div>
    <p class="prose">
        Conformément au Code de Déontologie Médicale promulgué par le <strong>Décret n° 93-1155 du 17 mai 1993</strong>
        et aux directives du <strong>Conseil National de l'Ordre des Médecins de Tunisie (CNOM)</strong>, la médecine ne doit
        en aucun cas être pratiquée comme un commerce et toute publicité comparative ou notation publique des praticiens est interdite.
    </p>
    <dl class="detail-list">
        <dt>Interdiction de notation publique et de classement</dt>
        <dd>
            Rendezvouya n'affiche <strong>aucune note étoilée publique</strong>, aucun score moyen ni aucun classement commercial
            des médecins dans l'annuaire, sur les fiches praticiens ou dans le comparateur factuel.
        </dd>
        <dt>Informations strictement factuelles</dt>
        <dd>
            Seules les données objectives et vérifiables sont présentées : inscription CNOM, spécialité, titres universitaires,
            coordonnées du cabinet, horaires, conventionnement CNAM et <strong>tarifs réglementés CNOM</strong>.
        </dd>
        <dt>Retour Qualité Confidentiel (usage interne)</dt>
        <dd>
            Les patients ayant terminé une consultation peuvent transmettre un <strong>Retour Qualité Confidentiel</strong>
            (accueil, ponctualité, organisation). Ces retours ne sont jamais publiés et restent strictement réservés au médecin
            concerné et à l'administration qualité.
        </dd>
    </dl>
</section>

<section class="card mb-24" id="inpdp" aria-labelledby="legal-inpdp-title">
    <div class="section-title">
        <h2 id="legal-inpdp-title">
            <i class="fa-solid fa-shield-halved text-red" aria-hidden="true"></i>
            2. Protection des Données Personnelles (INPDP — Loi organique n° 2004-63)
        </h2>
        <span class="badge badge-success">Loi organique n° 2004-63 du 27 juillet 2004</span>
    </div>
    <p class="prose">
        Le traitement des données personnelles sur Rendezvouya s'aligne sur les principes de la
        <strong>Loi organique n° 2004-63 du 27 juillet 2004</strong> relative à la protection des données à caractère personnel,
        sous le cadre de référence de l'<strong>Instance Nationale de Protection des Données Personnelles (INPDP)</strong>.
    </p>
    <dl class="detail-list">
        <dt>Sécurité des identifiants</dt>
        <dd>
            Les mots de passe sont chiffrés de manière irréversible par hachage sécurisé (<code class="mono">bcrypt</code>) et
            toutes les actions sensibles sont protégées par jetons anti-CSRF et requêtes SQL préparées.
        </dd>
        <dt>Anonymisation des questions médicales</dt>
        <dd>
            Les questions posées dans l'espace Questions &amp; Réponses publiques sont strictement anonymisées : l'identité du patient
            n'est pas divulguée publiquement.
        </dd>
        <dt>Minimisation &amp; exclusion des données de santé (PHI) des exports CSV</dt>
        <dd>
            Les données médicales sensibles (motifs détaillés, notes cliniques et informations de santé protégées — PHI)
            sont volontairement exclues des exports CSV administratifs afin d'éviter toute exposition accidentelle hors plateforme.
        </dd>
        <dt>Droits des personnes concernées</dt>
        <dd>
            Tout utilisateur dispose d'un <strong>droit d'accès</strong>, de <strong>rectification</strong> et
            <strong>d'effacement</strong> de ses données personnelles depuis son espace personnel ou sur demande auprès de
            l'administration de la plateforme.
        </dd>
    </dl>
</section>

<section class="card mb-24" id="ia-responsabilite" aria-labelledby="legal-ai-title">
    <div class="section-title">
        <h2 id="legal-ai-title">
            <i class="fa-solid fa-cube text-red" aria-hidden="true"></i>
            3. Responsabilité IA, Studio Anatomie 3D &amp; Urgences Vitales
        </h2>
        <span class="badge badge-warning">Outil d'orientation uniquement</span>
    </div>
    <p class="prose">
        Le <strong>Studio Anatomie 3D IA</strong> et l'assistant de triage de Rendezvouya constituent exclusivement des
        <strong>outils d'orientation</strong> destinés à aider le patient à localiser une zone anatomique et à identifier
        la spécialité médicale appropriée avant la prise de rendez-vous.
    </p>
    <dl class="detail-list">
        <dt>Absence de diagnostic médical</dt>
        <dd>
            Les résultats affichés ne constituent en aucun cas un diagnostic médical, un avis thérapeutique ni une prescription.
            Seul un médecin inscrit au CNOM est habilité à poser un diagnostic lors d'une consultation.
        </dd>
        <dt>Conduite en cas d'urgence vitale</dt>
        <dd>
            Ne recourez jamais au triage 3D ou à la prise de rendez-vous en ligne en situation d'urgence. Composez immédiatement
            le <strong class="mono">190 (SAMU)</strong> ou le <strong class="mono">198 (Protection Civile)</strong>.
        </dd>
    </dl>
</section>

<section class="card mb-24" id="attributions" aria-labelledby="legal-oss-title">
    <div class="section-title">
        <h2 id="legal-oss-title">
            <i class="fa-solid fa-code-branch text-red" aria-hidden="true"></i>
            4. Attributions Open Source &amp; Crédits
        </h2>
        <span class="badge badge-info">Licences libres</span>
    </div>
    <dl class="detail-list">
        <dt>Z-Anatomy (Atlas anatomique 3D)</dt>
        <dd>
            Modèles anatomiques 3D dérivés du projet <strong>Z-Anatomy</strong>, distribués sous licence
            <strong>Creative Commons Attribution-ShareAlike 4.0 International (CC BY-SA 4.0)</strong>.
        </dd>
        <dt>OpenStreetMap &amp; Leaflet</dt>
        <dd>
            Cartographie des cabinets, cliniques et pharmacies de garde fournie par les contributeurs
            <strong>OpenStreetMap</strong> (licence ODbL) et affichée via la bibliothèque open source
            <strong>Leaflet</strong> (licence BSD-2-Clause).
        </dd>
        <dt>Cadre académique</dt>
        <dd>
            Rendezvouya — Projet Technologies Web 2A, ESPRIT 2026-2027.
        </dd>
    </dl>
</section>
