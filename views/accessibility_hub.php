<?php
$pictograms = [
    [
        'icon'   => 'fa-ear-deaf',
        'title'  => 'Sourd / Malentendant',
        'hint'   => 'Présentation au médecin',
        'phrase' => 'Bonjour docteur, je suis sourd ou malentendant. Merci de parler face à moi et lentement afin que je puisse lire les sous-titres.',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-hand-point-right',
        'title'  => 'Douleur ici',
        'hint'   => 'Localiser une douleur',
        'phrase' => 'J’ai une douleur à cet endroit précis. Je peux vous la montrer sur le schéma du corps humain.',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-temperature-high',
        'title'  => 'Fièvre',
        'hint'   => 'Température élevée',
        'phrase' => 'J’ai de la fièvre et des frissons depuis récemment.',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-triangle-exclamation',
        'title'  => 'Allergie',
        'hint'   => 'Médicaments / Aliments',
        'phrase' => 'Attention docteur, j’ai des allergies médicales importantes. Veuillez consulter ma Carte Santé ICE.',
        'urgent' => true,
    ],
    [
        'icon'   => 'fa-file-prescription',
        'title'  => 'Ordonnance écrite',
        'hint'   => 'Posologie détaillée',
        'phrase' => 'Pouvez-vous écrire clairement la posologie et les horaires de prise sur l’ordonnance, s’il vous plaît ?',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-id-card-clip',
        'title'  => 'Carte Santé ICE',
        'hint'   => 'Antécédents & contacts',
        'phrase' => 'Voici ma Carte Santé d’urgence ICE contenant mon groupe sanguin, mes traitements et mes contacts.',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-truck-medical',
        'title'  => 'Urgence 190',
        'hint'   => 'Aide immédiate SAMU',
        'phrase' => 'C’est une urgence médicale ! J’ai besoin d’aide immédiatement ou d’appeler le SAMU 190.',
        'urgent' => true,
    ],
    [
        'icon'   => 'fa-check-double',
        'title'  => 'Oui / Non',
        'hint'   => 'Réponse rapide',
        'phrase' => 'Oui, je confirme. Si ce n’est pas le cas, je vais vous faire signe que non.',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-rotate-left',
        'title'  => 'Répéter plus lentement',
        'hint'   => 'Demander de répéter',
        'phrase' => 'Je n’ai pas bien compris. Pouvez-vous répéter plus lentement ou écrire les mots clés ?',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-hands',
        'title'  => 'Interprète LSF / LST',
        'hint'   => 'Langue des signes',
        'phrase' => 'J’ai besoin d’un interprète en langue des signes tunisienne ou française pour cette consultation.',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-pills',
        'title'  => 'Pharmacie',
        'hint'   => 'Traitement & renouvellement',
        'phrase' => 'Je dois récupérer ou renouveler mon traitement à la pharmacie.',
        'urgent' => false,
    ],
    [
        'icon'   => 'fa-heart',
        'title'  => 'Merci beaucoup',
        'hint'   => 'Remercier le praticien',
        'phrase' => 'Merci beaucoup docteur pour votre écoute, votre patience et votre bienveillance.',
        'urgent' => false,
    ],
];
?>

<section class="a11y-hub-hero" aria-labelledby="a11y-hub-title">
    <div>
        <div class="badge-row">
            <span class="badge badge-danger"><i class="fa-solid fa-universal-access" aria-hidden="true"></i> ODD 3 &amp; ODD 10</span>
            <span class="badge badge-info">Mode Consultation Inclusive</span>
            <span class="badge badge-success">100% Hors-ligne / Navigateur</span>
        </div>
        <h1 id="a11y-hub-title">Accessibilité &amp; Soins Inclusifs</h1>
        <p>
            Espace dédié aux patients sourds, malentendants, muets, malvoyants, dyslexiques ou âgés :
            transcrivez la voix du médecin en sous-titres géants et communiquez en un clic grâce au tableau médical visuel.
        </p>
    </div>
    <div class="a11y-hub-quicklinks">
        <a href="index.php?action=body_map" class="btn btn-primary">
            <i class="fa-solid fa-person" aria-hidden="true"></i> Corps Humain 3D (Montrer la douleur)
        </a>
        <a href="index.php?action=medical_passport" class="btn btn-outline">
            <i class="fa-solid fa-id-card-clip" aria-hidden="true"></i> Ma Carte Santé ICE
        </a>
    </div>
</section>

<div class="a11y-hub-grid">
    <!-- GAUCHE : SOUS-TITRES EN DIRECT (VOIX DU MEDECIN -> TEXTE) -->
    <section class="a11y-panel" aria-labelledby="a11y-stt-heading">
        <div class="a11y-panel-head">
            <div>
                <h2 id="a11y-stt-heading">
                    <i class="fa-solid fa-closed-captioning" aria-hidden="true"></i>
                    Sous-titres en direct
                </h2>
                <p>Voix du médecin &rarr; Texte géant à fort contraste (fr-FR).</p>
            </div>
            <span id="a11y-stt-status" class="a11y-stt-status" role="status" aria-live="polite">Prêt</span>
        </div>

        <div class="a11y-stt-controls">
            <button type="button" id="a11y-stt-start" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-microphone" aria-hidden="true"></i> Démarrer les sous-titres
            </button>
            <button type="button" id="a11y-stt-stop" class="btn btn-outline btn-sm" disabled>
                <i class="fa-solid fa-stop" aria-hidden="true"></i> Arrêter
            </button>
            <button type="button" id="a11y-stt-clear" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-eraser" aria-hidden="true"></i> Effacer
            </button>
            <button type="button" id="a11y-stt-copy" class="btn btn-outline btn-sm">
                <i class="fa-regular fa-copy" aria-hidden="true"></i> Copier
            </button>
        </div>

        <div id="a11y-captions-box" class="a11y-captions-box" role="region" aria-label="Zone de sous-titres en direct" aria-live="polite">
            <span class="a11y-captions-placeholder">Appuyez sur « Démarrer les sous-titres » pour transcrire la voix du médecin en temps réel…</span>
        </div>

        <div id="a11y-stt-fallback" class="a11y-stt-fallback" hidden>
            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
            Votre navigateur ne prend pas en charge la reconnaissance vocale Web Speech API.
            Utilisez Google Chrome ou Microsoft Edge pour activer la transcription en direct, ou utilisez le tableau de communication ci-contre.
        </div>
    </section>

    <!-- DROITE : TABLEAU MEDICAL VISUEL & SYNTHESE VOCALE (PATIENT -> MEDECIN) -->
    <section class="a11y-panel" aria-labelledby="a11y-tts-heading">
        <div class="a11y-panel-head">
            <div>
                <h2 id="a11y-tts-heading">
                    <i class="fa-solid fa-volume-high" aria-hidden="true"></i>
                    Parler à ma place (Synthèse vocale)
                </h2>
                <p>Patient &rarr; Médecin : touchez un pictogramme pour lire la phrase médicale à haute voix.</p>
            </div>
        </div>

        <div class="a11y-picto-grid" role="group" aria-label="Tableau de communication médicale visuelle">
            <?php foreach ($pictograms as $picto): ?>
                <button type="button"
                        class="a11y-picto-card js-a11y-picto <?= $picto['urgent'] ? 'a11y-picto-card--urgent' : '' ?>"
                        data-phrase="<?= htmlspecialchars($picto['phrase'], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid <?= htmlspecialchars($picto['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                    <strong><?= htmlspecialchars($picto['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <small><?= htmlspecialchars($picto['hint'], ENT_QUOTES, 'UTF-8') ?></small>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="a11y-tts-bar">
            <label for="a11y-tts-input" class="visually-hidden">Écrire un message à lire à haute voix au médecin</label>
            <input type="text"
                   id="a11y-tts-input"
                   class="a11y-tts-input"
                   placeholder="Écrivez un message personnalisé pour le médecin…">
            <button type="button" id="a11y-tts-speak" class="btn btn-primary">
                <i class="fa-solid fa-volume-high" aria-hidden="true"></i> Lire à haute voix
            </button>
        </div>

        <div id="a11y-spoken-banner" class="a11y-spoken-banner" role="status" aria-live="polite">
            Sélectionnez un pictogramme ou saisissez un texte ci-dessus pour le prononcer.
        </div>
    </section>
</div>
