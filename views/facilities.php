<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var FacilityModel[] $facilities */
$facilities   = $facilities ?? [];
$filterType   = (string) ($filterType ?? '');
$filterGov    = (string) ($filterGov ?? '');
$filterQuery  = (string) ($filterQuery ?? '');
$activeBadges = $activeBadges ?? [];
$governorates = $governorates ?? [];
$currentRole  = (string) ($currentRole ?? '');

$hasActiveFilters = $filterType !== '' || $filterGov !== '' || $filterQuery !== '' || !empty($activeBadges);
?>

<section class="page-header">
    <h1>Cliniques, laboratoires et pharmacies</h1>
    <p>Annuaire des établissements de santé en Tunisie : horaires, conventions CNAM, ouverture 24h/24 et urgences.</p>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- Raccourcis par type -->
<div class="action-row mb-16">
    <nav class="segmented" aria-label="Type d'établissement">
        <a href="index.php?action=facilities<?= $filterGov !== '' ? '&governorate=' . urlencode($filterGov) : '' ?>"
           class="<?= $filterType === '' ? 'active' : '' ?>">Tous</a>
        <?php foreach (FacilityController::TYPES as $key => $label): ?>
            <a href="index.php?action=facilities&type=<?= $e($key) ?><?= $filterGov !== '' ? '&governorate=' . urlencode($filterGov) : '' ?>"
               class="<?= $filterType === $key ? 'active' : '' ?>">
                <?= $e($label) ?>s
            </a>
        <?php endforeach; ?>
    </nav>

    <a href="index.php?action=pharmacies" class="btn btn-outline-danger btn-sm">Pharmacies de garde</a>
    <?php if ($currentRole === 'clinic'): ?>
        <a href="index.php?action=my_facilities" class="btn btn-primary btn-sm">Gérer mes établissements</a>
    <?php endif; ?>
</div>

<!-- Barre de filtres -->
<form method="GET" action="index.php" class="filter-bar mb-20" role="search">
    <input type="hidden" name="action" value="facilities">

    <div class="search-row">
        <div class="form-group">
            <label for="fac_q">Nom ou adresse</label>
            <input type="search" id="fac_q" name="q"
                   value="<?= $e($filterQuery) ?>"
                   placeholder="Ex : Carthage, Pasteur, Sahloul…"
                   data-live-filter="#facility-list"
                   autocomplete="off">
        </div>

        <div class="form-group">
            <label for="fac_type">Type</label>
            <select id="fac_type" name="type">
                <option value="">Tous les types</option>
                <?php foreach (FacilityController::TYPES as $key => $label): ?>
                    <option value="<?= $e($key) ?>" <?= $filterType === $key ? 'selected' : '' ?>>
                        <?= $e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="fac_gov">Gouvernorat</label>
            <select id="fac_gov" name="governorate">
                <option value="">Tous les gouvernorats</option>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $filterGov === $gov ? 'selected' : '' ?>>
                        <?= $e($gov) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?php if ($hasActiveFilters): ?>
            <a href="index.php?action=facilities" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </div>

    <div class="toggle-row">
        <?php foreach (FacilityController::BADGES as $badgeKey => $badgeLabel): ?>
            <label class="toggle">
                <input type="checkbox" name="<?= $e($badgeKey) ?>" value="1"
                       <?= in_array($badgeKey, $activeBadges, true) ? 'checked' : '' ?>>
                <?= $e($badgeLabel) ?>
            </label>
        <?php endforeach; ?>
    </div>
</form>

<!-- Compteur -->
<p class="muted mb-16">
    <strong class="mono" data-live-count="#facility-list"><?= count($facilities) ?></strong>
    établissement<?= count($facilities) > 1 ? 's' : '' ?> trouvé<?= count($facilities) > 1 ? 's' : '' ?>
</p>

<?php if (!empty($facilities)): ?>
<!-- Carte interactive des établissements de santé -->
<section class="card mb-24" aria-label="Carte interactive des établissements de santé">
    <div class="map-card-header">
        <div>
            <h2 style="margin:0;">
                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                Carte des cliniques, pharmacies et laboratoires
            </h2>
            <small id="facilities-map-status" class="muted">
                Repères colorés par type d'établissement — cliquez sur un marqueur pour voir les détails.
            </small>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="btn-facilities-locate" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                Autour de moi (GPS)
            </button>
            <button type="button" id="btn-toggle-facilities-map" class="btn btn-outline btn-sm" aria-expanded="true" aria-controls="facilities-map-panel">
                <i class="fa-solid fa-map" aria-hidden="true"></i>
                <span class="js-toggle-label">Masquer la carte</span>
            </button>
        </div>
    </div>
    <div id="facilities-map-panel">
        <div id="facilities-map" class="mini-map" role="region" aria-label="Carte des établissements de santé en Tunisie"></div>
        <div class="map-legend">
            <span><span class="legend-dot" style="background:#991b1b;"></span> Cliniques</span>
            <span><span class="legend-dot" style="background:#dc2626;"></span> Pharmacies</span>
            <span><span class="legend-dot" style="background:#1e3a5f;"></span> Laboratoires</span>
            <span><span class="legend-dot" style="background:#0f172a;"></span> Votre position GPS</span>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Liste des établissements -->
<?php if (empty($facilities)): ?>
    <div class="empty-state">
        <p>Aucun établissement ne correspond à ces critères.</p>
        <a href="index.php?action=facilities" class="btn btn-outline">Voir tous les établissements</a>
    </div>
<?php else: ?>
    <div class="grid-3 grid-cards" id="facility-list">
        <?php foreach ($facilities as $fac): ?>
            <?php
            $typeLabel = FacilityController::TYPES[$fac->getType()] ?? $fac->getType();
            $hasCoords = $fac->getLatitude() !== null && $fac->getLongitude() !== null;
            $mapUrl    = $hasCoords
                ? sprintf(
                    'https://www.google.com/maps/dir/?api=1&destination=%s,%s',
                    rawurlencode((string) $fac->getLatitude()),
                    rawurlencode((string) $fac->getLongitude())
                )
                : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($fac->getAddress() . ', ' . $fac->getGovernorate() . ', Tunisie');
            ?>
            <article class="card item-card"
                     data-search="<?= $e($fac->getName() . ' ' . $typeLabel . ' ' . $fac->getGovernorate() . ' ' . $fac->getAddress() . ' ' . $fac->getDescription()) ?>"
                     data-lat="<?= $hasCoords ? $e((string) $fac->getLatitude()) : '' ?>"
                     data-lng="<?= $hasCoords ? $e((string) $fac->getLongitude()) : '' ?>"
                     data-name="<?= $e($fac->getName()) ?>"
                     data-type="<?= $e($fac->getType()) ?>"
                     data-type-label="<?= $e($typeLabel) ?>"
                     data-phone="<?= $e($fac->getPhone()) ?>"
                     data-hours="<?= $e($fac->getOpeningHours()) ?>"
                     data-addr="<?= $e($fac->getAddress()) ?>"
                     data-gov="<?= $e($fac->getGovernorate()) ?>"
                     data-cnam="<?= $fac->acceptsCnam() ? '1' : '0' ?>"
                     data-open247="<?= $fac->isOpen247() ? '1' : '0' ?>"
                     data-emergency="<?= $fac->hasEmergency() ? '1' : '0' ?>">

                <div class="badge-row">
                    <span class="badge"><?= $e($typeLabel) ?></span>
                    <span class="badge"><?= $e($fac->getGovernorate()) ?></span>
                    <span class="distance-badge js-distance-badge is-hidden"></span>
                    <?php if ($fac->acceptsCnam()): ?>
                        <span class="badge badge-success">CNAM</span>
                    <?php endif; ?>
                    <?php if ($fac->isOpen247()): ?>
                        <span class="badge badge-info">24h/24</span>
                    <?php endif; ?>
                    <?php if ($fac->hasEmergency()): ?>
                        <span class="badge badge-danger">Urgences</span>
                    <?php endif; ?>
                </div>

                <h3><?= $e($fac->getName()) ?></h3>

                <p class="muted">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <?= $e($fac->getAddress()) ?>
                </p>

                <?php if ($fac->getOpeningHours() !== ''): ?>
                    <p class="mono muted">
                        <i class="fa-regular fa-clock" aria-hidden="true"></i>
                        <?= $e($fac->getOpeningHours()) ?>
                    </p>
                <?php endif; ?>

                <?php if ($fac->getDescription() !== ''): ?>
                    <p><?= $e($fac->getDescription()) ?></p>
                <?php endif; ?>

                <div class="action-row">
                    <a href="tel:+216<?= $e($fac->getPhone()) ?>" class="btn btn-outline btn-sm mono">
                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                        <?= $e($fac->getPhone()) ?>
                    </a>
                    <a href="<?= $e($mapUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                        Carte
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
