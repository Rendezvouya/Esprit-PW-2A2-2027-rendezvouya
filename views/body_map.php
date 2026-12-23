<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$pageTitle = (string) ($pageTitle ?? 'Studio Anatomie 3D & Assistant IA — Rendezvouya');
$currentPage = (string) ($currentPage ?? 'body_map');
$basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$safeBasePath = $e($basePath);
$safeCsrf = $e((string) ($csrfToken ?? ($_SESSION['csrf_token'] ?? '')));

ob_start();
?>
<link rel="stylesheet" href="<?= $safeBasePath ?>/assets/css/body-map.css?v=6">

<section class="bm-studio-header" aria-labelledby="bm-heading">
    <div>
        <span class="bm-eyebrow">
            <span class="live-radar-pulse live-radar-pulse--coral" aria-hidden="true"></span>
            Atlas Z-Anatomy 7 Systèmes &amp; Assistant Clinique IA
        </span>
        <h1 id="bm-heading">Studio Anatomie 3D &amp; Triage IA</h1>
        <p class="bm-studio-subtitle">
            Explorez les 7 systèmes anatomiques (squelette, muscles, organes, cerveau &amp; nerfs, cœur &amp; vaisseaux, articulations, lymphatique), sélectionnez une ou plusieurs structures exactes et lancez l'analyse IA.
        </p>
    </div>

    <div class="bm-header-actions">
        <a href="index.php?action=pharmacies" class="bm-btn-pharmacy">
            <span class="live-radar-pulse" aria-hidden="true"></span>
            Pharmacies de garde
        </a>
        <a href="tel:190" class="bm-emergency-pill" aria-label="Appeler le 190 SAMU en cas d'urgence vitale">
            <span class="live-radar-pulse live-radar-pulse--coral" aria-hidden="true"></span>
            Urgence vitale : 190 SAMU
        </a>
    </div>
</section>

<div class="bm-studio-grid">
    <!-- LEFT: 7-Layer Z-Anatomy 3D Viewport -->
    <section class="bm-viewport-card" aria-label="Atlas anatomique 3D interactif Z-Anatomy">
        <!-- Instant Body Part Search Bar -->
        <div class="bm-search-bar">
            <div class="bm-search-input-wrap">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input
                    type="search"
                    id="bm-part-search"
                    class="bm-search-input"
                    placeholder="Rechercher une partie du corps (ex : cerveau, cœur, fémur, genou, estomac, pectoral...)"
                    autocomplete="off"
                    aria-label="Rechercher une structure anatomique en 3D"
                    aria-autocomplete="list"
                    aria-controls="bm-search-dropdown"
                >
                <button type="button" id="bm-search-clear" class="bm-search-clear" aria-label="Effacer la recherche">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div id="bm-search-dropdown" class="bm-search-dropdown" role="listbox" aria-label="Résultats anatomiques"></div>
        </div>

        <!-- Barre d'outils : 7 couches anatomiques + X-Ray -->
        <div class="bm-hud-top">
            <div class="bm-layer-pills" role="group" aria-label="Systèmes anatomiques affichés">
                <button type="button" class="bm-layer-pill is-active" data-layer="skeletal" aria-pressed="true">
                    <i class="fa-solid fa-bone" aria-hidden="true"></i> Squelette
                </button>
                <button type="button" class="bm-layer-pill is-active" data-layer="muscular" aria-pressed="true">
                    <i class="fa-solid fa-person" aria-hidden="true"></i> Muscles
                </button>
                <button type="button" class="bm-layer-pill" data-layer="visceral" aria-pressed="false">
                    <i class="fa-solid fa-lungs" aria-hidden="true"></i> Organes
                </button>
                <button type="button" class="bm-layer-pill" data-layer="nervous" aria-pressed="false">
                    <i class="fa-solid fa-brain" aria-hidden="true"></i> Cerveau &amp; Nerfs
                </button>
                <button type="button" id="bm-toggle-nerves" class="bm-layer-pill" aria-pressed="false" title="Masquer uniquement les nerfs périphériques tout en gardant le cerveau">
                    <i class="fa-solid fa-bolt-lightning" aria-hidden="true"></i> <span>Masquer nerfs</span>
                </button>
                <button type="button" class="bm-layer-pill" data-layer="cardiovascular" aria-pressed="false">
                    <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i> Cœur &amp; Vaisseaux
                </button>
                <button type="button" class="bm-layer-pill" data-layer="joints" aria-pressed="false">
                    <i class="fa-solid fa-link" aria-hidden="true"></i> Articulations
                </button>
                <button type="button" class="bm-layer-pill" data-layer="lymphatic" aria-pressed="false">
                    <i class="fa-solid fa-shield-virus" aria-hidden="true"></i> Lymphatique
                </button>
                <button type="button" class="bm-layer-pill" data-layer="xray" aria-pressed="false">
                    <i class="fa-solid fa-radiation" aria-hidden="true"></i> Bio-Scan X-Ray
                </button>
            </div>

            <div class="bm-camera-tools">
                <button type="button" id="bm-toggle-hud" class="bm-icon-btn" title="Masquer les panneaux flottants" aria-label="Masquer ou afficher les panneaux flottants" aria-pressed="false">
                    <i class="fa-solid fa-eye-slash" aria-hidden="true"></i>
                </button>
                <button type="button" id="bm-reset-camera" class="bm-icon-btn" title="Réinitialiser la caméra" aria-label="Réinitialiser la vue 3D">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div
            id="bm-canvas-stage"
            class="bm-canvas-stage"
            data-csrf-token="<?= $safeCsrf ?>"
            data-skeletal-url="<?= $safeBasePath ?>/assets/models/skeletal.glb"
            data-muscular-url="<?= $safeBasePath ?>/assets/models/muscular.glb"
            data-visceral-url="<?= $safeBasePath ?>/assets/models/visceral.glb"
            data-nervous-url="<?= $safeBasePath ?>/assets/models/nervous.glb"
            data-cardiovascular-url="<?= $safeBasePath ?>/assets/models/cardiovascular.glb"
            data-joints-url="<?= $safeBasePath ?>/assets/models/joints.glb"
            data-lymphatic-url="<?= $safeBasePath ?>/assets/models/lymphatic.glb"
        >
            <!-- On-Demand Layer Loading Indicator -->
            <div id="bm-layer-loading-toast" class="bm-layer-loading-toast" role="status" aria-live="polite">
                <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i>
                <span id="bm-layer-loading-text">Chargement de la couche...</span>
            </div>

            <!-- Hover Tooltip for Exact Anatomical Structure -->
            <div id="bm-3d-tooltip" class="bm-3d-tooltip" role="tooltip" aria-hidden="true"></div>

            <!-- Floating Multi-Selection & Peel-Layer HUD -->
            <div id="bm-structure-hud" class="bm-structure-hud" aria-live="polite">
                <div class="bm-structure-meta">
                    <span>Multi-sélection 3D (<span id="bm-hud-sel-count">0</span>)</span>
                    <span id="bm-structure-system" class="bm-structure-system">Atlas 7 Systèmes</span>
                </div>
                <div id="bm-structure-name" class="bm-structure-name">Cliquez sur une ou plusieurs structures</div>
                <div id="bm-hud-chips" class="bm-selected-chips-tray"></div>
                <div class="bm-structure-actions">
                    <button type="button" id="bm-peel-btn" class="bm-peel-btn" disabled>
                        <i class="fa-solid fa-eye-slash" aria-hidden="true"></i>
                        Masquer dernière couche
                    </button>
                    <button type="button" id="bm-restore-peel-btn" class="bm-peel-btn bm-peel-btn--restore" style="display: none;">
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                        Tout réafficher (<span id="bm-peel-count">0</span>)
                    </button>
                    <button type="button" id="bm-clear-sel-hud" class="bm-peel-btn" style="display: none;">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        Tout effacer
                    </button>
                </div>
            </div>

            <!-- Quick Anatomical Camera Presets Bar -->
            <div class="bm-camera-presets" role="group" aria-label="Vues caméra anatomiques rapides">
                <button type="button" class="bm-camera-preset-btn is-active" data-preset="full" aria-pressed="true">
                    <i class="fa-solid fa-child" aria-hidden="true"></i> Corps entier
                </button>
                <button type="button" class="bm-camera-preset-btn" data-preset="head" aria-pressed="false">
                    <i class="fa-solid fa-brain" aria-hidden="true"></i> Tête &amp; Cerveau
                </button>
                <button type="button" class="bm-camera-preset-btn" data-preset="thorax" aria-pressed="false">
                    <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i> Thorax &amp; Cœur
                </button>
                <button type="button" class="bm-camera-preset-btn" data-preset="abdomen" aria-pressed="false">
                    <i class="fa-solid fa-lungs" aria-hidden="true"></i> Abdomen
                </button>
                <button type="button" class="bm-camera-preset-btn" data-preset="back" aria-pressed="false">
                    <i class="fa-solid fa-bone" aria-hidden="true"></i> Dos &amp; Colonne
                </button>
                <button type="button" class="bm-camera-preset-btn" data-preset="legs" aria-pressed="false">
                    <i class="fa-solid fa-person-walking" aria-hidden="true"></i> Genoux &amp; Jambes
                </button>
            </div>

            <!-- Initial Boot Loading Overlay -->
            <div id="bm-stage-status" class="bm-stage-status">
                <div class="bm-loader-ring" aria-hidden="true"></div>
                <span id="bm-stage-status-text">Chargement de l'atlas anatomique Z-Anatomy 3D...</span>
            </div>
        </div>

        <!-- Bottom Muscle Layer & Skeleton Transparency Controls -->
        <div class="bm-hud-bottom">
            <div class="bm-muscle-control-row">
                <div class="bm-sliders-grid">
                    <div class="bm-slider-wrap">
                        <label for="bm-muscle-slider" class="bm-slider-label" title="Reconstruction des pieds vers la tête">
                            <span>Couche musculaire</span>
                            <span id="bm-muscle-value" class="bm-slider-value">45%</span>
                        </label>
                        <input
                            type="range"
                            id="bm-muscle-slider"
                            class="bm-range"
                            min="0"
                            max="100"
                            value="45"
                            aria-label="Pourcentage de reconstruction musculaire"
                        >
                    </div>

                    <div class="bm-slider-wrap">
                        <label for="bm-skeleton-opacity-slider" class="bm-slider-label" title="Baissez la valeur pour voir le cerveau et les organes">
                            <span>Transparence Squelette</span>
                            <span id="bm-skeleton-opacity-value" class="bm-slider-value">100%</span>
                        </label>
                        <input
                            type="range"
                            id="bm-skeleton-opacity-slider"
                            class="bm-range bm-range--bone"
                            min="20"
                            max="100"
                            value="100"
                            aria-label="Opacité du squelette de 20 à 100 pour cent"
                        >
                    </div>
                </div>

                <button type="button" id="bm-animate-buildup" class="bm-animate-btn">
                    <i class="fa-solid fa-play" aria-hidden="true"></i>
                    Animer la reconstruction
                </button>
            </div>

            <div class="bm-viewport-hint">
                <span><i class="fa-solid fa-hand-pointer" aria-hidden="true"></i> Cliquez plusieurs structures pour les cumuler dans l'analyse IA</span>
                <span class="bm-attribution">Atlas : <a href="https://www.z-anatomy.com/" target="_blank" rel="noopener noreferrer">Z-Anatomy</a> (CC BY-SA 4.0)</span>
            </div>
        </div>
    </section>

    <!-- RIGHT: Rendezvouya AI Clinical Assistant Panel -->
    <aside class="bm-triage-panel" aria-label="Assistant clinique IA Rendezvouya">
        <!-- Step 1: Multi-Selected 3D Parts for AI -->
        <section class="bm-card">
            <div class="bm-card-header">
                <h2 class="bm-card-title">
                    <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                    <span>Parties sélectionnées pour l'IA (<span id="bm-ai-sel-count">0</span>)</span>
                </h2>
                <button type="button" id="bm-clear-sel-panel" class="bm-clear-all-link" style="display: none;">Tout effacer</button>
            </div>

            <div id="bm-panel-chips" class="bm-selected-chips-tray">
                <span class="bm-empty-selection-hint">Cliquez sur le modèle 3D ou utilisez la barre de recherche (ex : cerveau, cœur, genou...) pour sélectionner vos zones douloureuses.</span>
            </div>
        </section>

        <!-- Step 2: Free-Text Symptoms + Intensity + Duration + Submit -->
        <section class="bm-card">
            <div class="bm-card-header">
                <h2 class="bm-card-title">
                    <i class="fa-solid fa-notes-medical" aria-hidden="true"></i>
                    Décrivez vos symptômes
                </h2>
                <span class="bm-step-tag">ASSISTANT IA</span>
            </div>

            <div class="bm-field">
                <div class="bm-field-head">
                    <label for="bm-ai-input">Ressenti détaillé</label>
                </div>
                <textarea
                    id="bm-ai-input"
                    class="bm-ai-textarea"
                    placeholder="Décrivez ce que vous ressentez sur les parties sélectionnées (ex : douleur lancinante au cœur et engourdissement du bras gauche depuis ce matin, fièvre...)"
                ></textarea>
            </div>

            <div class="bm-field">
                <div class="bm-field-head">
                    <span>Symptômes rapides (clic pour ajouter)</span>
                </div>
                <div id="bm-quick-symptoms" class="bm-symptom-chips" role="group" aria-label="Symptômes rapides">
                    <button type="button" class="bm-symptom-chip" data-symptom="Douleur lancinante" aria-pressed="false">Douleur lancinante</button>
                    <button type="button" class="bm-symptom-chip" data-symptom="Oppression / gêne" aria-pressed="false">Oppression / gêne</button>
                    <button type="button" class="bm-symptom-chip" data-symptom="Engourdissement / fourmillements" aria-pressed="false">Engourdissement / fourmillements</button>
                    <button type="button" class="bm-symptom-chip" data-symptom="Gonflement / inflammation" aria-pressed="false">Gonflement / inflammation</button>
                    <button type="button" class="bm-symptom-chip" data-symptom="Fièvre / frissons" aria-pressed="false">Fièvre / frissons</button>
                    <button type="button" class="bm-symptom-chip" data-symptom="Essoufflement" aria-pressed="false">Essoufflement</button>
                    <button type="button" class="bm-symptom-chip" data-symptom="Raideur / blocage" aria-pressed="false">Raideur / blocage</button>
                    <button type="button" class="bm-symptom-chip" data-symptom="Vertiges / nausées" aria-pressed="false">Vertiges / nausées</button>
                </div>
            </div>

            <div class="bm-field">
                <div class="bm-field-head">
                    <label for="bm-pain-slider">Intensité de la douleur</label>
                    <span id="bm-pain-badge" class="bm-intensity-badge level-mid">5 / 10</span>
                </div>
                <input
                    type="range"
                    id="bm-pain-slider"
                    class="bm-pain-range"
                    min="1"
                    max="10"
                    value="5"
                    aria-label="Intensité de la douleur de 1 à 10"
                >
                <div class="bm-scale-marks" aria-hidden="true">
                    <span>1 · Légère</span>
                    <span>5 · Modérée</span>
                    <span>10 · Insupportable</span>
                </div>
            </div>

            <div class="bm-field">
                <div class="bm-field-head">
                    <span>Durée</span>
                </div>
                <div class="bm-duration-group" role="group" aria-label="Durée des symptômes">
                    <button type="button" class="bm-duration-btn" data-duration="today" aria-pressed="false">Aujourd'hui</button>
                    <button type="button" class="bm-duration-btn is-active" data-duration="days" aria-pressed="true">Quelques jours</button>
                    <button type="button" class="bm-duration-btn" data-duration="chronic" aria-pressed="false">Chronique</button>
                </div>
            </div>

            <button type="button" id="bm-ai-analyze-btn" class="bm-ai-submit-btn">
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                Analyser mes symptômes avec l'IA
            </button>
        </section>

        <!-- Step 3: Structured AI Clinical Triage Result -->
        <section id="bm-result-card" class="bm-card bm-result-card urgency-routine" aria-live="polite" style="display: none;">
            <div class="bm-card-header">
                <h2 class="bm-card-title">
                    <i class="fa-solid fa-stethoscope" aria-hidden="true"></i>
                    Bilan d'orientation IA
                </h2>
                <span class="bm-step-tag">RENDEZVOUYA IA</span>
            </div>

            <div id="bm-urgency-badge" class="bm-urgency-badge urgency-routine">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span>Routine — Consultation programmée</span>
            </div>

            <div id="bm-urgent-actions" class="bm-urgent-actions" style="display: none;">
                <a href="tel:190" class="bm-btn-samu">
                    <i class="fa-solid fa-phone-volume" aria-hidden="true"></i>
                    Appeler le 190 (SAMU)
                </a>
                <a href="index.php?action=pharmacies" class="bm-btn-pharmacy">
                    <i class="fa-solid fa-kit-medical" aria-hidden="true"></i>
                    Pharmacies de garde
                </a>
            </div>

            <h3 id="bm-specialty-title" class="bm-specialty-headline">Médecin Généraliste</h3>
            <p id="bm-specialty-alt" class="bm-specialty-alt"></p>

            <div id="bm-ai-analysis" class="bm-ai-analysis-box"></div>

            <div id="bm-ai-advice-section" class="bm-ai-section" style="display: none;">
                <h4 class="bm-ai-section-title"><i class="fa-solid fa-shield-heart" aria-hidden="true"></i> Conseils immédiats avant la consultation</h4>
                <ul id="bm-ai-advice-list" class="bm-ai-list"></ul>
            </div>

            <div id="bm-ai-questions-section" class="bm-ai-section" style="display: none;">
                <h4 class="bm-ai-section-title"><i class="fa-solid fa-clipboard-question" aria-hidden="true"></i> Questions utiles à poser au médecin</h4>
                <ul id="bm-ai-questions-list" class="bm-ai-list"></ul>
            </div>

            <p class="bm-disclaimer">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                Outil d'orientation clinique IA uniquement : ne remplace pas un diagnostic médical. En cas d'urgence vitale, appelez le <strong>190</strong>.
            </p>
        </section>

        <!-- Step 4: Recommended Doctors from AI Triage -->
        <section id="bm-doctors-card" class="bm-card" aria-labelledby="bm-doctors-heading" style="display: none;">
            <div class="bm-card-header">
                <h2 id="bm-doctors-heading" class="bm-card-title">
                    <i class="fa-solid fa-user-doctor" aria-hidden="true"></i>
                    Praticiens recommandés
                </h2>
                <span class="bm-step-tag">RDV EN LIGNE</span>
            </div>

            <div id="bm-doctors-list" class="bm-doctors-list" aria-live="polite"></div>
        </section>
    </aside>
</div>

<!-- Three.js, OrbitControls, GLTFLoader, DRACOLoader & GSAP from jsDelivr CDN -->
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/build/three.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/controls/OrbitControls.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/loaders/GLTFLoader.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/loaders/DRACOLoader.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
<script src="<?= $safeBasePath ?>/assets/js/body-map-3d.js?v=6" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
