<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var ReviewModel|null $review */
/** @var AppointmentModel|null $appointment */
$review      = $review ?? null;
$appointment = $appointment ?? null;
$old         = $old ?? [];
$errors      = $errors ?? [];
$isEdit      = $review !== null;
?>

<div class="mb-16">
    <a href="index.php?action=user_space&tab=avis" class="btn btn-outline btn-sm">&larr; Retour à mon espace</a>
</div>

<div class="page-header">
    <div class="badge-row mb-16">
        <span class="badge badge-info"><i class="fa-solid fa-lock" aria-hidden="true"></i> Confidentiel · Usage interne CNOM</span>
        <span class="badge badge-warning">Conformité Décret 93-1155 (Pas de publication publique)</span>
    </div>
    <h1><?= $isEdit ? 'Modifier mon retour qualité confidentiel' : 'Retour Qualité Confidentiel (Post-Consultation — Usage interne CNOM)' ?></h1>
    <p>Conformément au Décret n° 93-1155 (CNOM), ce retour n'est jamais publié sous forme de note publique. Il évalue l'accueil, la ponctualité et l'organisation de manière strictement privée pour le praticien et l'administration qualité.</p>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<?php if ($isEdit): ?>
    <div class="card mb-24">
        <p class="muted">
            Médecin : <strong><?= $e($review->getDoctorName()) ?></strong> &bull;
            Rendez-vous du <strong><?= $e($review->getAppointmentDate()) ?></strong>
        </p>
    </div>
<?php elseif ($appointment !== null): ?>
    <div class="card mb-24">
        <p class="muted">
            Médecin : <strong><?= $e($appointment->getDoctorName()) ?></strong> &bull;
            Rendez-vous du <strong><?= $e($appointment->getAppointmentDate()) ?></strong> &bull;
            Motif : <?= $e($appointment->getVisitReason()) ?>
        </p>
    </div>
<?php endif; ?>

<section class="card">
    <form method="POST" action="index.php?action=review_save" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="review_id" value="<?= $review->getId() ?>">
        <?php else: ?>
            <input type="hidden" name="appointment_id" value="<?= (int) ($appointment->getId() ?? 0) ?>">
        <?php endif; ?>

        <?php
        // Priorité : valeur rejetée > valeur existante > défaut
        $oldRating  = (string) ($old['rating'] ?? ($isEdit ? $review->getRating() : '5'));
        $oldComment = (string) ($old['comment'] ?? ($isEdit ? $review->getComment() : ''));
        ?>

        <div class="form-group">
            <label for="rv_rating">Indicateur qualité interne (accueil, ponctualité, organisation) *</label>
            <select id="rv_rating" name="rating" required data-validate-range="1,5">
                <option value="5" <?= $oldRating === '5' ? 'selected' : '' ?>>5/5 — Excellent (accueil, ponctualité et organisation)</option>
                <option value="4" <?= $oldRating === '4' ? 'selected' : '' ?>>4/5 — Très satisfaisant</option>
                <option value="3" <?= $oldRating === '3' ? 'selected' : '' ?>>3/5 — Satisfaisant</option>
                <option value="2" <?= $oldRating === '2' ? 'selected' : '' ?>>2/5 — À améliorer</option>
                <option value="1" <?= $oldRating === '1' ? 'selected' : '' ?>>1/5 — Insatisfaisant</option>
            </select>
            <small class="field-error" aria-live="polite"><?= $e($errors['rating'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="rv_comment">Observations confidentielles (accueil, ponctualité, organisation) * <span class="muted">(10 à 1 000 caractères)</span></label>
            <textarea id="rv_comment" name="comment" rows="5" required
                      data-validate-minlen="10" data-validate-maxlen="1000"
                      placeholder="Partagez vos observations privées sur l'accueil, la ponctualité et l'organisation du cabinet..."><?= $e($oldComment) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e($errors['comment'] ?? '') ?></small>
        </div>

        <?php if (!empty($errors['global'] ?? '')): ?>
            <p class="field-error"><?= $e($errors['global']) ?></p>
        <?php endif; ?>

        <div class="action-row">
            <a href="index.php?action=user_space&tab=avis" class="btn btn-outline">Annuler</a>
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Enregistrer la modification' : 'Transmettre le retour qualité confidentiel' ?>
            </button>
        </div>
    </form>
</section>
