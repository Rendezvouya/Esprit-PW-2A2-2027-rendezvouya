<?php
/**
 * Champs d'un donneur, communs à l'inscription, à sa modification et au Back Office.
 * Variables attendues : string $idPrefix, ?BloodRegistrationModel $donor, array $donorOld, array $donorErrors,
 * ?BloodDriveModel $donorDrive (limites d'âge dans le navigateur ; null si la collecte reste à choisir)
 */
$donorName  = (string) ($donorOld['full_name'] ?? $donor?->getFullName() ?? '');
$donorPhone = (string) ($donorOld['phone'] ?? $donor?->getPhone() ?? '');
$donorBirth = (string) ($donorOld['birth_date'] ?? $donor?->getBirthDate() ?? '');
$donorGroup = (string) ($donorOld['blood_group'] ?? $donor?->getBloodGroup() ?? 'Inconnu');
$refDate    = $donorDrive !== null ? $donorDrive->getDriveDate() : date('Y-m-d');
$birthLimit = static fn (string $shift): string => date('Y-m-d', (int) strtotime($refDate . $shift));
?>
<div class="form-group">
    <label for="<?= $idPrefix ?>_name">Nom complet *</label>
    <input type="text" id="<?= $idPrefix ?>_name" name="full_name" value="<?= $e($donorName) ?>" autocomplete="name"
           required data-validate-minlen="3" data-validate-maxlen="120" maxlength="120">
    <small class="field-error" aria-live="polite"><?= $e((string) ($donorErrors['full_name'] ?? '')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $idPrefix ?>_phone">Téléphone *</label>
    <input type="tel" id="<?= $idPrefix ?>_phone" name="phone" value="<?= $e($donorPhone) ?>" autocomplete="tel-national"
           inputmode="numeric" maxlength="12" required data-validate-type="phone" placeholder="8 chiffres">
    <small class="field-error" aria-live="polite"><?= $e((string) ($donorErrors['phone'] ?? '')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $idPrefix ?>_birth">Date de naissance *</label>
    <input type="date" id="<?= $idPrefix ?>_birth" name="birth_date" value="<?= $e($donorBirth) ?>" required
           data-validate-type="donor_birth"
           min="<?= $birthLimit(' -' . (BloodDriveController::MAX_AGE + 1) . ' years +1 day') ?>"
           max="<?= $birthLimit(' -' . BloodDriveController::MIN_AGE . ' years') ?>">
    <small class="field-error" aria-live="polite"><?= $e((string) ($donorErrors['birth_date'] ?? '')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $idPrefix ?>_group">Groupe sanguin *</label>
    <select id="<?= $idPrefix ?>_group" name="blood_group" required>
        <?php foreach (BloodDriveController::BLOOD_GROUPS as $group): ?>
            <option value="<?= $e($group) ?>" <?= $donorGroup === $group ? 'selected' : '' ?>><?= $e($group) ?></option>
        <?php endforeach; ?>
    </select>
    <small class="field-error" aria-live="polite"><?= $e((string) ($donorErrors['blood_group'] ?? '')) ?></small>
</div>
