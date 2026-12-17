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
    <h1><?= $isEdit ? 'Modifier mon avis' : 'Donner mon avis' ?></h1>
    <p>Votre avis sera visible après validation par notre équipe.</p>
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
            <label for="rv_rating">Note *</label>
            <select id="rv_rating" name="rating" required data-validate-range="1,5">
                <option value="5" <?= $oldRating === '5' ? 'selected' : '' ?>>★★★★★ — Excellent</option>
                <option value="4" <?= $oldRating === '4' ? 'selected' : '' ?>>★★★★☆ — Très bien</option>
                <option value="3" <?= $oldRating === '3' ? 'selected' : '' ?>>★★★☆☆ — Bien</option>
                <option value="2" <?= $oldRating === '2' ? 'selected' : '' ?>>★★☆☆☆ — Passable</option>
                <option value="1" <?= $oldRating === '1' ? 'selected' : '' ?>>★☆☆☆☆ — Décevant</option>
            </select>
            <small class="field-error" aria-live="polite"><?= $e($errors['rating'] ?? '') ?></small>
        </div>

        <div class="form-group">
            <label for="rv_comment">Commentaire * <span class="muted">(10 à 1 000 caractères)</span></label>
            <textarea id="rv_comment" name="comment" rows="5" required
                      data-validate-minlen="10" data-validate-maxlen="1000"
                      placeholder="Décrivez votre expérience avec ce médecin..."><?= $e($oldComment) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e($errors['comment'] ?? '') ?></small>
        </div>

        <?php if (!empty($errors['global'] ?? '')): ?>
            <p class="field-error"><?= $e($errors['global']) ?></p>
        <?php endif; ?>

        <div class="action-row">
            <a href="index.php?action=user_space&tab=avis" class="btn btn-outline">Annuler</a>
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Enregistrer la modification' : 'Envoyer mon avis' ?>
            </button>
        </div>
    </form>
</section>
