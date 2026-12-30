<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var FacilityModel[] $facilities */
/** @var PharmacyDutyModel[] $duties */
$facilities   = $facilities ?? [];
$duties       = $duties ?? [];
$governorates = $governorates ?? [];
$editId       = (int) ($editId ?? 0);
$editDutyId   = (int) ($editDutyId ?? 0);
$csrfToken    = (string) ($csrfToken ?? '');
$errors       = $errors ?? [];
$old          = $old ?? [];

// Établissement en cours d'édition
$editFacility = null;
foreach ($facilities as $fac) {
    if ($fac->getId() === $editId) {
        $editFacility = $fac;
        break;
    }
}

// Garde en cours d'édition
$editDuty = null;
foreach ($duties as $d) {
    if ($d->getId() === $editDutyId) {
        $editDuty = $d;
        break;
    }
}

// Pharmacies possédées par ce compte clinique (pour le formulaire de garde)
$ownedPharmacies = array_values(array_filter(
    $facilities,
    static fn (FacilityModel $f): bool => $f->getType() === 'pharmacy'
));

// Isolation des erreurs et valeurs rejetées par formulaire
$facOld    = ($old['form'] ?? '') === 'my_facility' ? $old    : [];
$facErrors = ($old['form'] ?? '') === 'my_facility' ? $errors : [];
$dutyOld    = ($old['form'] ?? '') === 'my_duty' ? $old    : [];
$dutyErrors = ($old['form'] ?? '') === 'my_duty' ? $errors : [];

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

<section class="page-header">
    <h1>Mes établissements &amp; gardes</h1>
    <p>Gérez vos cliniques, laboratoires et pharmacies ainsi que le planning de garde de vos pharmacies.</p>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- ===== FORMULAIRE ÉTABLISSEMENT ===== -->
<section class="card mb-24" id="facility-form">
    <h2><?= $editFacility !== null ? 'Modifier l\'établissement #' . $editFacility->getId() : 'Ajouter un établissement' ?></h2>

    <form method="POST" action="index.php?action=facility_save" class="grid-2" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="my_facility">
        <?php if ($editFacility !== null): ?>
            <input type="hidden" name="facility_id" value="<?= $editFacility->getId() ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="mf_type">Type *</label>
            <select id="mf_type" name="type" required>
                <?php foreach (FacilityController::TYPES as $key => $label): ?>
                    <option value="<?= $e($key) ?>" <?= $fType === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['type'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="mf_name">Nom de l'établissement *</label>
            <input type="text" id="mf_name" name="name" data-validate-type="label" value="<?= $e($fName) ?>"
                   required data-validate-minlen="2" data-validate-maxlen="150" maxlength="150">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['name'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="mf_gov">Gouvernorat *</label>
            <select id="mf_gov" name="governorate" required>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $fGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['governorate'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="mf_phone">Téléphone (8 chiffres) *</label>
            <input type="tel" id="mf_phone" name="phone" value="<?= $e($fPhone) ?>"
                   placeholder="71700101" required data-validate-type="phone">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['phone'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="mf_addr">Adresse complète *</label>
            <input type="text" id="mf_addr" name="address" value="<?= $e($fAddr) ?>"
                   required data-validate-minlen="5" data-validate-maxlen="255" maxlength="255">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['address'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="mf_hours">Horaires d'ouverture</label>
            <input type="text" id="mf_hours" name="opening_hours" value="<?= $e($fHours) ?>"
                   placeholder="Lun-Sam 08:00-19:30" data-validate-maxlen="120" maxlength="120">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['opening_hours'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="mf_lat">Latitude (optionnel)</label>
            <input type="text" id="mf_lat" name="latitude" value="<?= $e($fLat) ?>"
                   placeholder="36.8468" data-validate-range="-90,90">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['latitude'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="mf_lng">Longitude (optionnel)</label>
            <input type="text" id="mf_lng" name="longitude" value="<?= $e($fLng) ?>"
                   placeholder="10.1965" data-validate-range="-180,180">
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['longitude'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="mf_desc">Description</label>
            <textarea id="mf_desc" name="description" data-validate-type="text" rows="3"
                      data-validate-maxlen="500" maxlength="500"><?= $e($fDesc) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e((string) ($facErrors['description'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all toggle-row">
            <label class="toggle"><input type="checkbox" name="accepts_cnam" value="1" <?= $fCnam ? 'checked' : '' ?>> Conventionné CNAM</label>
            <label class="toggle"><input type="checkbox" name="open_24_7" value="1" <?= $fH24 ? 'checked' : '' ?>> Ouvert 24h/24</label>
            <label class="toggle"><input type="checkbox" name="has_emergency" value="1" <?= $fEmerg ? 'checked' : '' ?>> Service d'urgences</label>
        </div>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editFacility !== null ? 'Enregistrer les modifications' : 'Ajouter l\'établissement' ?>
            </button>
            <?php if ($editFacility !== null): ?>
                <a href="index.php?action=my_facilities" class="btn btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- ===== LISTE DE MES ÉTABLISSEMENTS ===== -->
<section class="card mb-32">
    <h2>Mes établissements (<?= count($facilities) ?>)</h2>

    <?php if (empty($facilities)): ?>
        <p class="muted">Vous n'avez encore enregistré aucun établissement.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Type</th>
                        <th>Gouvernorat</th>
                        <th>Téléphone</th>
                        <th>Services</th>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($facilities as $fac): ?>
                        <tr>
                            <td data-label="Nom"><strong><?= $e($fac->getName()) ?></strong><br><small class="muted"><?= $e($fac->getAddress()) ?></small></td>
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
                                <a href="index.php?action=my_facilities&edit=<?= $fac->getId() ?>#facility-form"
                                   class="btn btn-outline btn-sm">Modifier</a>
                                <form method="POST" action="index.php?action=facility_delete" style="display:inline"
                                      data-confirm="Supprimer « <?= $e($fac->getName()) ?> » et ses gardes associées ?" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="facility_id" value="<?= $fac->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- ===== PLANNING DE GARDE DE MES PHARMACIES ===== -->
<section class="card mb-24" id="duties">
    <h2><?= $editDuty !== null ? 'Modifier la garde #' . $editDuty->getId() : 'Planifier une garde de pharmacie' ?></h2>

    <?php if (empty($ownedPharmacies)): ?>
        <p class="muted">Ajoutez d'abord un établissement de type « Pharmacie » ci-dessus pour pouvoir planifier des gardes.</p>
    <?php else: ?>
        <form method="POST" action="index.php?action=duty_save" class="grid-2" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="form" value="my_duty">
            <?php if ($editDuty !== null): ?>
                <input type="hidden" name="duty_id" value="<?= $editDuty->getId() ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="md_fac">Pharmacie *</label>
                <select id="md_fac" name="facility_id" required>
                    <option value="">— Choisir une pharmacie —</option>
                    <?php foreach ($ownedPharmacies as $ph): ?>
                        <option value="<?= $ph->getId() ?>" <?= $dFacId === $ph->getId() ? 'selected' : '' ?>>
                            <?= $e($ph->getName() . ' (' . $ph->getGovernorate() . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['facility_id'] ?? '')) ?></small>
            </div>

            <div class="form-group">
                <label for="md_date">Date de garde *</label>
                <input type="date" id="md_date" name="duty_date" value="<?= $e($dDate) ?>"
                       required data-validate-type="future_date">
                <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['duty_date'] ?? '')) ?></small>
            </div>

            <div class="form-group">
                <label for="md_type">Type de garde *</label>
                <select id="md_type" name="duty_type" required>
                    <?php foreach (FacilityController::DUTY_TYPES as $key => $label): ?>
                        <option value="<?= $e($key) ?>" <?= $dType === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['duty_type'] ?? '')) ?></small>
            </div>

            <div class="form-group">
                <label for="md_start">Heure de début *</label>
                <input type="time" id="md_start" name="start_time" value="<?= $e($dStart) ?>" required>
                <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['start_time'] ?? '')) ?></small>
            </div>

            <div class="form-group">
                <label for="md_end">Heure de fin *</label>
                <input type="time" id="md_end" name="end_time" value="<?= $e($dEnd) ?>" required>
                <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['end_time'] ?? '')) ?></small>
            </div>

            <div class="form-group">
                <label for="md_notes">Notes (optionnel)</label>
                <input type="text" id="md_notes" name="notes" value="<?= $e($dNotes) ?>"
                       placeholder="Ex : Sonnette de nuit côté avenue" data-validate-maxlen="200" maxlength="200">
                <small class="field-error" aria-live="polite"><?= $e((string) ($dutyErrors['notes'] ?? '')) ?></small>
            </div>

            <div class="action-row span-all">
                <button type="submit" class="btn btn-primary">
                    <?= $editDuty !== null ? 'Enregistrer la garde' : 'Ajouter au planning' ?>
                </button>
                <?php if ($editDuty !== null): ?>
                    <a href="index.php?action=my_facilities#duties" class="btn btn-outline">Annuler</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</section>

<!-- Tableau des gardes à venir -->
<section class="card">
    <h2>Gardes à venir (<?= count($duties) ?>)</h2>

    <?php if (empty($duties)): ?>
        <p class="muted">Aucune garde planifiée à partir d'aujourd'hui.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Pharmacie</th>
                        <th>Type</th>
                        <th>Horaires</th>
                        <th>Notes</th>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($duties as $duty): ?>
                        <tr>
                            <td data-label="Date" class="mono"><?= $e($duty->getDutyDate()) ?></td>
                            <td data-label="Pharmacie"><strong><?= $e($duty->getFacilityName()) ?></strong></td>
                            <td data-label="Type">
                                <span class="badge <?= $duty->getDutyType() === 'nuit' ? 'badge-warning' : 'badge-success' ?>">
                                    <?= $e(FacilityController::DUTY_TYPES[$duty->getDutyType()] ?? $duty->getDutyType()) ?>
                                </span>
                            </td>
                            <td data-label="Horaires" class="mono"><?= $e($duty->getStartTime()) ?> – <?= $e($duty->getEndTime()) ?></td>
                            <td data-label="Notes"><?= $e($duty->getNotes() !== '' ? $duty->getNotes() : '—') ?></td>
                            <td class="table-actions">
                                <a href="index.php?action=my_facilities&edit_duty=<?= $duty->getId() ?>#duties"
                                   class="btn btn-outline btn-sm">Modifier</a>
                                <form method="POST" action="index.php?action=duty_delete" style="display:inline"
                                      data-confirm="Supprimer cette garde du <?= $e($duty->getDutyDate()) ?> ?" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="duty_id" value="<?= $duty->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
