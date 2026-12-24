<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var array $grid Barème FrontController::CNAM_GRID */
?>
<link rel="stylesheet" href="assets/css/cnam.css?v=1">

<div class="page-header">
    <div>
        <h1>Simulateur de remboursement CNAM</h1>
        <p>Estimez la part de la CNAM et votre reste à charge selon votre filière. Rien n'est enregistré.</p>
    </div>
</div>

<noscript><div class="alert alert-warning">Activez JavaScript pour lancer le calcul. Le parcours de chaque filière reste lisible ci-dessous.</div></noscript>

<div class="cnam-columns">
    <form id="cnam-form" class="card" data-grid="<?= $e(json_encode($grid, JSON_UNESCAPED_UNICODE)) ?>" hidden>
        <fieldset>
            <legend>Votre filière CNAM</legend>
            <div class="cnam-options">
                <?php foreach ($grid['pathways'] as $key => $pathway): ?>
                    <label class="toggle">
                        <input type="radio" name="pathway" value="<?= $e($key) ?>" <?= $key === 'famille' ? 'checked' : '' ?>>
                        <span><strong><?= $e($pathway['label']) ?></strong><small><?= $e($pathway['hint']) ?></small></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset>
            <legend>Le médecin consulté</legend>
            <div class="cnam-options cnam-options--3">
                <?php foreach ($grid['doctors'] as $key => $doctor): ?>
                    <label class="toggle">
                        <input type="radio" name="doctor" value="<?= $e($key) ?>" <?= $key === 'generaliste' ? 'checked' : '' ?>>
                        <strong><?= $e($doctor['label']) ?></strong>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <p id="cnam-public-note" class="alert alert-info" hidden>
            À l'hôpital public, vous réglez un ticket fixe pour la consultation. Le ticket des examens et des médicaments
            dépend de la structure : demandez-le au bureau des admissions.
        </p>

        <fieldset id="cnam-private">
            <legend>Le détail des soins</legend>
            <div class="form-group">
                <label for="cnam_fee">Tarif de la consultation (TND)</label>
                <input type="number" id="cnam_fee" name="fee" class="mono" min="0" max="1000" step="0.001" inputmode="decimal"
                       value="<?= $e((string) $grid['doctors']['generaliste']['fee']) ?>" aria-describedby="cnam-fee-hint">
                <small id="cnam-fee-hint" class="form-hint"></small>
            </div>

            <p class="cnam-label" id="cnam-acts-label">Examens (prix d'exemple, à remplacer par ceux de votre devis)</p>
            <div class="cnam-acts" role="group" aria-labelledby="cnam-acts-label">
                <?php foreach ($grid['acts'] as $key => $act): ?>
                    <div class="cnam-act" data-act="<?= $e($key) ?>">
                        <label class="toggle"><input type="checkbox" name="act_<?= $e($key) ?>"> <?= $e($act['label']) ?> <span class="mono"><?= (int) $act['rate'] ?> %</span></label>
                        <input type="number" name="price_<?= $e($key) ?>" class="mono" min="0" max="5000" step="0.001" inputmode="decimal"
                               value="<?= $e((string) $act['price']) ?>" aria-label="Prix en TND : <?= $e($act['label']) ?>" disabled>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="cnam_med_price">Médicaments, coût estimé (TND)</label>
                    <input type="number" id="cnam_med_price" name="med_price" class="mono" min="0" max="5000" step="0.001" inputmode="decimal" value="0">
                </div>
                <div class="form-group">
                    <label for="cnam_med_class">Classe des médicaments</label>
                    <select id="cnam_med_class" name="med_class">
                        <?php foreach ($grid['medications'] as $key => $class): ?>
                            <option value="<?= $e($key) ?>" <?= $key === 'essentiel' ? 'selected' : '' ?>><?= $e($class['label']) ?> (<?= (int) $class['rate'] ?> %)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </fieldset>
    </form>

    <div class="cnam-side">
        <section id="cnam-result" class="card" aria-labelledby="cnam-result-title" hidden>
            <h2 id="cnam-result-title">Votre reste à charge</h2>
            <p class="cnam-figure mono" id="cnam-rest" aria-live="polite"></p>

            <div class="cnam-bar" id="cnam-bar" role="img">
                <span id="cnam-bar-part"></span><span id="cnam-bar-rest"></span>
            </div>
            <dl class="cnam-legend">
                <div><dt class="cnam-key--part">Part CNAM</dt><dd class="mono"><span id="cnam-part"></span> <small id="cnam-percent"></small></dd></div>
                <div><dt class="cnam-key--rest">Reste à charge</dt><dd class="mono"><span id="cnam-rest-part"></span> <small id="cnam-rest-percent"></small></dd></div>
                <div><dt>Coût total des soins</dt><dd class="mono" id="cnam-total"></dd></div>
                <div><dt>À payer le jour même</dt><dd class="mono" id="cnam-advance"></dd></div>
            </dl>

            <details class="accordion">
                <summary>Détail par poste</summary>
                <div class="cnam-table-scroll" tabindex="0" role="region" aria-label="Détail du calcul par poste">
                    <table class="cnam-table">
                        <caption>Montants en TND</caption>
                        <thead><tr><th scope="col">Poste</th><th scope="col">Coût</th><th scope="col">CNAM</th><th scope="col">Reste</th></tr></thead>
                        <tbody id="cnam-lines"></tbody>
                    </table>
                </div>
            </details>

            <a href="index.php?action=directory&cnam=1" class="btn btn-primary btn-block btn-lg">
                <i class="fa-solid fa-user-doctor" aria-hidden="true"></i> Trouver un médecin conventionné CNAM
            </a>
        </section>

        <?php foreach ($grid['pathways'] as $key => $pathway): ?>
            <section class="card" data-pathway="<?= $e($key) ?>">
                <h2>Votre parcours : <?= $e($pathway['label']) ?></h2>
                <ol class="cnam-steps">
                    <?php foreach ($pathway['steps'] as $step): ?>
                        <li><?= $e($step) ?></li>
                    <?php endforeach; ?>
                </ol>
            </section>
        <?php endforeach; ?>
    </div>
</div>

<section class="cnam-sources muted">
    <h2>D'où viennent ces chiffres ?</h2>
    <p>
        Taux des filières privées : décret publié au JORT n° 41 du 11 mai 2021 (consultation 70 %, actes médicaux 80 %, radiologie et analyses 75 %,
        médicaments 100, 85 ou 40 %), repris par le <a href="https://www.cleiss.fr/docs/regimes/regime_tunisie_salaries.html" target="_blank" rel="noopener">CLEISS</a>.
        L'échographie est comptée au taux de la radiologie. Tarifs publics et tickets modérateurs : rapport OSAR de février 2025.
    </p>
    <p>
        Hors APCI, le remboursement des soins courants est limité chaque année à un plafond de <span class="mono">450</span> à <span class="mono">1 350</span> TND
        selon les personnes à charge. Le simulateur ne connaît pas votre plafond restant : seule la CNAM fixe le montant définitif.
    </p>
</section>

<script src="assets/js/cnam-simulator.js?v=1" defer></script>
