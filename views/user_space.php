<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $user */
/** @var AppointmentModel[] $appointments */
/** @var UserModel[] $favorites */
/** @var ReviewModel[] $myReviews */
/** @var AppointmentModel[] $reviewable */
/** @var QuestionModel[] $myQuestions */
$tab          = $tab ?? 'rdv';
$history      = $history ?? [];
$appointments = $appointments ?? [];
$favorites    = $favorites ?? [];
$myReviews    = $myReviews ?? [];
$reviewable   = $reviewable ?? [];
$myQuestions  = $myQuestions ?? [];

[$upcoming, $past] = FrontController::splitUpcomingAndPast($appointments);
$nextRdv = array_shift($upcoming); // Le plus proche est mis en avant, les autres vont dans la liste
$reviewableIds = array_map(static fn (AppointmentModel $rdv): int => $rdv->getId(), $reviewable);

$tabs = [
    'rdv'       => ['Mes rendez-vous', count($appointments)],
    'favoris'   => ['Mes médecins favoris', count($favorites)],
    'questions' => ['Mes questions médicales', count($myQuestions)],
    'avis'      => ['Mes avis vérifiés', count($myReviews)],
];
?>
<div class="page-header">
    <div>
        <h1>Mon espace santé</h1>
        <p>Bonjour <bdi><?= $e($user->getDisplayName()) ?></bdi>. Vos rendez-vous, médecins, questions et avis.</p>
    </div>
    <div class="action-row">
        <a href="index.php?action=medical_passport" class="btn btn-outline btn-sm"><i class="fa-solid fa-id-card" aria-hidden="true"></i> Passeport médical</a>
        <a href="index.php?action=profile" class="btn btn-outline btn-sm">Modifier mes coordonnées</a>
        <a href="index.php?action=directory" class="btn btn-primary btn-sm">Nouveau rendez-vous</a>
    </div>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- PROCHAIN RENDEZ-VOUS -->
<section class="next-rdv" aria-labelledby="next-rdv-title">
    <?php if ($nextRdv === null): ?>
        <div>
            <h2 id="next-rdv-title">Aucun rendez-vous à venir</h2>
            <p class="muted">Choisissez un médecin dans l'annuaire pour réserver un créneau.</p>
        </div>
    <?php else: ?>
        <?php
        [$statusLabel, $statusClass] = FrontController::APPOINTMENT_STATUSES[$nextRdv->getStatus()];
        $nextTime = strtotime($nextRdv->getAppointmentDate());
        ?>
        <div class="next-rdv-date" aria-hidden="true">
            <span><?= $e(FrontController::DAYS_FR[(int) date('N', $nextTime)]) ?></span>
            <strong><?= date('j', $nextTime) ?></strong>
            <span><?= $e(FrontController::MONTHS_FR[(int) date('n', $nextTime)]) ?></span>
        </div>
        <div class="next-rdv-body">
            <h2 id="next-rdv-title">Prochain rendez-vous</h2>
            <p class="next-rdv-when">
                <?= $e(ucfirst(FrontController::formatDateFr($nextRdv->getAppointmentDate()))) ?> à <span class="mono"><?= $e($nextRdv->getAppointmentTime()) ?></span>
                <span class="badge <?= $statusClass ?>"><?= $e($statusLabel) ?></span>
            </p>
            <p>
                <a href="index.php?action=doctor_profile&id=<?= $nextRdv->getDoctorId() ?>"><bdi><?= $e($nextRdv->getDoctorName()) ?></bdi></a>,
                <?= $e($nextRdv->getDoctorSpecialty()) ?><br>
                <span class="muted"><?= $e(FrontController::getVisitTypeLabel($nextRdv)) ?>. Motif : <?= $e($nextRdv->getVisitReason()) ?>. Réf. <span class="mono"><?= $nextRdv->getReference() ?></span></span>
            </p>
            <?php
            $rdv = $nextRdv;
            require __DIR__ . '/includes/appointment_actions.php';
            ?>
        </div>
    <?php endif; ?>
</section>

<!-- ONGLETS -->
<nav class="space-tabs" aria-label="Sections de mon espace">
    <?php foreach ($tabs as $key => [$label, $count]): ?>
        <a href="index.php?action=user_space&tab=<?= $key ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>>
            <?= $e($label) ?> <span class="mono"><?= $count ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'rdv'): ?>
    <section class="card mb-24">
        <h2>Autres rendez-vous à venir</h2>
        <?php if (empty($upcoming)): ?>
            <p class="muted">Aucun autre rendez-vous planifié.</p>
        <?php else: ?>
            <ul class="rdv-list">
                <?php foreach ($upcoming as $rdv): ?>
                    <?php [$statusLabel, $statusClass] = FrontController::APPOINTMENT_STATUSES[$rdv->getStatus()]; ?>
                    <li>
                        <div>
                            <strong><?= $e(ucfirst(FrontController::formatDateFr($rdv->getAppointmentDate()))) ?> à <span class="mono"><?= $e($rdv->getAppointmentTime()) ?></span></strong>
                            <span class="badge <?= $statusClass ?>"><?= $e($statusLabel) ?></span><br>
                            <bdi><?= $e($rdv->getDoctorName()) ?></bdi>, <?= $e($rdv->getDoctorSpecialty()) ?><br>
                            <small class="muted"><?= $e(FrontController::getVisitTypeLabel($rdv)) ?>. Motif : <?= $e($rdv->getVisitReason()) ?>. Réf. <?= $rdv->getReference() ?></small>
                        </div>
                        <?php require __DIR__ . '/includes/appointment_actions.php'; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="card mb-24">
        <h2>Historique des rendez-vous</h2>
        <?php if (empty($past)): ?>
            <p class="muted">Vos rendez-vous passés ou annulés apparaîtront ici.</p>
        <?php else: ?>
            <div tabindex="0" role="region" aria-label="Historique de mes rendez-vous" class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Médecin</th>
                            <th scope="col">Date et heure</th>
                            <th scope="col">Motif</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($past as $rdv): ?>
                            <?php [$statusLabel, $statusClass] = FrontController::APPOINTMENT_STATUSES[$rdv->getStatus()]; ?>
                            <tr>
                                <th scope="row">
                                    <bdi><?= $e($rdv->getDoctorName()) ?></bdi><br>
                                    <small class="muted"><?= $e($rdv->getDoctorSpecialty()) ?></small>
                                </th>
                                <td data-label="Date et heure"><?= $e(FrontController::formatDateFr($rdv->getAppointmentDate())) ?> à <?= $e($rdv->getAppointmentTime()) ?></td>
                                <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                                <td data-label="Statut"><span class="badge <?= $statusClass ?>"><?= $e($statusLabel) ?></span></td>
                                <td data-label="Actions">
                                    <div class="action-row">
                                        <?php if (in_array($rdv->getId(), $reviewableIds, true)): ?>
                                            <a href="index.php?action=review_form&appointment_id=<?= $rdv->getId() ?>" class="btn btn-accent btn-sm">Donner un avis</a>
                                        <?php endif; ?>
                                        <?php if ($rdv->getStatus() !== 'cancelled'): ?>
                                            <a href="index.php?action=appointment_ics&id=<?= $rdv->getId() ?>" class="btn btn-outline btn-sm" aria-label="Télécharger .ics, rendez-vous <?= $rdv->getReference() ?>">.ics</a>
                                        <?php endif; ?>
                                        <a href="index.php?action=doctor_profile&id=<?= $rdv->getDoctorId() ?>#reserver" class="btn btn-outline btn-sm">Reprendre RDV</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <?php
    $calendarAction = 'user_space';
    $calendarRole = 'patient';
    require __DIR__ . '/includes/calendar.php';
    ?>

    <section class="card mb-24">
        <h2>Historique d'activité</h2>
        <?php if (empty($history)): ?>
            <p class="muted">Aucune activité enregistrée pour le moment.</p>
        <?php else: ?>
            <ul class="history-list">
                <?php foreach ($history as $item): ?>
                    <li class="history-item">
                        <div class="section-title">
                            <span class="badge badge-info"><?= $e($item['action_type'] ?? '') ?></span>
                            <small class="muted"><?= $e($item['created_at'] ?? '') ?></small>
                        </div>
                        <div><?= $e($item['description'] ?? '') ?></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

<?php elseif ($tab === 'favoris'): ?>
    <section aria-label="Mes médecins favoris">
        <?php if (empty($favorites)): ?>
            <div class="card empty-state">
                <p>Vous n'avez pas encore de médecin favori.</p>
                <a href="index.php?action=directory" class="btn btn-primary btn-sm">Parcourir l'annuaire</a>
            </div>
        <?php else: ?>
            <div class="grid-2">
                <?php foreach ($favorites as $doc): ?>
                    <article class="card item-card">
                        <div class="badge-row">
                            <span class="badge badge-info"><?= $e($doc->getSpecialty() ?: 'Médecine Générale') ?></span>
                            <?php if ($doc->getRatingCount() > 0): ?>
                                <span class="rating">★ <?= number_format($doc->getRatingAverage(), 1, ',') ?> (<?= $doc->getRatingCount() ?>)</span>
                            <?php endif; ?>
                        </div>
                        <h3><a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>"><bdi><?= $e($doc->getDisplayName()) ?></bdi></a></h3>
                        <p class="muted"><?= $e($doc->getGovernorate()) ?></p>
                        <div class="action-row">
                            <a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>#reserver" class="btn btn-primary btn-sm">Prendre RDV</a>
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

<?php elseif ($tab === 'questions'): ?>
    <section class="card">
        <div class="section-title">
            <h2>Mes questions médicales</h2>
            <a href="index.php?action=question_form" class="btn btn-primary btn-sm">Poser une question</a>
        </div>
        <?php if (empty($myQuestions)): ?>
            <p class="muted">Vous n'avez posé aucune question. Un médecin répond aux questions publiées.</p>
        <?php else: ?>
            <ul class="rule-list">
                <?php foreach ($myQuestions as $question): ?>
                    <?php
                    $questionBadge = match ($question->getStatus()) {
                        'answered'  => 'badge-success',
                        'published' => 'badge-info',
                        'pending'   => 'badge-warning',
                        default     => '',
                    };
                    ?>
                    <li>
                        <a href="index.php?action=question_show&id=<?= $question->getId() ?>" class="rule-link">
                            <span>
                                <?= $e($question->getTitle()) ?><br>
                                <small class="muted"><?= $e($question->getSpecialty()) ?>, <?= $question->getAnswerCount() ?> réponse<?= $question->getAnswerCount() > 1 ? 's' : '' ?></small>
                            </span>
                            <span class="badge <?= $questionBadge ?>"><?= $e(QuestionController::STATUSES[$question->getStatus()] ?? $question->getStatus()) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><a href="index.php?action=questions&mine=1">Modifier ou supprimer mes questions</a></p>
        <?php endif; ?>
    </section>

<?php else: ?>
    <section class="card">
        <h2>Mes avis vérifiés</h2>
        <?php if (!empty($reviewable)): ?>
            <h3>Rendez-vous terminés en attente d'un avis</h3>
            <ul class="rdv-list mb-24">
                <?php foreach ($reviewable as $rdv): ?>
                    <li>
                        <span><bdi><?= $e($rdv->getDoctorName()) ?></bdi>, <?= $e(FrontController::formatDateFr($rdv->getAppointmentDate())) ?></span>
                        <a href="index.php?action=review_form&appointment_id=<?= $rdv->getId() ?>" class="btn btn-accent btn-sm">Donner un avis</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (empty($myReviews)): ?>
            <p class="muted">Vous n'avez encore donné aucun avis.</p>
        <?php else: ?>
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Liste de mes avis">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Médecin</th>
                            <th scope="col">Date du rendez-vous</th>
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
                                <th scope="row"><bdi><?= $e($rv->getDoctorName()) ?></bdi></th>
                                <td data-label="Date du rendez-vous"><?= $e(FrontController::formatDateFr($rv->getAppointmentDate())) ?></td>
                                <td data-label="Note" class="mono"><?= $rv->getRating() ?>/5</td>
                                <td data-label="Statut"><span class="badge <?= $badgeClass ?>"><?= $e(ReviewController::STATUSES[$rv->getStatus()] ?? $rv->getStatus()) ?></span></td>
                                <td data-label="Actions">
                                    <div class="action-row">
                                        <a href="index.php?action=review_form&id=<?= $rv->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
                                        <form method="POST" action="index.php?action=review_delete" class="inline-form"
                                              data-confirm="Supprimer cet avis définitivement ?">
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="review_id" value="<?= $rv->getId() ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<p class="muted privacy-note">
    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
    <strong>Confidentialité médicale :</strong> vos fiches médicales sont tenues par le cabinet de chaque médecin et sa secrétaire médicale.
</p>
