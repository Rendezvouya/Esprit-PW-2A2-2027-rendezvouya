<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var BloodCenterModel[] $centers */
/** @var BloodDriveModel[] $drives */
/** @var BloodRegistrationModel[] $registrations */
/** @var ?BloodCenterModel $editCenter */
/** @var ?BloodDriveModel $editDrive */
/** @var ?BloodRegistrationModel $editRegistration */
$centers          = $centers ?? [];
$drives           = $drives ?? [];
$registrations    = $registrations ?? [];
$editCenter       = $editCenter ?? null;
$editDrive        = $editDrive ?? null;
$editRegistration = $editRegistration ?? null;
$filterDrive      = (int) ($filterDrive ?? 0);
$governorates     = $governorates ?? [];
$csrfToken        = (string) ($csrfToken ?? '');
$errors           = $errors ?? [];
$old              = $old ?? [];
$pageHeading      = (string) ($pageHeading ?? 'Don du sang');

// Isolation des erreurs et valeurs rejetées par formulaire
$centerOld    = ($old['form'] ?? '') === 'admin_blood_center' ? $old    : [];
$centerErrors = ($old['form'] ?? '') === 'admin_blood_center' ? $errors : [];
$driveOld     = ($old['form'] ?? '') === 'admin_blood_drive' ? $old    : [];
$driveErrors  = ($old['form'] ?? '') === 'admin_blood_drive' ? $errors : [];
$regOld       = ($old['form'] ?? '') === 'admin_blood_registration' ? $old    : [];
$regErrors    = ($old['form'] ?? '') === 'admin_blood_registration' ? $errors : [];

$dCenterId = (int) ($driveOld['center_id']   ?? $editDrive?->getCenterId()    ?? 0);
$dTitle    = (string) ($driveOld['title']       ?? $editDrive?->getTitle()       ?? '');
$dGov      = (string) ($driveOld['governorate'] ?? $editDrive?->getGovernorate() ?? 'Tunis');
$dAddress  = (string) ($driveOld['address']     ?? $editDrive?->getAddress()     ?? '');
$dDate     = (string) ($driveOld['drive_date']  ?? $editDrive?->getDriveDate()   ?? '');
$dStart    = (string) ($driveOld['start_time']  ?? $editDrive?->getStartTime()   ?? '09:00');
$dEnd      = (string) ($driveOld['end_time']    ?? $editDrive?->getEndTime()     ?? '15:00');
$dCapacity = (string) ($driveOld['capacity']    ?? $editDrive?->getCapacity()    ?? '');
$dDesc     = (string) ($driveOld['description'] ?? $editDrive?->getDescription() ?? '');
$rDrive    = (int) ($regOld['drive_id'] ?? $editRegistration?->getDriveId() ?? $filterDrive);

$upcoming = array_filter($drives, static fn (BloodDriveModel $d): bool => !$d->isOver());
?>

<h1><?= $e($pageHeading) ?></h1>

<?php require __DIR__ . '/includes/flash.php'; ?>

<section class="kpi-grid mb-20">
    <div class="kpi-card">
        <span class="kpi-label">Collectes à venir</span>
        <strong class="kpi-value"><?= count($upcoming) ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Donneurs inscrits (à venir)</span>
        <strong class="kpi-value"><?= array_sum(array_map(static fn (BloodDriveModel $d): int => $d->getRegisteredCount(), $upcoming)) ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Places libres (à venir)</span>
        <strong class="kpi-value"><?= array_sum(array_map(static fn (BloodDriveModel $d): int => $d->getPlacesLeft(), $upcoming)) ?></strong>
    </div>
</section>

<!-- ===== COLLECTES ===== -->
<section class="admin-card mb-24" id="drive-form">
    <div class="admin-card-header">
        <h2><?= $editDrive !== null ? 'Modifier la collecte #' . $editDrive->getId() : 'Ajouter une collecte' ?></h2>
    </div>
    <form method="POST" action="index.php?action=admin_blood_drive_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="admin_blood_drive">
        <input type="hidden" name="drive_id" value="<?= $editDrive?->getId() ?? 0 ?>">

        <div class="form-group">
            <label for="ad_title">Titre *</label>
            <input type="text" id="ad_title" name="title" value="<?= $e($dTitle) ?>"
                   required data-validate-minlen="4" data-validate-maxlen="150" maxlength="150">
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['title'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ad_center">Centre CNTS organisateur</label>
            <select id="ad_center" name="center_id">
                <option value="0">— Aucun centre rattaché —</option>
                <?php foreach ($centers as $c): ?>
                    <option value="<?= $c->getId() ?>" <?= $dCenterId === $c->getId() ? 'selected' : '' ?>>
                        <?= $e($c->getName()) ?> (<?= $e($c->getGovernorate()) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['center_id'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ad_gov">Gouvernorat *</label>
            <select id="ad_gov" name="governorate" required>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $dGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['governorate'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ad_address">Adresse *</label>
            <input type="text" id="ad_address" name="address" value="<?= $e($dAddress) ?>"
                   required data-validate-minlen="5" data-validate-maxlen="200" maxlength="200">
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['address'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ad_date">Date *</label>
            <input type="date" id="ad_date" name="drive_date" value="<?= $e($dDate) ?>" required
                   <?= $editDrive === null || !$editDrive->isOver() ? 'data-validate-type="future_date"' : '' ?>>
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['drive_date'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ad_start">Heure de début *</label>
            <input type="time" id="ad_start" name="start_time" value="<?= $e($dStart) ?>" required>
            <small class="field-error" aria-live="polite"></small>
        </div>
        <div class="form-group">
            <label for="ad_end">Heure de fin *</label>
            <input type="time" id="ad_end" name="end_time" value="<?= $e($dEnd) ?>" required data-validate-after="ad_start">
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['end_time'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ad_capacity">Nombre de places *</label>
            <input type="number" id="ad_capacity" name="capacity" value="<?= $e($dCapacity) ?>" required
                   min="1" max="<?= BloodDriveController::MAX_CAPACITY ?>" step="1" data-validate-type="integer" data-validate-range="1,<?= BloodDriveController::MAX_CAPACITY ?>">
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['capacity'] ?? '')) ?></small>
        </div>
        <div class="form-group span-all">
            <label for="ad_desc">Description</label>
            <textarea id="ad_desc" name="description" rows="2" maxlength="500"
                      data-validate-type="text" data-validate-maxlen="500"><?= $e($dDesc) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e((string) ($driveErrors['description'] ?? '')) ?></small>
        </div>
        <div class="form-group span-all">
            <div class="action-row">
                <button type="submit" class="btn btn-primary"><?= $editDrive !== null ? 'Enregistrer' : 'Ajouter la collecte' ?></button>
                <?php if ($editDrive !== null): ?>
                    <a href="index.php?action=admin_blood" class="btn btn-outline">Annuler</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>

<div class="table-wrapper mb-32">
    <table>
        <thead>
            <tr>
                <th>Collecte</th>
                <th>Lieu</th>
                <th>Date</th>
                <th>Inscrits</th>
                <th>État</th>
                <th class="table-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($drives)): ?>
            <tr><td colspan="6" class="muted">Aucune collecte.</td></tr>
        <?php endif; ?>
        <?php foreach ($drives as $drive): ?>
            <tr>
                <td data-label="Collecte">
                    <strong><?= $e($drive->getTitle()) ?></strong>
                    <?php if ($drive->getCenterName() !== ''): ?>
                        <div class="muted" style="font-size:.82rem;"><?= $e($drive->getCenterName()) ?></div>
                    <?php endif; ?>
                </td>
                <td data-label="Lieu"><?= $e($drive->getGovernorate()) ?></td>
                <td data-label="Date"><?= $e($drive->getSchedule()) ?></td>
                <td data-label="Inscrits" class="mono"><?= $drive->getRegisteredCount() ?> / <?= $drive->getCapacity() ?></td>
                <td data-label="État">
                    <?php if ($drive->isOver()): ?>
                        <span class="badge">Terminée</span>
                    <?php elseif ($drive->getPlacesLeft() === 0): ?>
                        <span class="badge badge-danger">Complète</span>
                    <?php else: ?>
                        <span class="badge badge-success">Ouverte</span>
                    <?php endif; ?>
                </td>
                <td class="table-actions">
                    <a href="index.php?action=admin_blood&drive=<?= $drive->getId() ?>#registrations" class="btn btn-outline btn-sm">Inscrits</a>
                    <a href="index.php?action=admin_blood&edit=<?= $drive->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
                    <form method="POST" action="index.php?action=admin_blood_drive_delete" style="display:inline"
                          data-confirm="Supprimer « <?= $e($drive->getTitle()) ?> » et ses <?= $drive->getRegisteredCount() ?> inscription(s) ?" data-validate="true" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="drive_id" value="<?= $drive->getId() ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- ===== INSCRIPTIONS ===== -->
<section class="admin-card mb-24" id="registration-form">
    <div class="admin-card-header">
        <h2><?= $editRegistration !== null ? 'Modifier l\'inscription ' . $e($editRegistration->getCode()) : 'Ajouter une inscription' ?></h2>
    </div>
    <form method="POST" action="index.php?action=admin_blood_registration_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="admin_blood_registration">
        <input type="hidden" name="registration_id" value="<?= $editRegistration?->getId() ?? 0 ?>">

        <div class="form-group">
            <label for="ar_drive">Collecte *</label>
            <select id="ar_drive" name="drive_id" required>
                <option value="">Choisir…</option>
                <?php foreach ($drives as $drive): ?>
                    <?php if (!$drive->isOver() || $drive->getId() === $editRegistration?->getDriveId()): ?>
                        <option value="<?= $drive->getId() ?>" <?= $rDrive === $drive->getId() ? 'selected' : '' ?>>
                            <?= $e($drive->getTitle()) ?> (<?= $drive->getRegisteredCount() ?> / <?= $drive->getCapacity() ?>)
                        </option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($regErrors['drive_id'] ?? '')) ?></small>
        </div>
        <?php
        $idPrefix    = 'ar';
        $donor       = $editRegistration;
        $donorDrive  = null;
        $donorOld    = $regOld;
        $donorErrors = $regErrors;
        require __DIR__ . '/includes/donor_fields.php';
        ?>
        <div class="form-group span-all">
            <div class="action-row">
                <button type="submit" class="btn btn-primary"><?= $editRegistration !== null ? 'Enregistrer' : 'Ajouter l\'inscription' ?></button>
                <?php if ($editRegistration !== null): ?>
                    <a href="index.php?action=admin_blood#registrations" class="btn btn-outline">Annuler</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>

<section id="registrations">
    <form method="GET" action="index.php" class="filter-bar mb-20" role="search">
        <input type="hidden" name="action" value="admin_blood">
        <div class="search-row">
            <div class="form-group">
                <label for="af_drive">Inscriptions de la collecte</label>
                <select id="af_drive" name="drive">
                    <option value="0">Toutes</option>
                    <?php foreach ($drives as $drive): ?>
                        <option value="<?= $drive->getId() ?>" <?= $filterDrive === $drive->getId() ? 'selected' : '' ?>><?= $e($drive->getTitle()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        </div>
    </form>

    <div class="table-wrapper mb-32">
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Donneur</th>
                    <th>Téléphone</th>
                    <th>Né(e) le</th>
                    <th>Groupe</th>
                    <th>Collecte</th>
                    <th class="table-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($registrations)): ?>
                <tr><td colspan="7" class="muted">Aucune inscription.</td></tr>
            <?php endif; ?>
            <?php foreach ($registrations as $reg): ?>
                <tr>
                    <td data-label="Code" class="mono"><?= $e($reg->getCode()) ?></td>
                    <td data-label="Donneur"><strong><?= $e($reg->getFullName()) ?></strong></td>
                    <td data-label="Téléphone" class="mono"><?= $e($reg->getPhone()) ?></td>
                    <td data-label="Né(e) le"><?= date('d/m/Y', (int) strtotime($reg->getBirthDate())) ?></td>
                    <td data-label="Groupe"><?= $e($reg->getBloodGroup()) ?></td>
                    <td data-label="Collecte"><?= $e($reg->getDrive()->getTitle()) ?></td>
                    <td class="table-actions">
                        <a href="index.php?action=admin_blood&edit_registration=<?= $reg->getId() ?>#registration-form" class="btn btn-outline btn-sm">Modifier</a>
                        <form method="POST" action="index.php?action=admin_blood_registration_delete" style="display:inline"
                              data-confirm="Supprimer l'inscription de <?= $e($reg->getFullName()) ?> ?" data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="registration_id" value="<?= $reg->getId() ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ===== CENTRES DE TRANSFUSION (CNTS) ===== -->
<?php
$cName  = (string) ($centerOld['name']        ?? $editCenter?->getName()        ?? '');
$cGov   = (string) ($centerOld['governorate'] ?? $editCenter?->getGovernorate() ?? 'Tunis');
$cAddr  = (string) ($centerOld['address']     ?? $editCenter?->getAddress()     ?? '');
$cPhone = (string) ($centerOld['phone']       ?? $editCenter?->getPhone()       ?? '');
$cUrl   = (string) ($centerOld['url']         ?? $editCenter?->getUrl()         ?? '');
?>
<section class="admin-card mb-24" id="centers">
    <div class="admin-card-header">
        <h2><?= $editCenter !== null ? 'Modifier le centre CNTS #' . $editCenter->getId() : 'Ajouter un centre de transfusion (CNTS)' ?></h2>
    </div>
    <form method="POST" action="index.php?action=admin_blood_center_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="admin_blood_center">
        <input type="hidden" name="center_id" value="<?= $editCenter?->getId() ?? 0 ?>">

        <div class="form-group">
            <label for="ac_name">Nom du centre *</label>
            <input type="text" id="ac_name" name="name" value="<?= $e($cName) ?>" required data-validate-minlen="4" maxlength="150">
            <small class="field-error" aria-live="polite"><?= $e((string) ($centerErrors['name'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ac_gov">Gouvernorat *</label>
            <select id="ac_gov" name="governorate" required>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $cGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($centerErrors['governorate'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ac_addr">Adresse *</label>
            <input type="text" id="ac_addr" name="address" value="<?= $e($cAddr) ?>" required data-validate-minlen="5" maxlength="200">
            <small class="field-error" aria-live="polite"><?= $e((string) ($centerErrors['address'] ?? '')) ?></small>
        </div>
        <div class="form-group">
            <label for="ac_phone">Téléphone</label>
            <input type="tel" id="ac_phone" name="phone" value="<?= $e($cPhone) ?>" maxlength="20" placeholder="71 573 884">
            <small class="field-error" aria-live="polite"><?= $e((string) ($centerErrors['phone'] ?? '')) ?></small>
        </div>
        <div class="form-group span-all">
            <label for="ac_url">Lien officiel (cnts.tn)</label>
            <input type="url" id="ac_url" name="url" value="<?= $e($cUrl) ?>" maxlength="255" placeholder="http://www.cnts.tn/...">
            <small class="field-error" aria-live="polite"><?= $e((string) ($centerErrors['url'] ?? '')) ?></small>
        </div>
        <div class="form-group span-all">
            <div class="action-row">
                <button type="submit" class="btn btn-primary"><?= $editCenter !== null ? 'Enregistrer' : 'Ajouter le centre' ?></button>
                <?php if ($editCenter !== null): ?>
                    <a href="index.php?action=admin_blood#centers" class="btn btn-outline">Annuler</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</section>

<div class="table-wrapper mb-32">
    <table>
        <thead>
            <tr>
                <th>Centre CNTS</th>
                <th>Gouvernorat</th>
                <th>Téléphone</th>
                <th>Collectes liées</th>
                <th class="table-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($centers)): ?>
            <tr><td colspan="5" class="muted">Aucun centre.</td></tr>
        <?php endif; ?>
        <?php foreach ($centers as $c): ?>
            <tr>
                <td data-label="Centre"><strong><?= $e($c->getName()) ?></strong><div class="muted" style="font-size:.82rem;"><?= $e($c->getAddress()) ?></div></td>
                <td data-label="Gouvernorat"><?= $e($c->getGovernorate()) ?></td>
                <td data-label="Téléphone" class="mono"><?= $e($c->getPhone() ?: '—') ?></td>
                <td data-label="Collectes liées" class="mono"><?= $c->getDriveCount() ?></td>
                <td class="table-actions">
                    <a href="index.php?action=admin_blood&edit_center=<?= $c->getId() ?>#centers" class="btn btn-outline btn-sm">Modifier</a>
                    <form method="POST" action="index.php?action=admin_blood_center_delete" style="display:inline"
                          data-confirm="Supprimer le centre « <?= $e($c->getName()) ?> » ?" data-validate="true" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="center_id" value="<?= $c->getId() ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
