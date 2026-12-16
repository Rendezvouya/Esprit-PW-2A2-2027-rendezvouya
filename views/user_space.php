<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $user */
/** @var AppointmentModel[] $appointments */
/** @var UserModel[] $favorites */
/** @var ReviewModel[] $myReviews */
/** @var AppointmentModel[] $reviewable */
$history    = $history    ?? [];
$appointments = $appointments ?? [];
$favorites  = $favorites  ?? [];
$myReviews  = $myReviews  ?? [];
$reviewable = $reviewable ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
?>
<div class="page-header">
    <div>
        <h1>Mon Calendrier &amp; Historique</h1>
        <p>Consultez vos rendez-vous médicaux planifiés et votre historique d'activité.</p>
    </div>
    <a href="index.php?action=profile" class="btn btn-outline btn-sm">
        <i class="fa-solid fa-user-pen" aria-hidden="true"></i> Modifier mes coordonnées
    </a>
</div>

<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success"><?= $e($flashSuccess) ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $err): ?>
            <div><?= $e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="alert alert-info">
    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
    <strong>Confidentialité médicale :</strong> Vos fiches médicales sont tenues directement et de façon confidentielle au sein du cabinet de chaque médecin (et de sa secrétaire médicale).
</div>

<?php
$calendarAction = 'user_space';
$calendarRole = 'patient';
require __DIR__ . '/includes/calendar.php';
?>

<section class="card mb-24">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;flex-wrap:wrap;gap:0.5rem;">
        <h2 style="margin:0;">Mes Rendez-vous Médicaux</h2>
        <a href="index.php?action=directory" class="btn btn-outline btn-sm">Nouveau rendez-vous</a>
    </div>

    <?php if (empty($appointments)): ?>
        <p class="muted">Vous n'avez aucun rendez-vous enregistré.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Liste de mes rendez-vous" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Médecin</th>
                        <th scope="col">Date &amp; Heure</th>
                        <th scope="col">Motif</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $rdv): ?>
                        <tr>
                            <th scope="row">
                                <?= $e($rdv->getDoctorName()) ?><br>
                                <small class="muted"><?= $e($rdv->getDoctorSpecialty()) ?></small>
                            </th>
                            <td data-label="Date & Heure"><?= $e($rdv->getAppointmentDate()) ?> à <?= $e($rdv->getAppointmentTime()) ?></td>
                            <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                            <td data-label="Statut"><span class="badge"><?= $e($rdv->getStatus()) ?></span></td>
                            <td data-label="Actions">
                                <?php if ($rdv->getStatus() !== 'cancelled' && $rdv->getStatus() !== 'completed'): ?>
                                    <form method="POST" action="index.php?action=cancel_rdv" class="inline-form" data-confirm="Annuler ce rendez-vous ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- SECTION FAVORIS -->
<section class="card mb-24" id="favoris">
    <h2>Mes médecins favoris</h2>
    <?php if (empty($favorites)): ?>
        <div class="empty-state">
            <p>Vous n'avez pas encore de médecin favori.</p>
            <a href="index.php?action=directory" class="btn btn-primary btn-sm">Parcourir l'annuaire</a>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($favorites as $doc): ?>
                <article class="item-card">
                    <div class="badge-row">
                        <span class="badge badge-info"><?= $e($doc->getSpecialty() ?: 'Médecine Générale') ?></span>
                        <?php if ($doc->getRatingCount() > 0): ?>
                            <span class="badge">★ <?= number_format($doc->getRatingAverage(), 1) ?> (<?= $doc->getRatingCount() ?>)</span>
                        <?php endif; ?>
                    </div>
                    <strong><?= $e($doc->getDisplayName()) ?></strong>
                    <small class="muted"><?= $e($doc->getGovernorate()) ?></small>
                    <div class="action-row">
                        <a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>" class="btn btn-outline btn-sm">Voir le profil</a>
                        <?php
                        $favoriteDoctorId = $doc->getId();
                        $isFavorite       = true;
                        $favoriteBack     = 'user_space';
                        require __DIR__ . '/includes/favorite_button.php';
                        ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- SECTION AVIS -->
<section class="card mb-24" id="avis">
    <h2>Mes avis</h2>

    <?php if (!empty($reviewable)): ?>
        <div class="mb-16">
            <h3 class="muted" style="font-size:0.95rem;margin-bottom:0.5rem;">Rendez-vous terminés en attente d'un avis</h3>
            <ul class="rule-list">
                <?php foreach ($reviewable as $rdv): ?>
                    <li>
                        <span><?= $e($rdv->getDoctorName()) ?> — <?= $e($rdv->getAppointmentDate()) ?></span>
                        <a href="index.php?action=review_form&appointment_id=<?= $rdv->getId() ?>" class="btn btn-sm btn-accent">Donner mon avis</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (empty($myReviews)): ?>
        <p class="muted">Vous n'avez encore donné aucun avis.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Médecin</th>
                        <th scope="col">Date rdv</th>
                        <th scope="col">Note</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myReviews as $rv): ?>
                        <?php
                        $badgeClass = match ($rv->getStatus()) {
                            'approved' => 'badge-success',
                            'rejected' => 'badge-danger',
                            default    => 'badge-warning',
                        };
                        ?>
                        <tr>
                            <th scope="row" data-label="Médecin"><?= $e($rv->getDoctorName()) ?></th>
                            <td data-label="Date rdv" class="mono"><?= $e($rv->getAppointmentDate()) ?></td>
                            <td data-label="Note" class="mono"><?= $rv->getRating() ?>/5</td>
                            <td data-label="Statut">
                                <span class="badge <?= $badgeClass ?>">
                                    <?= $e(ReviewController::STATUSES[$rv->getStatus()] ?? $rv->getStatus()) ?>
                                </span>
                            </td>
                            <td data-label="Actions" class="table-actions">
                                <a href="index.php?action=review_form&id=<?= $rv->getId() ?>" class="btn btn-sm btn-accent">Modifier</a>
                                <form method="POST" action="index.php?action=review_delete" class="inline-form"
                                      data-confirm="Supprimer cet avis définitivement ?">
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

<section class="card">
    <h2>Historique d'activité</h2>
    <?php if (empty($history)): ?>
        <p class="muted">Aucune activité enregistrée pour le moment.</p>
    <?php else: ?>
        <ul class="history-list">
            <?php foreach ($history as $item): ?>
                <li class="history-item">
                    <div style="display:flex;justify-content:space-between;gap:0.5rem;margin-bottom:0.25rem;">
                        <span class="badge badge-info"><?= $e($item['action_type'] ?? '') ?></span>
                        <small class="muted"><?= $e($item['created_at'] ?? '') ?></small>
                    </div>
                    <div><?= $e($item['description'] ?? '') ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
