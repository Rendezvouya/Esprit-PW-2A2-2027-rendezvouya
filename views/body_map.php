<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$pageTitle = (string) ($pageTitle ?? 'Studio Anatomie 3D & Triage Symptômes — Rendezvouya');
$currentPage = (string) ($currentPage ?? 'body_map');
$basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$safeBasePath = $e($basePath);

$zones = [
    ['id' => 'head',    'label' => 'Tête & Cerveau',       'icon' => 'fa-brain'],
    ['id' => 'ent',     'label' => 'ORL, Yeux & Dents',    'icon' => 'fa-ear-listen'],
    ['id' => 'heart',   'label' => 'Poitrine & Cœur',      'icon' => 'fa-heart-pulse'],
    ['id' => 'lungs',   'label' => 'Poumons & Souffle',    'icon' => 'fa-lungs'],
    ['id' => 'abdomen', 'label' => 'Estomac & Abdomen',    'icon' => 'fa-bacteria'],
    ['id' => 'back',    'label' => 'Colonne & Dos',        'icon' => 'fa-bone'],
    ['id' => 'joints',  'label' => 'Épaules, Bras, Genoux','icon' => 'fa-person-walking'],
    ['id' => 'skin',    'label' => 'Peau & Surface',       'icon' => 'fa-hand-dots'],
];

ob_start();
?>
<link rel="stylesheet" href="<?= $safeBasePath ?>/assets/css/body-map.css?v=1">

<section class="bm-studio-header" aria-labelledby="bm-heading">
    <div>
        <span class="bm-eyebrow">
            <span class="live-radar-pulse" aria-hidden="true"></span>
            Studio Anatomie 3D &amp; Triage Clinique
        </span>
        <h1 id="bm-heading">Localisez votre douleur en 3D</h1>
        <p class="bm-studio-subtitle">
            Explorez le squelette humain et la reconstruction musculaire interactive, sélectionnez la zone douloureuse et obtenez immédiatement la spécialité médicale recommandée.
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
    <!-- LEFT: Interactive 3D Human Skeleton -> Muscle Build-Up Viewport -->
    <section class="bm-viewport-card" aria-label="Modèle anatomique 3D interactif">
        <div
            id="bm-canvas-stage"
            class="bm-canvas-stage"
            data-skeleton-url="<?= $safeBasePath ?>/assets/models/skeletal.glb"
            data-muscles-url="<?= $safeBasePath ?>/assets/models/muscular.glb"
            data-visceral-url="<?= $safeBasePath ?>/assets/models/visceral.glb"
        >
            <!-- Top Floating HUD -->
            <div class="bm-hud-top">
                <div class="bm-mode-pills" role="group" aria-label="Mode d'affichage anatomique">
                    <button type="button" class="bm-mode-pill" data-mode="skeleton" aria-pressed="false">
                        <i class="fa-solid fa-bone" aria-hidden="true"></i> Squelette
                    </button>
                    <button type="button" class="bm-mode-pill" data-mode="organs" aria-pressed="false">
                        <i class="fa-solid fa-heart-pulse" aria-hidden="true"></i> Organes
                    </button>
                    <button type="button" class="bm-mode-pill is-active" data-mode="muscles" aria-pressed="true">
                        <i class="fa-solid fa-person" aria-hidden="true"></i> Anatomie complète
                    </button>
                    <button type="button" class="bm-mode-pill" data-mode="xray" aria-pressed="false">
                        <i class="fa-solid fa-radiation" aria-hidden="true"></i> Bio-Scan X-Ray
                    </button>
                </div>

                <div class="bm-camera-tools">
                    <button type="button" id="bm-reset-camera" class="bm-icon-btn" title="Réinitialiser la caméra" aria-label="Réinitialiser la vue 3D">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Hover Tooltip for Exact Anatomical Structure -->
            <div id="bm-3d-tooltip" class="bm-3d-tooltip" role="tooltip" aria-hidden="true"></div>

            <!-- Floating Selected Structure & Peel-Layer HUD -->
            <div id="bm-structure-hud" class="bm-structure-hud" aria-live="polite">
                <div class="bm-structure-meta">
                    <span>Structure sélectionnée</span>
                    <span id="bm-structure-system" class="bm-structure-system">Atlas 3D</span>
                </div>
                <div id="bm-structure-name" class="bm-structure-name">Cliquez sur un os, muscle ou organe</div>
                <div class="bm-structure-actions">
                    <button type="button" id="bm-peel-btn" class="bm-peel-btn" disabled>
                        <i class="fa-solid fa-eye-slash" aria-hidden="true"></i>
                        Masquer cette couche
                    </button>
                    <button type="button" id="bm-restore-peel-btn" class="bm-peel-btn bm-peel-btn--restore" style="display: none;">
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                        Tout réafficher (<span id="bm-peel-count">0</span>)
                    </button>
                </div>
            </div>

            <!-- Loading / WebGL Fallback Overlay -->
            <div id="bm-stage-status" class="bm-stage-status">
                <div class="bm-loader-ring" aria-hidden="true"></div>
                <span id="bm-stage-status-text">Chargement de l'atlas anatomique Z-Anatomy 3D...</span>
            </div>
        </div>

        <!-- Bottom Muscle Layer Controls -->
        <div class="bm-hud-bottom">
            <div class="bm-muscle-control-row">
                <div class="bm-slider-wrap">
                    <label for="bm-muscle-slider" class="bm-slider-label">
                        <span>Couche musculaire (Build-Up)</span>
                        <span id="bm-muscle-value" class="bm-slider-value">35%</span>
                    </label>
                    <input
                        type="range"
                        id="bm-muscle-slider"
                        class="bm-range"
                        min="0"
                        max="100"
                        value="35"
                        aria-label="Pourcentage de reconstruction musculaire"
                    >
                </div>

                <button type="button" id="bm-animate-buildup" class="bm-animate-btn">
                    <i class="fa-solid fa-play" aria-hidden="true"></i>
                    Animer la reconstruction
                </button>
            </div>

            <div class="bm-viewport-hint">
                <span><i class="fa-solid fa-hand-pointer" aria-hidden="true"></i> Cliquez directement sur n'importe quel os, muscle ou organe</span>
                <span class="bm-attribution">Atlas anatomique : <a href="https://www.z-anatomy.com/" target="_blank" rel="noopener noreferrer">Z-Anatomy</a> (CC BY-SA 4.0) · Zone : <strong id="bm-active-zone-label">Poitrine &amp; Cœur</strong></span>
            </div>
        </div>
    </section>

    <!-- RIGHT: Smart Clinical Triage Panel -->
    <aside class="bm-triage-panel" aria-label="Évaluation des symptômes et orientation">
        <!-- Step 1: Accessible 2D Zone Quick-Pick -->
        <section class="bm-card">
            <div class="bm-card-header">
                <h2 class="bm-card-title">
                    <i class="fa-solid fa-crosshairs" aria-hidden="true"></i>
                    Zone anatomique
                </h2>
                <span class="bm-step-tag">01 / ZONE</span>
            </div>

            <div class="bm-zone-grid" role="group" aria-label="Sélection rapide de la zone douloureuse">
                <?php foreach ($zones as $z): ?>
                    <button
                        type="button"
                        class="bm-zone-chip<?= $z['id'] === 'heart' ? ' is-active' : '' ?>"
                        data-zone="<?= $e($z['id']) ?>"
                        aria-pressed="<?= $z['id'] === 'heart' ? 'true' : 'false' ?>"
                    >
                        <i class="fa-solid <?= $e($z['icon']) ?>" aria-hidden="true"></i>
                        <span><?= $e($z['label']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- Step 2: Intensity, Duration & Symptom Chips -->
        <section class="bm-card">
            <div class="bm-card-header">
                <h2 class="bm-card-title">
                    <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                    Caractéristiques
                </h2>
                <span class="bm-step-tag">02 / SYMPTÔMES</span>
            </div>

            <div class="bm-field">
                <div class="bm-field-head">
                    <label for="bm-pain-slider">Intensité de la douleur</label>
                    <span id="bm-pain-badge" class="bm-intensity-badge level-mid">4 / 10</span>
                </div>
                <input
                    type="range"
                    id="bm-pain-slider"
                    class="bm-pain-range"
                    min="1"
                    max="10"
                    value="4"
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
                    <span>Durée des symptômes</span>
                </div>
                <div class="bm-duration-group" role="group" aria-label="Durée des symptômes">
                    <button type="button" class="bm-duration-btn" data-duration="today" aria-pressed="false">Aujourd'hui</button>
                    <button type="button" class="bm-duration-btn is-active" data-duration="days" aria-pressed="true">Quelques jours</button>
                    <button type="button" class="bm-duration-btn" data-duration="chronic" aria-pressed="false">Chronique</button>
                </div>
            </div>

            <div class="bm-field">
                <div class="bm-field-head">
                    <span>Symptômes associés (optionnel)</span>
                </div>
                <div id="bm-symptom-chips" class="bm-symptom-chips" role="group" aria-label="Symptômes associés"></div>
            </div>
        </section>

        <!-- Step 3: Live Triage Guidance -->
        <section id="bm-result-card" class="bm-card bm-result-card urgency-routine" aria-live="polite">
            <div class="bm-card-header">
                <h2 class="bm-card-title">
                    <i class="fa-solid fa-stethoscope" aria-hidden="true"></i>
                    Orientation recommandée
                </h2>
                <span class="bm-step-tag">03 / TRIAGE</span>
            </div>

            <div id="bm-selected-structure-banner" class="bm-selected-structure-banner" style="display: none;">
                <i class="fa-solid fa-bullseye" aria-hidden="true"></i>
                <span>Structure sélectionnée : <strong id="bm-triage-structure-name"></strong></span>
            </div>

            <div id="bm-urgency-badge" class="bm-urgency-badge urgency-routine">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                <span>Routine — Consultation programmée</span>
            </div>

            <h3 id="bm-specialty-title" class="bm-specialty-headline">Cardiologue</h3>
            <p id="bm-specialty-alt" class="bm-specialty-alt"></p>
            <p id="bm-guidance-text" class="bm-guidance-text"></p>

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

            <p class="bm-disclaimer">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                Outil d'orientation clinique uniquement : ne remplace pas un diagnostic médical. En cas d'urgence vitale, appelez le <strong>190</strong>.
            </p>
        </section>

        <!-- Step 4: Live Matching Doctors from API -->
        <section class="bm-card" aria-labelledby="bm-doctors-heading">
            <div class="bm-card-header">
                <h2 id="bm-doctors-heading" class="bm-card-title">
                    <i class="fa-solid fa-user-doctor" aria-hidden="true"></i>
                    Praticiens recommandés
                </h2>
                <span class="bm-step-tag">RDV EN LIGNE</span>
            </div>

            <div id="bm-doctors-list" class="bm-doctors-list" aria-live="polite">
                <div class="bm-doctors-loading">
                    <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true"></i>
                    <span>Chargement des praticiens...</span>
                </div>
            </div>
        </section>
    </aside>
</div>

<!-- Three.js, OrbitControls, GLTFLoader, DRACOLoader & GSAP from jsDelivr CDN -->
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/build/three.min.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/controls/OrbitControls.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/loaders/GLTFLoader.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.147.0/examples/js/loaders/DRACOLoader.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js" defer></script>
<script src="<?= $safeBasePath ?>/assets/js/body-map-3d.js?v=3" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
