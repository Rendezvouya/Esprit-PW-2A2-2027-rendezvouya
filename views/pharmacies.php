<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var PharmacyDutyModel[] $duties */
$duties       = $duties ?? [];
$when         = (string) ($when ?? 'today');
$filterGov    = (string) ($filterGov ?? '');
$governorates = $governorates ?? [];
$currentRole  = (string) ($currentRole ?? '');

$whenTabs = [
    'today'    => "Aujourd'hui (jour)",
    'tonight'  => 'Cette nuit',
    'tomorrow' => 'Demain',
];

$govQuery = $filterGov !== '' ? '&governorate=' . urlencode($filterGov) : '';
?>

<section class="page-header">
    <h1>Pharmacies de garde et de nuit</h1>
    <p>Trouvez immédiatement une pharmacie ouverte en Tunisie, de jour comme de nuit.</p>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- Onglets Aujourd'hui / Cette nuit / Demain -->
<div class="action-row mb-16">
    <nav class="segmented segmented--garde" aria-label="Période de garde">
        <?php foreach ($whenTabs as $key => $label): ?>
            <a href="index.php?action=pharmacies&when=<?= $e($key) ?><?= $govQuery ?>"
               class="<?= $when === $key ? 'active' : '' ?>"
               <?= $when === $key ? 'aria-current="page"' : '' ?>>
                <?= $e($label) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($currentRole === 'clinic'): ?>
        <a href="index.php?action=my_facilities#duties" class="btn btn-outline btn-sm">Gérer mes gardes</a>
    <?php endif; ?>
</div>

<!-- Filtre gouvernorat -->
<form method="GET" action="index.php" class="filter-bar mb-20" role="search">
    <input type="hidden" name="action" value="pharmacies">
    <input type="hidden" name="when" value="<?= $e($when) ?>">

    <div class="search-row">
        <div class="form-group">
            <label for="ph_gov">Gouvernorat</label>
            <select id="ph_gov" name="governorate">
                <option value="">Tous les gouvernorats</option>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $filterGov === $gov ? 'selected' : '' ?>>
                        <?= $e($gov) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?php if ($filterGov !== ''): ?>
            <a href="index.php?action=pharmacies&when=<?= $e($when) ?>" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
        <a href="index.php?action=facilities&type=pharmacy" class="btn btn-outline btn-sm">Toutes les pharmacies</a>
    </div>
</form>

<!-- Compteur -->
<p class="muted mb-16">
    <strong class="mono"><?= count($duties) ?></strong>
    pharmacie<?= count($duties) > 1 ? 's' : '' ?> de garde trouvée<?= count($duties) > 1 ? 's' : '' ?>
    <?php if ($filterGov !== ''): ?>
        à <strong><?= $e($filterGov) ?></strong>
    <?php endif; ?>
</p>

<?php if (!empty($duties)): ?>
<!-- Carte interactive des pharmacies de garde -->
<section class="card mb-24" aria-label="Carte interactive des pharmacies de garde">
    <div class="map-card-header">
        <div>
            <h2 style="margin:0;">
                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                Carte interactive des pharmacies de garde
            </h2>
            <small id="pharmacies-map-status" class="muted">
                Cliquez sur un repère rouge pour voir les horaires, appeler ou lancer l'itinéraire.
            </small>
        </div>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <button type="button" id="btn-pharmacies-locate" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i>
                Trier autour de moi (GPS)
            </button>
            <button type="button" id="btn-toggle-pharmacies-map" class="btn btn-outline btn-sm" aria-expanded="true" aria-controls="pharmacies-map-panel">
                <i class="fa-solid fa-map" aria-hidden="true"></i>
                <span class="js-toggle-label">Masquer la carte</span>
            </button>
        </div>
    </div>
    <div id="pharmacies-map-panel">
        <div id="pharmacies-map" class="mini-map" role="region" aria-label="Carte des pharmacies de garde en Tunisie"></div>
        <div class="map-legend">
            <span><span class="legend-dot" style="background:#dc2626;"></span> Garde de jour</span>
            <span><span class="legend-dot" style="background:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,0.28);"></span> Garde de nuit (radar actif)</span>
            <span><span class="legend-dot" style="background:#0f172a;"></span> Votre position GPS</span>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Cartes des pharmacies de garde -->
<?php if (empty($duties)): ?>
    <div class="empty-state">
        <p>Aucune pharmacie de garde n'est enregistrée pour cette période et ce gouvernorat.</p>
        <a href="index.php?action=pharmacies&when=<?= $e($when) ?>" class="btn btn-outline">Voir tous les gouvernorats</a>
    </div>
<?php else: ?>
    <div class="grid-3 grid-cards" id="pharmacies-cards-grid">
        <?php foreach ($duties as $duty): ?>
            <?php
            $isNight   = $duty->getDutyType() === 'nuit';
            $typeLabel = FacilityController::DUTY_TYPES[$duty->getDutyType()] ?? $duty->getDutyType();
            $hasCoords = $duty->getLatitude() !== null && $duty->getLongitude() !== null;
            $hoursText = $duty->getStartTime() . ' – ' . $duty->getEndTime() . ' (' . $duty->getDutyDate() . ')';
            $mapUrl    = $hasCoords
                ? sprintf(
                    'https://www.google.com/maps/dir/?api=1&destination=%s,%s',
                    rawurlencode((string) $duty->getLatitude()),
                    rawurlencode((string) $duty->getLongitude())
                )
                : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($duty->getAddress() . ', ' . $duty->getGovernorate() . ', Tunisie');
            ?>
            <article class="duty-card"
                     data-lat="<?= $hasCoords ? $e((string) $duty->getLatitude()) : '' ?>"
                     data-lng="<?= $hasCoords ? $e((string) $duty->getLongitude()) : '' ?>"
                     data-name="<?= $e($duty->getFacilityName()) ?>"
                     data-type="<?= $e($duty->getDutyType()) ?>"
                     data-phone="<?= $e($duty->getPhone()) ?>"
                     data-hours="<?= $e($hoursText) ?>"
                     data-addr="<?= $e($duty->getAddress()) ?>"
                     data-gov="<?= $e($duty->getGovernorate()) ?>">
                <div class="badge-row">
                    <span class="open-until">
                        <span class="live-radar-pulse <?= $isNight ? 'live-radar-pulse--coral' : '' ?>" aria-hidden="true"></span>
                        <?= $e($typeLabel) ?>
                    </span>
                    <span class="badge"><?= $e($duty->getGovernorate()) ?></span>
                    <span class="distance-badge js-distance-badge is-hidden"></span>
                </div>

                <h3><?= $e($duty->getFacilityName()) ?></h3>

                <p class="mono">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    <?= $e($duty->getStartTime()) ?> – <?= $e($duty->getEndTime()) ?>
                    <span class="muted">(<?= $e($duty->getDutyDate()) ?>)</span>
                </p>

                <p class="muted">
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <?= $e($duty->getAddress()) ?>
                </p>

                <?php if ($duty->getNotes() !== ''): ?>
                    <p class="muted"><?= $e($duty->getNotes()) ?></p>
                <?php endif; ?>

                <div class="action-row">
                    <a href="tel:+216<?= $e($duty->getPhone()) ?>" class="btn btn-primary btn-sm mono">
                        <i class="fa-solid fa-phone" aria-hidden="true"></i>
                        <?= $e($duty->getPhone()) ?>
                    </a>
                    <a href="<?= $e($mapUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
                        Itinéraire
                    </a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
