<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var MedicationModel[]          $medications */
/** @var MedicationCategoryModel[]  $categories  */
$medications    = $medications    ?? [];
$categories     = $categories     ?? [];
$filterQuery    = (string) ($filterQuery    ?? '');
$filterCategory = (int)   ($filterCategory ?? 0);
$filterCnam     = (bool)  ($filterCnam     ?? false);
$currentRole    = (string) ($currentRole   ?? '');
$csrfToken      = (string) ($csrfToken     ?? '');
/** @var MedicationModel[] $allMedications */
$allMedications = $allMedications ?? [];
$cnamRates      = $cnamRates      ?? [];
$cnamLabels     = ['jaune' => 'Carnet Jaune', 'rouge' => 'Carnet Rouge', 'apci' => 'APCI (maladie chronique)'];
?>

<section class="page-header">
    <h1>Répertoire des médicaments</h1>
    <p>Informations sur les médicaments disponibles en Tunisie. Ces fiches ne remplacent pas l'ordonnance ni l'avis d'un professionnel de santé.</p>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- Vérificateur d'interactions & simulateur CNAM (affiché par drug-checker.js) -->
<section class="card drug-checker mb-24" id="drug-checker" aria-labelledby="drug-checker-title"
         data-max="<?= MedicationController::MAX_CHECKED ?>" hidden>
    <h2 id="drug-checker-title"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Vérificateur d'interactions médicamenteuses &amp; CNAM</h2>
    <p class="muted">Choisissez de 2 à <?= MedicationController::MAX_CHECKED ?> médicaments dans la liste, ou avec le bouton « + Vérifier interaction » d'une fiche.</p>

    <div class="drug-checker-grid">
        <div>
            <div class="drug-picker">
                <div class="form-group">
                    <label for="dc_select">Ajouter un médicament</label>
                    <select id="dc_select">
                        <option value="">Choisir dans le répertoire…</option>
                        <?php foreach ($allMedications as $med): ?>
                            <option value="<?= $med->getId() ?>" data-cnam="<?= $med->isCnamCovered() ? '1' : '0' ?>"><?= $e($med->getName() . ' ' . $med->getDosage()) ?> (<?= $e($med->getActiveIngredient()) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" class="btn btn-outline" id="dc_clear">Tout effacer</button>
            </div>
            <ul class="drug-chips" id="dc_chips" aria-label="Médicaments sélectionnés"></ul>
            <label class="toggle"><input type="checkbox" id="dc_alcohol"> Je consomme de l'alcool pendant le traitement</label>
            <div id="dc_results" class="drug-results" aria-live="polite"></div>
        </div>

        <div class="drug-cnam">
            <h3>Simulateur CNAM Médicaments</h3>
            <fieldset class="toggle-row drug-regimes">
                <legend class="visually-hidden">Régime CNAM</legend>
                <?php foreach ($cnamRates as $regime => $rate): ?>
                    <label class="toggle">
                        <input type="radio" name="dc_regime" value="<?= $e($regime) ?>" data-rate="<?= (int) $rate ?>" <?= $regime === 'jaune' ? 'checked' : '' ?>>
                        <?= $e($cnamLabels[$regime]) ?> <span class="mono"><?= (int) $rate ?> %</span>
                    </label>
                <?php endforeach; ?>
            </fieldset>
            <div id="dc_prices" class="drug-prices"><p class="muted">Ajoutez un médicament pour estimer votre reste à charge.</p></div>
            <dl class="drug-totals" aria-live="polite">
                <div><dt>Prix total</dt><dd class="mono" id="dc_total">0,000 TND</dd></div>
                <div><dt>Remboursement estimé</dt><dd class="mono" id="dc_refund">0,000 TND</dd></div>
                <div class="is-main"><dt>Reste à votre charge</dt><dd class="mono" id="dc_rest">0,000 TND</dd></div>
            </dl>
            <small class="muted">Estimation indicative au taux du régime choisi. Le taux réel dépend de la classe du médicament et de votre dossier CNAM.</small>
        </div>
    </div>
    <p class="muted drug-disclaimer"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Cet outil n'est pas exhaustif et ne remplace pas l'avis de votre médecin ou pharmacien. Ne modifiez jamais un traitement seul.</p>
</section>

<!-- Filtres -->
<form method="GET" action="index.php" class="filter-bar" role="search">
    <input type="hidden" name="action" value="medications">

    <div class="search-row">
        <div class="form-group">
            <label for="med_q">Nom ou molécule</label>
            <input type="search" id="med_q" name="q"
                   value="<?= $e($filterQuery) ?>"
                   placeholder="ex : Paracétamol, Amoxicilline…"
                   data-live-filter="#medication-list"
                   autocomplete="off">
        </div>

        <div class="form-group">
            <label for="med_cat">Classe thérapeutique</label>
            <select id="med_cat" name="category">
                <option value="0">Toutes les classes</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat->getId() ?>" <?= $filterCategory === $cat->getId() ? 'selected' : '' ?>>
                        <?= $e($cat->getName()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group toggle-row">
            <label class="toggle">
                <input type="checkbox" name="cnam" value="1" <?= $filterCnam ? 'checked' : '' ?>>
                <span class="toggle-track" aria-hidden="true"></span>
                CNAM uniquement
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?php if ($filterQuery !== '' || $filterCategory > 0 || $filterCnam): ?>
            <a href="index.php?action=medications" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<!-- Compteur en temps réel (mis à jour par app.js) + bouton médecin -->
<div class="action-row">
    <span class="muted">
        <span data-live-count="#medication-list"><?= count($medications) ?></span>
        médicament(s) trouvé(s)
    </span>
    <?php if ($currentRole === 'doctor'): ?>
        <a href="index.php?action=medication_form" class="btn btn-primary btn-sm">Ajouter une fiche</a>
    <?php endif; ?>
</div>

<!-- Liste -->
<?php if (empty($medications)): ?>
    <div class="empty-state">
        <p>Aucun médicament ne correspond à ces critères.</p>
        <a href="index.php?action=medications" class="btn btn-outline">Voir tous les médicaments</a>
    </div>
<?php else: ?>
    <div class="grid-3" id="medication-list">
        <?php foreach ($medications as $med): ?>
            <article class="item-card"
                     data-search="<?= $e($med->getName() . ' ' . $med->getActiveIngredient() . ' ' . $med->getLaboratory() . ' ' . $med->getCategoryName()) ?>">

                <h2 class="item-card-title">
                    <a href="index.php?action=medication_show&id=<?= $med->getId() ?>"><?= $e($med->getName()) ?></a>
                </h2>
                <p class="muted"><?= $e($med->getActiveIngredient()) ?> — <?= $e($med->getDosage()) ?></p>

                <div class="badge-row">
                    <span class="badge"><?= $e($med->getCategoryName()) ?></span>
                    <span class="badge"><?= $e($med->getForm()) ?></span>
                    <?php if ($med->isCnamCovered()): ?>
                        <span class="badge badge-success">CNAM</span>
                    <?php endif; ?>
                    <?php if ($med->needsPrescription()): ?>
                        <span class="badge badge-warning">Sur ordonnance</span>
                    <?php else: ?>
                        <span class="badge badge-info">Sans ordonnance</span>
                    <?php endif; ?>
                </div>

                <div class="action-row">
                    <a href="index.php?action=medication_show&id=<?= $med->getId() ?>" class="btn btn-outline btn-sm">Voir la fiche</a>
                    <button type="button" class="btn btn-outline btn-sm js-check-drug" data-id="<?= $med->getId() ?>" aria-pressed="false" hidden>+ Vérifier interaction</button>

                    <?php if ($currentRole === 'doctor' && (int)($currentUserId ?? 0) === $med->getCreatedBy()): ?>
                        <a href="index.php?action=medication_form&id=<?= $med->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>

                        <form method="POST" action="index.php?action=medication_delete"
                              style="display:inline"
                              data-confirm="Supprimer la fiche « <?= $e($med->getName()) ?> » ?">
                            <input type="hidden" name="csrf_token"    value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="medication_id" value="<?= $med->getId() ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script src="assets/js/drug-checker.js?v=1" defer></script>
