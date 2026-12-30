<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var ClinicOfferModel $offer */
$old    = $old ?? [];
$errors = $errors ?? [];
$isDoctor = ($currentRole ?? '') === 'doctor';

// POST échoué : on garde la saisie ; sinon les valeurs enregistrées
$val = static fn (string $field, string $saved): string => (string) ($old[$field] ?? $saved);
$gov = $val('governorate', $offer->getGovernorate());
$status = $val('status', $offer->getStatus());
?>
<div class="page-header">
    <div>
        <h1>Modifier l'offre</h1>
        <p><?= $e($offer->getClinicName()) ?> &bull; <a href="<?= $e($backUrl) ?>">Retour aux offres</a></p>
    </div>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<section class="card" style="max-width:760px;">
    <form method="POST" action="index.php?action=offer_update" class="form-stack" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <input type="hidden" name="offer_id" value="<?= $offer->getId() ?>">

        <div class="form-group">
            <label for="of_title">Intitulé du poste *</label>
            <input type="text" id="of_title" name="title" value="<?= $e($val('title', $offer->getTitle())) ?>" required data-validate-minlen="4" data-validate-maxlen="150">
            <small class="field-error" aria-live="polite"><?= $e($errors['title'] ?? '') ?></small>
        </div>

        <div class="form-row-2">
            <?php if (!$isDoctor): ?>
                <div class="form-group">
                    <label for="of_spec">Spécialité *</label>
                    <input type="text" id="of_spec" name="specialty" value="<?= $e($val('specialty', $offer->getSpecialty())) ?>" required data-validate-minlen="2" data-validate-maxlen="100">
                    <small class="field-error" aria-live="polite"><?= $e($errors['specialty'] ?? '') ?></small>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="of_gov">Gouvernorat</label>
                <select id="of_gov" name="governorate">
                    <?php foreach ($governorates ?? [] as $option): ?>
                        <option value="<?= $e($option) ?>" <?= $gov === $option ? 'selected' : '' ?>><?= $e($option) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"><?= $e($errors['governorate'] ?? '') ?></small>
            </div>
        </div>

        <div class="form-row-2">
            <div class="form-group">
                <label for="of_contract">Type de contrat *</label>
                <input type="text" id="of_contract" name="contract_type" value="<?= $e($val('contract_type', $offer->getContractType())) ?>" required data-validate-minlen="2" data-validate-maxlen="40">
                <small class="field-error" aria-live="polite"><?= $e($errors['contract_type'] ?? '') ?></small>
            </div>
            <div class="form-group">
                <label for="of_salary">Rémunération</label>
                <input type="text" id="of_salary" name="salary_range" value="<?= $e($val('salary_range', $offer->getSalaryRange())) ?>" data-validate-maxlen="80">
                <small class="field-error" aria-live="polite"><?= $e($errors['salary_range'] ?? '') ?></small>
            </div>
        </div>

        <div class="form-group">
            <label for="of_desc">Description du poste *</label>
            <textarea id="of_desc" name="description" data-validate-type="text" rows="4" required data-validate-minlen="10" data-validate-maxlen="3000"><?= $e($val('description', $offer->getDescription())) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e($errors['description'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="of_status">Statut</label>
            <select id="of_status" name="status">
                <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Ouverte (visible, on peut postuler)</option>
                <option value="closed" <?= $status === 'closed' ? 'selected' : '' ?>>Clôturée (masquée de la page Offres)</option>
            </select>
        </div>

        <div class="action-row">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= $e($backUrl) ?>" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</section>
