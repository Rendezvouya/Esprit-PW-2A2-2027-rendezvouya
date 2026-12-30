<?php
/** Candidature : création pour un compte existant, ou modification avec &edit_cand=ID. */
$editCand = $findEdited($candidatures, 'edit_cand');
$cv = (($old['form'] ?? '') === 'admin_cand' ? $old : []) + [
    'user_id'          => '',
    'offer_id'         => '',
    'applicant_name'   => $editCand?->getApplicantName() ?? '',
    'applicant_email'  => $editCand?->getApplicantEmail() ?? '',
    'applicant_phone'  => $editCand?->getApplicantPhone() ?? '',
    'specialty'        => $editCand?->getSpecialty() ?? '',
    'experience_years' => $editCand?->getExperienceYears() ?? 2,
    'motivation'       => $editCand?->getMotivation() ?? '',
];
?>
<section class="admin-card mb-20"<?= $editCand !== null ? ' id="edit"' : '' ?>>
    <div class="admin-card-header"><h2><?= $editCand === null ? 'Ajouter une candidature' : 'Modifier la candidature #' . $editCand->getId() . ' : ' . $e($editCand->getOfferTitle()) ?></h2></div>
    <form method="POST" action="index.php?action=<?= $editCand === null ? 'admin_candidature_create' : 'admin_candidature_update' ?>" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <input type="hidden" name="form" value="admin_cand">
        <?php if ($editCand === null): ?>
            <div class="form-group">
                <label for="ac_user">Compte du candidat *</label>
                <select id="ac_user" name="user_id" required>
                    <option value="">— Choisir un compte —</option>
                    <?php foreach ($users as $u): ?>
                        <?php if (!in_array($u->getRole(), ['user', 'doctor', 'secretary'], true)) continue; ?>
                        <option value="<?= $u->getId() ?>" <?= (int) $cv['user_id'] === $u->getId() ? 'selected' : '' ?>><?= $e($u->getDisplayName()) ?> (<?= $e($u->getEmail()) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="ac_offer">Offre ouverte *</label>
                <select id="ac_offer" name="offer_id" required>
                    <option value="">— Choisir une offre —</option>
                    <?php foreach ($offers as $off): ?>
                        <?php if ($off->getStatus() !== 'open') continue; ?>
                        <option value="<?= $off->getId() ?>" <?= (int) $cv['offer_id'] === $off->getId() ? 'selected' : '' ?>><?= $e($off->getTitle()) ?> (<?= $e($off->getClinicName()) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
        <?php else: ?>
            <input type="hidden" name="candidature_id" value="<?= $editCand->getId() ?>">
        <div class="form-group">
            <label for="ac_name">Nom *</label>
            <input type="text" id="ac_name" name="applicant_name" value="<?= $e((string) $cv['applicant_name']) ?>" required data-validate-minlen="3" data-validate-maxlen="120">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ac_email">Email *</label>
            <input type="email" id="ac_email" name="applicant_email" value="<?= $e((string) $cv['applicant_email']) ?>" required data-validate-type="email">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ac_spec">Spécialité *</label>
            <input type="text" id="ac_spec" name="specialty" value="<?= $e((string) $cv['specialty']) ?>" required data-validate-minlen="2" data-validate-maxlen="100">
            <small class="field-error"></small>
        </div>
        <?php endif; ?>
        <div class="form-group">
            <label for="ac_phone">Téléphone *</label>
            <input type="tel" id="ac_phone" name="applicant_phone" value="<?= $e((string) $cv['applicant_phone']) ?>" required placeholder="22345678" data-validate-type="phone">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ac_exp">Années d'expérience *</label>
            <input type="number" id="ac_exp" name="experience_years" value="<?= $e((string) $cv['experience_years']) ?>" required min="0" max="50" data-validate-range="0,50">
            <small class="field-error"></small>
        </div>
        <div class="form-group" style="grid-column: 1 / -1;">
            <label for="ac_mot">Motivation *</label>
            <textarea id="ac_mot" name="motivation" rows="2" required data-validate-minlen="15" data-validate-maxlen="3000"><?= $e((string) $cv['motivation']) ?></textarea>
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><?= $editCand === null ? 'Ajouter la candidature' : 'Enregistrer' ?></button>
            <?php if ($editCand !== null): ?><a href="index.php?action=admin_space&tab=clinics" class="btn btn-outline">Annuler</a><?php endif; ?>
        </div>
    </form>
</section>
