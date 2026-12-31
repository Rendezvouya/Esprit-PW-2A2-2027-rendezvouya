<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var BloodDriveModel[] $drives */
/** @var BloodCenterModel[] $centers */
/** @var ?BloodDriveModel $selectedDrive collecte choisie pour s'inscrire */
/** @var ?BloodRegistrationModel $registration inscription ouverte par le donneur */
$drives        = $drives ?? [];
$centers       = $centers ?? [];
$selectedDrive = $selectedDrive ?? null;
$registration  = $registration ?? null;
$filterGov     = (string) ($filterGov ?? '');
$governorates  = $governorates ?? [];
$csrfToken     = (string) ($csrfToken ?? '');
$errors        = $errors ?? [];
$old           = $old ?? [];
$oldForm       = (string) ($old['form'] ?? '');
?>

<section class="page-header">
    <h1>Don du sang</h1>
    <p>Choisissez une collecte près de chez vous et réservez votre place, sans créer de compte.</p>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<?php if ($registration !== null): ?>
    <?php $myDrive = $registration->getDrive(); ?>
    <!-- Inscription ouverte : modifier ou annuler -->
    <section class="card mb-24" id="registration" aria-labelledby="registration-title">
        <h2 id="registration-title">Mon inscription</h2>
        <p>
            <strong><?= $e($myDrive->getTitle()) ?></strong><br>
            <?= $e($myDrive->getSchedule()) ?><br>
            <?= $e($myDrive->getAddress()) ?>, <?= $e($myDrive->getGovernorate()) ?>
            <?php if ($myDrive->getCenterName() !== ''): ?>
                <br><span class="muted">Organisé par : <?= $e($myDrive->getCenterName()) ?><?= $myDrive->getCenterPhone() !== '' ? ' (' . $e($myDrive->getCenterPhone()) . ')' : '' ?></span>
            <?php endif; ?>
        </p>
        <p class="alert alert-info">
            Votre code : <strong class="mono"><?= $e($registration->getCode()) ?></strong>.
            Notez-le : avec votre téléphone, il permet de retrouver cette inscription.
        </p>

        <?php if ($myDrive->isOver()): ?>
            <p class="muted">Cette collecte est terminée : l'inscription ne peut plus être modifiée.</p>
        <?php else: ?>
            <form method="POST" action="index.php?action=blood_update" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="form" value="blood_update">
                <div class="form-row-2">
                    <?php
                    $idPrefix    = 'bu';
                    $donor       = $registration;
                    $donorDrive  = $myDrive;
                    $donorOld    = $oldForm === 'blood_update' ? $old : [];
                    $donorErrors = $oldForm === 'blood_update' ? $errors : [];
                    require __DIR__ . '/includes/donor_fields.php';
                    ?>
                </div>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </form>
            <form method="POST" action="index.php?action=blood_cancel" class="mt-16"
                  data-confirm="Annuler votre inscription à « <?= $e($myDrive->getTitle()) ?> » ?" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Annuler mon inscription</button>
            </form>
        <?php endif; ?>
        <p class="mt-16"><a href="index.php?action=blood_drives&close=1">Fermer cette inscription</a></p>
    </section>
<?php elseif ($selectedDrive !== null): ?>
    <!-- Nouvelle inscription -->
    <section class="card mb-24" id="registration" aria-labelledby="registration-title">
        <h2 id="registration-title">S'inscrire : <?= $e($selectedDrive->getTitle()) ?></h2>
        <p>
            <?= $e($selectedDrive->getSchedule()) ?><br>
            <?= $e($selectedDrive->getAddress()) ?>, <?= $e($selectedDrive->getGovernorate()) ?>
        </p>
        <form method="POST" action="index.php?action=blood_register" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="form" value="blood_register">
            <input type="hidden" name="drive_id" value="<?= $selectedDrive->getId() ?>">
            <div class="form-row-2">
                <?php
                $idPrefix    = 'br';
                $donor       = null;
                $donorDrive  = $selectedDrive;
                $donorOld    = $oldForm === 'blood_register' ? $old : [];
                $donorErrors = $oldForm === 'blood_register' ? $errors : [];
                require __DIR__ . '/includes/donor_fields.php';
                ?>
            </div>
            <button type="submit" class="btn btn-primary">Confirmer mon inscription</button>
            <a href="index.php?action=blood_drives" class="btn btn-outline">Retour</a>
        </form>
    </section>
<?php else: ?>
    <!-- Retrouver une inscription -->
    <section class="card mb-24" aria-labelledby="find-title">
        <h2 id="find-title">Déjà inscrit ?</h2>
        <p class="muted">Votre code et votre téléphone suffisent pour modifier ou annuler votre inscription.</p>
        <form method="POST" action="index.php?action=blood_find" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="form" value="blood_find">
            <div class="form-row-2">
                <div class="form-group">
                    <label for="bf_code">Code d'inscription *</label>
                    <input type="text" id="bf_code" name="code" value="<?= $e($oldForm === 'blood_find' ? (string) ($old['code'] ?? '') : '') ?>"
                           required data-validate-type="code8" data-validate-minlen="8" data-validate-maxlen="8" maxlength="8" autocomplete="off" placeholder="8 caractères">
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <div class="form-group">
                    <label for="bf_phone">Téléphone *</label>
                    <input type="tel" id="bf_phone" name="phone" value="<?= $e($oldForm === 'blood_find' ? (string) ($old['phone'] ?? '') : '') ?>"
                           required inputmode="numeric" maxlength="12" data-validate-type="phone" autocomplete="tel-national" placeholder="8 chiffres">
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>
            <button type="submit" class="btn btn-outline">Retrouver mon inscription</button>
        </form>
    </section>
<?php endif; ?>

<!-- Collectes à venir -->
<form method="GET" action="index.php" class="filter-bar mb-20" role="search">
    <input type="hidden" name="action" value="blood_drives">
    <div class="search-row">
        <div class="form-group">
            <label for="bd_gov">Gouvernorat</label>
            <select id="bd_gov" name="governorate">
                <option value="">Tous les gouvernorats</option>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $filterGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?php if ($filterGov !== ''): ?>
            <a href="index.php?action=blood_drives" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($drives)): ?>
    <div class="empty-state">
        <p>Aucune collecte à venir<?= $filterGov !== '' ? ' pour ce gouvernorat' : '' ?>.</p>
    </div>
<?php else: ?>
    <div class="grid-3 grid-cards">
        <?php foreach ($drives as $drive): ?>
            <article class="card">
                <h3><?= $e($drive->getTitle()) ?></h3>
                <p>
                    <i class="fa-solid fa-calendar-day" aria-hidden="true"></i> <?= $e($drive->getSchedule()) ?><br>
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($drive->getAddress()) ?>, <?= $e($drive->getGovernorate()) ?>
                    <?php if ($drive->getCenterName() !== ''): ?>
                        <br><i class="fa-solid fa-hospital" aria-hidden="true"></i> <?= $e($drive->getCenterName()) ?>
                    <?php endif; ?>
                </p>
                <?php if ($drive->getDescription() !== ''): ?>
                    <p class="muted"><?= $e($drive->getDescription()) ?></p>
                <?php endif; ?>
                <?php if ($drive->getPlacesLeft() === 0): ?>
                    <span class="badge badge-danger">Complet</span>
                <?php else: ?>
                    <p><span class="badge badge-success"><?= $drive->getPlacesLeft() ?> place<?= $drive->getPlacesLeft() > 1 ? 's' : '' ?> sur <?= $drive->getCapacity() ?></span></p>
                    <a href="index.php?action=blood_drives&drive=<?= $drive->getId() ?>#registration" class="btn btn-primary btn-sm"
                       aria-label="S'inscrire à <?= $e($drive->getTitle()) ?>">S'inscrire</a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Centres permanents réels. Les identifiants facilities-map / facility-list réutilisent la carte de map.js -->
<section class="section mt-24" aria-labelledby="centers-title">
    <h2 id="centers-title">Où donner toute l'année</h2>
    <p class="muted">
        Centres de transfusion sanguine en Tunisie. Les repères indiquent l'hôpital ou la rue du centre, pas l'entrée exacte.
        Appelez avant de vous déplacer.
    </p>
    <div id="facilities-map" class="mini-map mb-20" role="region" aria-label="Carte des centres de transfusion sanguine"></div>
    <div class="grid-3 grid-cards" id="facility-list">
        <?php foreach ($centers as $center): ?>
            <article class="card item-card"
                     data-lat="<?= $e((string) ($center->getLatitude() ?? '')) ?>" data-lng="<?= $e((string) ($center->getLongitude() ?? '')) ?>"
                     data-name="<?= $e($center->getName()) ?>" data-type="clinic" data-type-label="Centre de transfusion"
                     data-gov="<?= $e($center->getGovernorate()) ?>" data-addr="<?= $e($center->getAddress()) ?>" data-phone="<?= $e($center->getPhone()) ?>">
                <h3><?= $e($center->getName()) ?></h3>
                <p class="muted"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($center->getAddress()) ?></p>
                <div class="action-row">
                    <?php if ($center->getPhone() !== ''): ?>
                        <a href="tel:+216<?= str_replace(' ', '', $center->getPhone()) ?>" class="btn btn-outline btn-sm mono">
                            <i class="fa-solid fa-phone" aria-hidden="true"></i> <?= $e($center->getPhone()) ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($center->getUrl() !== ''): ?>
                        <a href="<?= $e($center->getUrl()) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm"
                           aria-label="Page officielle : <?= $e($center->getName()) ?>">
                            <?= $center->getPhone() !== '' ? 'Page officielle' : 'Téléphones sur cnts.tn' ?>
                        </a>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
