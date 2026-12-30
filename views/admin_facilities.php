<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var FacilityModel[] $facilities */
/** @var FacilityModel[] $pharmacies */
/** @var PharmacyDutyModel[] $duties */
$facilities   = $facilities ?? [];
$pharmacies   = $pharmacies ?? [];
$duties       = $duties ?? [];
$governorates = $governorates ?? [];
$filterType   = (string) ($filterType ?? '');
$filterGov    = (string) ($filterGov ?? '');
$filterQuery  = (string) ($filterQuery ?? '');
$editId       = (int) ($editId ?? 0);
$editDutyId   = (int) ($editDutyId ?? 0);
$csrfToken    = (string) ($csrfToken ?? '');
$errors       = $errors ?? [];
$old          = $old ?? [];
$pageHeading  = (string) ($pageHeading ?? 'Établissements & planning de garde');

// Entité établissement en édition
$editFacility = null;
if ($editId > 0) {
    foreach ($facilities as $fac) {
        if ($fac->getId() === $editId) {
            $editFacility = $fac;
            break;
        }
    }
}

// Entité garde en édition
$editDuty = null;
if ($editDutyId > 0) {
    foreach ($duties as $d) {
        if ($d->getId() === $editDutyId) {
            $editDuty = $d;
            break;
        }
    }
}

// Comptage KPI par type sur la liste affichée
$typeCounts = ['clinic' => 0, 'pharmacy' => 0, 'laboratory' => 0];
foreach ($facilities as $fac) {
    if (isset($typeCounts[$fac->getType()])) {
        $typeCounts[$fac->getType()]++;
    }
}

// Isolation des erreurs et valeurs rejetées par formulaire
$facOld     = ($old['form'] ?? '') === 'admin_facility' ? $old    : [];
$facErrors  = ($old['form'] ?? '') === 'admin_facility' ? $errors : [];
$dutyOld    = ($old['form'] ?? '') === 'admin_duty'     ? $old    : [];
$dutyErrors = ($old['form'] ?? '') === 'admin_duty'     ? $errors : [];

// Valeurs pré-remplies du formulaire établissement
$fType  = (string) ($facOld['type']          ?? ($editFacility ? $editFacility->getType() : 'clinic'));
$fName  = (string) ($facOld['name']          ?? ($editFacility ? $editFacility->getName() : ''));
$fGov   = (string) ($facOld['governorate']   ?? ($editFacility ? $editFacility->getGovernorate() : 'Tunis'));
$fAddr  = (string) ($facOld['address']       ?? ($editFacility ? $editFacility->getAddress() : ''));
$fPhone = (string) ($facOld['phone']         ?? ($editFacility ? $editFacility->getPhone() : ''));
$fHours = (string) ($facOld['opening_hours'] ?? ($editFacility ? $editFacility->getOpeningHours() : ''));
$fLat   = (string) ($facOld['latitude']      ?? ($editFacility && $editFacility->getLatitude() !== null ? (string) $editFacility->getLatitude() : ''));
$fLng   = (string) ($facOld['longitude']     ?? ($editFacility && $editFacility->getLongitude() !== null ? (string) $editFacility->getLongitude() : ''));
$fDesc  = (string) ($facOld['description']   ?? ($editFacility ? $editFacility->getDescription() : ''));
$fCnam  = $facOld !== [] ? !empty($facOld['accepts_cnam'])  : ($editFacility ? $editFacility->acceptsCnam()  : false);
$fH24   = $facOld !== [] ? !empty($facOld['open_24_7'])     : ($editFacility ? $editFacility->isOpen247()    : false);
$fEmerg = $facOld !== [] ? !empty($facOld['has_emergency']) : ($editFacility ? $editFacility->hasEmergency() : false);

// Valeurs pré-remplies du formulaire garde
$dFacId = (int)    ($dutyOld['facility_id'] ?? ($editDuty ? $editDuty->getFacilityId() : 0));
$dDate  = (string) ($dutyOld['duty_date']   ?? ($editDuty ? $editDuty->getDutyDate()   : date('Y-m-d')));
$dType  = (string) ($dutyOld['duty_type']   ?? ($editDuty ? $editDuty->getDutyType()   : 'garde'));
$dStart = (string) ($dutyOld['start_time']  ?? ($editDuty ? $editDuty->getStartTime()  : '08:00'));
$dEnd   = (string) ($dutyOld['end_time']    ?? ($editDuty ? $editDuty->getEndTime()    : '20:00'));
$dNotes = (string) ($dutyOld['notes']       ?? ($editDuty ? $editDuty->getNotes()      : ''));
?>

<h1><?= $e($pageHeading) ?></h1>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- KPIs -->
<section class="kpi-grid mb-20">
    <div class="kpi-card">
        <span class="kpi-label">Cliniques</span>
        <strong class="kpi-value"><?= $typeCounts['clinic'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Pharmacies</span>
        <strong class="kpi-value"><?= $typeCounts['pharmacy'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Laboratoires</span>
        <strong class="kpi-value"><?= $typeCounts['laboratory'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Gardes à venir</span>
        <strong class="kpi-value"><?= count($duties) ?></strong>
    </div>
</section>

<!-- Onglets ancres -->
<div class="admin-tabs mb-20">
    <a href="index.php?action=admin_facilities" class="admin-tab <?= $editDutyId === 0 ? 'active' : '' ?>">Établissements</a>
    <a href="index.php?action=admin_facilities#duties" class="admin-tab <?= $editDutyId > 0 ? 'active' : '' ?>">Planning de garde</a>
</div>

<!-- ===== FORMULAIRE ÉTABLISSEMENT ===== -->
<section class="admin-card mb-24" id="facility-form">
    <div class="admin-card-header">
        <h2><?= $editFacility !== null ? 'Modifier l\'établissement #' . $editFacility->getId() : 'Ajouter un établissement' ?></h2>
    </div>

    <form method="POST" action="index.php?action=admin_facility_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="admin_facility">
        <?php if ($editFacility !== null): ?>
            <input type="hidden" name="facility_id" value="<?= $editFacility->getId() ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="af_type">Type *</label>
            <select id="af_type" name="type" required>
                <?php foreach (FacilityController::TYPES as $key => $label): ?>
                    <option value="<?= $e($key) ?>" <?= $fType === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['type'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="af_name">Nom *</label>
            <input type="text" id="af_name" name="name" data-validate-type="label" value="<?= $e($fName) ?>"
                   required data-validate-minlen="2" data-validate-maxlen="150" maxlength="150">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['name'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="af_gov">Gouvernorat *</label>
            <select id="af_gov" name="governorate" required>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $fGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['governorate'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="af_phone">Téléphone (8 chiffres) *</label>
            <input type="tel" id="af_phone" name="phone" value="<?= $e($fPhone) ?>"
                   placeholder="71700101" required data-validate-type="phone">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['phone'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="af_addr">Adresse *</label>
            <input type="text" id="af_addr" name="address" value="<?= $e($fAddr) ?>"
                   required data-validate-minlen="5" data-validate-maxlen="255" maxlength="255">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['address'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="af_hours">Horaires d'ouverture</label>
            <input type="text" id="af_hours" name="opening_hours" value="<?= $e($fHours) ?>"
                   placeholder="Lun-Sam 08:00-19:30" data-validate-maxlen="120" maxlength="120">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['opening_hours'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="af_lat">Latitude</label>
            <input type="text" id="af_lat" name="latitude" value="<?= $e($fLat) ?>"
                   placeholder="36.8468" data-validate-range="-90,90">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['latitude'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="af_lng">Longitude</label>
            <input type="text" id="af_lng" name="longitude" value="<?= $e($fLng) ?>"
                   placeholder="10.1965" data-validate-range="-180,180">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['longitude'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="af_desc">Description</label>
            <textarea id="af_desc" name="description" data-validate-type="text" rows="3"
                      data-validate-maxlen="500" maxlength="500"><?= $e($fDesc) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['description'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all toggle-row">
            <label class="toggle"><input type="checkbox" name="accepts_cnam" value="1" <?= $fCnam ? 'checked' : '' ?>> CNAM</label>
            <label class="toggle"><input type="checkbox" name="open_24_7" value="1" <?= $fH24 ? 'checked' : '' ?>> Ouvert 24h/24</label>
            <label class="toggle"><input type="checkbox" name="has_emergency" value="1" <?= $fEmerg ? 'checked' : '' ?>> Urgences</label>
        </div>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editFacility !== null ? 'Enregistrer les modifications' : 'Créer l\'établissement' ?>
            </button>
            <?php if ($editFacility !== null): ?>
                <a href="index.php?action=admin_facilities" class="btn btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- Filtres établissements -->
<form method="GET" action="index.php" class="filter-bar mb-16">
    <input type="hidden" name="action" value="admin_facilities">
    <div class="search-row">
        <div class="form-group">
            <label for="af_q">Rechercher</label>
            <input type="search" id="af_q" name="q" value="<?= $e($filterQuery) ?>" placeholder="Nom ou adresse…">
        </div>
        <div class="form-group">
            <label for="af_ftype">Type</label>
            <select id="af_ftype" name="type">
                <option value="">Tous</option>
                <?php foreach (FacilityController::TYPES as $key => $label): ?>
                    <option value="<?= $e($key) ?>" <?= $filterType === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="af_fgov">Gouvernorat</label>
            <select id="af_fgov" name="governorate">
                <option value="">Tous</option>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $filterGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?php if ($filterQuery !== '' || $filterType !== '' || $filterGov !== ''): ?>
            <a href="index.php?action=admin_facilities" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<!-- Table établissements -->
<div class="table-wrapper mb-32">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nom</th>
                <th>Type</th>
                <th>Gouvernorat</th>
                <th>Téléphone</th>
                <th>Services</th>
                <th class="table-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($facilities)): ?>
                <tr><td colspan="7" class="muted">Aucun établissement trouvé.</td></tr>
            <?php else: ?>
                <?php foreach ($facilities as $fac): ?>
                    <tr>
                        <td data-label="#"><?= $fac->getId() ?></td>
                        <td data-label="Nom">
                            <strong><?= $e($fac->getName()) ?></strong><br>
                            <small class="muted"><?= $e($fac->getAddress()) ?></small>
                        </td>
                        <td data-label="Type"><?= $e(FacilityController::TYPES[$fac->getType()] ?? $fac->getType()) ?></td>
                        <td data-label="Gouvernorat"><?= $e($fac->getGovernorate()) ?></td>
                        <td data-label="Téléphone" class="mono"><?= $e($fac->getPhone()) ?></td>
                        <td data-label="Services">
                            <div class="badge-row">
                                <?php if ($fac->acceptsCnam()): ?><span class="badge badge-success">CNAM</span><?php endif; ?>
                                <?php if ($fac->isOpen247()): ?><span class="badge badge-info">24h/24</span><?php endif; ?>
                                <?php if ($fac->hasEmergency()): ?><span class="badge badge-danger">Urgences</span><?php endif; ?>
                            </div>
                        </td>
                        <td class="table-actions">
                            <a href="index.php?action=admin_facilities&edit=<?= $fac->getId() ?>#facility-form"
                               class="btn btn-outline btn-sm">Modifier</a>
                            <form method="POST" action="index.php?action=admin_facility_delete" style="display:inline"
                                  data-confirm="Supprimer « <?= $e($fac->getName()) ?> » et ses gardes ?" data-validate="true" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="facility_id" value="<?= $fac->getId() ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ===== SECTION GARDES DE PHARMACIE ===== -->
<section class="admin-card mb-20" id="duties">
    <div class="admin-card-header">
        <h2><?= $editDuty !== null ? 'Modifier la garde #' . $editDuty->getId() : 'Planifier une garde de pharmacie' ?></h2>
    </div>

    <form method="POST" action="index.php?action=admin_duty_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="admin_duty">
        <?php if ($editDuty !== null): ?>
            <input type="hidden" name="duty_id" value="<?= $editDuty->getId() ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="ad_fac">Pharmacie *</label>
            <select id="ad_fac" name="facility_id" required>
                <option value="">— Choisir une pharmacie —</option>
                <?php foreach ($pharmacies as $ph): ?>
                    <option value="<?= $ph->getId() ?>" <?= $dFacId === $ph->getId() ? 'selected' : '' ?>>
                        <?= $e($ph->getName() . ' (' . $ph->getGovernorate() . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['facility_id'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="ad_date">Date de garde *</label>
            <input type="date" id="ad_date" name="duty_date" value="<?= $e($dDate) ?>" required>
            <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['duty_date'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="ad_type">Type de garde *</label>
            <select id="ad_type" name="duty_type" required>
                <?php foreach (FacilityController::DUTY_TYPES as $key => $label): ?>
                    <option value="<?= $e($key) ?>" <?= $dType === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['duty_type'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="ad_start">Heure de début *</label>
            <input type="time" id="ad_start" name="start_time" value="<?= $e($dStart) ?>" required>
            <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['start_time'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="ad_end">Heure de fin *</label>
            <input type="time" id="ad_end" name="end_time" value="<?= $e($dEnd) ?>" required>
            <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['end_time'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="ad_notes">Notes</label>
            <input type="text" id="ad_notes" name="notes" value="<?= $e($dNotes) ?>"
                   maxlength="200" data-validate-maxlen="200">
            <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['notes'] ?? '')) ?></small>
        </div>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editDuty !== null ? 'Enregistrer la garde' : 'Ajouter la garde' ?>
            </button>
            <?php if ($editDuty !== null): ?>
                <a href="index.php?action=admin_facilities#duties" class="btn btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- Table gardes à venir -->
<div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Pharmacie</th>
                <th>Gouvernorat</th>
                <th>Type</th>
                <th>Horaires</th>
                <th>Notes</th>
                <th class="table-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($duties)): ?>
                <tr><td colspan="8" class="muted">Aucune garde à venir.</td></tr>
            <?php else: ?>
                <?php foreach ($duties as $duty): ?>
                    <tr>
                        <td data-label="#"><?= $duty->getId() ?></td>
                        <td data-label="Date" class="mono"><?= $e($duty->getDutyDate()) ?></td>
                        <td data-label="Pharmacie"><strong><?= $e($duty->getFacilityName()) ?></strong></td>
                        <td data-label="Gouvernorat"><?= $e($duty->getGovernorate()) ?></td>
                        <td data-label="Type">
                            <span class="badge <?= $duty->getDutyType() === 'nuit' ? 'badge-warning' : 'badge-success' ?>">
                                <?= $e(FacilityController::DUTY_TYPES[$duty->getDutyType()] ?? $duty->getDutyType()) ?>
                            </span>
                        </td>
                        <td data-label="Horaires" class="mono"><?= $e($duty->getStartTime()) ?> – <?= $e($duty->getEndTime()) ?></td>
                        <td data-label="Notes"><?= $e($duty->getNotes() !== '' ? $duty->getNotes() : '—') ?></td>
                        <td class="table-actions">
                            <a href="index.php?action=admin_facilities&edit_duty=<?= $duty->getId() ?>#duties"
                               class="btn btn-outline btn-sm">Modifier</a>
                            <form method="POST" action="index.php?action=admin_duty_delete" style="display:inline"
                                  data-confirm="Supprimer la garde #<?= $duty->getId() ?> ?" data-validate="true" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="duty_id" value="<?= $duty->getId() ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
