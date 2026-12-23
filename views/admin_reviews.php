<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var ReviewModel[] $reviews */
/** @var AppointmentModel[] $reviewable */
$reviews      = $reviews ?? [];
$reviewable   = $reviewable ?? [];
$filterStatus = $filterStatus ?? '';
$editId       = (int) ($editId ?? 0);
$old          = $old ?? [];
$errors       = $errors ?? [];

// Trouver l'avis en cours d'édition (si ?edit=ID passé par index.php)
$editReview = null;
foreach ($reviews as $rv) {
    if ($rv->getId() === $editId) {
        $editReview = $rv;
        break;
    }
}
// Si le filtre actif cache l'avis édité, on le cherche aussi dans la liste complète
// (index.php passe getAllReviews sans filtre quand edit est présent — on s'appuie sur ça)

// KPIs : comptage par statut
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
foreach ($reviews as $rv) {
    if (isset($counts[$rv->getStatus()])) {
        $counts[$rv->getStatus()]++;
    }
}
// Quand un filtre est actif les comptages ne reflètent que la liste reçue —
// on affiche "?" pour les autres statuts pour ne pas induire en erreur
if ($filterStatus !== '') {
    foreach ($counts as $k => $v) {
        if ($k !== $filterStatus) {
            $counts[$k] = '?';
        }
    }
}
?>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- KPIs -->
<section class="kpi-grid mb-20">
    <div class="kpi-card">
        <span class="kpi-label">En attente</span>
        <strong class="kpi-value"><?= $counts['pending'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Approuvés</span>
        <strong class="kpi-value"><?= $counts['approved'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Refusés</span>
        <strong class="kpi-value"><?= $counts['rejected'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Total affiché</span>
        <strong class="kpi-value"><?= count($reviews) ?></strong>
    </div>
</section>

<!-- Onglets de filtre -->
<div class="admin-tabs mb-20">
    <a href="index.php?action=admin_reviews" class="admin-tab <?= $filterStatus === '' ? 'active' : '' ?>">Tous</a>
    <a href="index.php?action=admin_reviews&status=pending"  class="admin-tab <?= $filterStatus === 'pending'  ? 'active' : '' ?>">En attente</a>
    <a href="index.php?action=admin_reviews&status=approved" class="admin-tab <?= $filterStatus === 'approved' ? 'active' : '' ?>">Approuvés</a>
    <a href="index.php?action=admin_reviews&status=rejected" class="admin-tab <?= $filterStatus === 'rejected' ? 'active' : '' ?>">Refusés</a>
</div>

<!-- Tableau des retours qualité confidentiels -->
<section class="admin-card mb-20">
    <div class="admin-card-header">
        <div>
            <h2>Retour Qualité Confidentiel (Post-Consultation — Usage interne CNOM)</h2>
            <p class="muted">Usage interne uniquement (Décret n° 93-1155) : aucune note ni commentaire n'est publié publiquement. Évaluation privée de l'accueil, la ponctualité et l'organisation.</p>
        </div>
    </div>
    <?php if (empty($reviews)): ?>
        <p class="muted" style="padding:1rem 0;">Aucun retour qualité trouvé pour ce filtre.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Patient</th>
                        <th scope="col">Médecin</th>
                        <th scope="col">Date rdv</th>
                        <th scope="col">Indice qualité</th>
                        <th scope="col">Observations</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $rv): ?>
                        <?php
                        $badgeClass = match ($rv->getStatus()) {
                            'approved' => 'badge-success',
                            'rejected' => 'badge-danger',
                            default    => 'badge-warning',
                        };
                        ?>
                        <tr>
                            <th scope="row" data-label="Patient"><?= $e($rv->getPatientName()) ?></th>
                            <td data-label="Médecin"><?= $e($rv->getDoctorName()) ?></td>
                            <td data-label="Date rdv" class="mono"><?= $e($rv->getAppointmentDate()) ?></td>
                            <td data-label="Indice qualité" class="mono"><?= $rv->getRating() ?>/5</td>
                            <td data-label="Observations">
                                <span title="<?= $e($rv->getComment()) ?>">
                                    <?= $e(mb_substr($rv->getComment(), 0, 60)) ?><?= mb_strlen($rv->getComment()) > 60 ? '…' : '' ?>
                                </span>
                            </td>
                            <td data-label="Statut">
                                <span class="badge <?= $badgeClass ?>">
                                    <?= $e(ReviewController::STATUSES[$rv->getStatus()] ?? $rv->getStatus()) ?>
                                </span>
                            </td>
                            <td data-label="Actions" class="table-actions">
                                <?php if ($rv->getStatus() !== 'approved'): ?>
                                    <form method="POST" action="index.php?action=admin_review_status" class="inline-form" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="review_id" value="<?= $rv->getId() ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn btn-sm btn-outline">Approuver</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($rv->getStatus() !== 'rejected'): ?>
                                    <form method="POST" action="index.php?action=admin_review_status" class="inline-form" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="review_id" value="<?= $rv->getId() ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Refuser</button>
                                    </form>
                                <?php endif; ?>
                                <a href="index.php?action=admin_reviews&edit=<?= $rv->getId() ?><?= $filterStatus !== '' ? '&status=' . $e($filterStatus) : '' ?>#admin-review-form"
                                   class="btn btn-sm btn-outline">Modifier</a>
                                <form method="POST" action="index.php?action=admin_review_delete" class="inline-form"
                                      data-confirm="Supprimer définitivement ce retour qualité confidentiel ?" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="review_id" value="<?= $rv->getId() ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- Formulaire création / modification -->
<section class="admin-card" id="admin-review-form">
    <div class="admin-card-header">
        <h2><?= $editReview !== null ? 'Modifier le retour qualité #' . $editReview->getId() : 'Enregistrer un retour qualité confidentiel (collecté au cabinet)' ?></h2>
        <?php if ($editReview !== null): ?>
            <a href="index.php?action=admin_reviews" class="btn btn-sm btn-outline">Annuler</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="index.php?action=admin_review_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <?php if ($editReview !== null): ?>
            <input type="hidden" name="review_id" value="<?= $editReview->getId() ?>">
        <?php endif; ?>

        <?php
        // Priorité : valeur rejetée > avis édité > défaut
        $fRating  = (string) ($old['rating']  ?? ($editReview ? $editReview->getRating() : '5'));
        $fComment = (string) ($old['comment'] ?? ($editReview ? $editReview->getComment() : ''));
        ?>

        <?php if ($editReview === null): ?>
            <!-- Sélection du rendez-vous uniquement à la création -->
            <div class="form-group span-all">
                <label for="ar_appt">Rendez-vous terminé (sans retour qualité) *</label>
                <select id="ar_appt" name="appointment_id" required>
                    <option value="">— Sélectionner un rendez-vous —</option>
                    <?php foreach ($reviewable as $rdv): ?>
                        <option value="<?= $rdv->getId() ?>"
                            <?= (string) ($old['appointment_id'] ?? '') === (string) $rdv->getId() ? 'selected' : '' ?>>
                            <?= $e($rdv->getPatientName() . ' → ' . $rdv->getDoctorName() . ' (' . $rdv->getAppointmentDate() . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"><?= $e($errors['global'] ?? '') ?></small>
            </div>
        <?php else: ?>
            <p class="span-all muted">
                Patient : <strong><?= $e($editReview->getPatientName()) ?></strong> &bull;
                Médecin : <strong><?= $e($editReview->getDoctorName()) ?></strong> &bull;
                Rdv du <strong><?= $e($editReview->getAppointmentDate()) ?></strong>
            </p>
        <?php endif; ?>

        <div class="form-group">
            <label for="ar_rating">Indice qualité interne (accueil, ponctualité, organisation) *</label>
            <select id="ar_rating" name="rating" required data-validate-range="1,5">
                <option value="5" <?= $fRating === '5' ? 'selected' : '' ?>>5/5 — Excellent</option>
                <option value="4" <?= $fRating === '4' ? 'selected' : '' ?>>4/5 — Très satisfaisant</option>
                <option value="3" <?= $fRating === '3' ? 'selected' : '' ?>>3/5 — Satisfaisant</option>
                <option value="2" <?= $fRating === '2' ? 'selected' : '' ?>>2/5 — À améliorer</option>
                <option value="1" <?= $fRating === '1' ? 'selected' : '' ?>>1/5 — Insatisfaisant</option>
            </select>
            <small class="field-error" aria-live="polite"><?= $e($errors['rating'] ?? '') ?></small>
        </div>

        <div class="form-group span-all">
            <label for="ar_comment">Observations confidentielles * <span class="muted">(10 à 1 000 caractères)</span></label>
            <textarea id="ar_comment" name="comment" rows="4" required
                      data-validate-minlen="10" data-validate-maxlen="1000"><?= $e($fComment) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e($errors['comment'] ?? '') ?></small>
        </div>

        <div class="form-group span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editReview !== null ? 'Enregistrer la modification' : 'Enregistrer le retour qualité' ?>
            </button>
        </div>
    </form>
</section>
