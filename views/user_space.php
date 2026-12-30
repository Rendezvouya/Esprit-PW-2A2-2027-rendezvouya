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
$orderPager   = $orderPager ?? ['orders' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
$ordersUrl    = 'index.php?action=user_space&tab=commandes';
$appointments = $appointments ?? [];
$favorites    = $favorites ?? [];
$myReviews    = $myReviews ?? [];
$reviewable   = $reviewable ?? [];
$myQuestions  = $myQuestions ?? [];

[$upcoming, $past] = FrontController::splitUpcomingAndPast($appointments);
$upcomingTotal = count($upcoming);
$nextRdv = array_shift($upcoming); // Le plus proche est mis en avant, les autres vont dans la liste
$reviewableIds = array_map(static fn (AppointmentModel $rdv): int => $rdv->getId(), $reviewable);

$tabs = [
    'rdv'       => ['Mes rendez-vous', count($appointments), 'fa-calendar-check'],
    'fiche'     => ['Ma fiche médicale', null, 'fa-notes-medical'],
    'commandes' => ['Mes commandes', $orderPager['total'], 'fa-basket-shopping'],
    'favoris'   => ['Mes favoris', count($favorites), 'fa-heart'],
    'questions' => ['Mes questions', count($myQuestions), 'fa-circle-question'],
    'avis'      => ['Mes retours qualité confidentiels', count($myReviews), 'fa-shield-heart'],
];
?>
<style>
.hub-banner {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 60%, #fef2f2 100%);
    border: 1px solid var(--border);
    border-top: 4px solid #b91c1c;
    border-radius: var(--radius);
    padding: 1.5rem 1.75rem;
    box-shadow: var(--shadow-card);
    margin-bottom: 1.5rem;
}
.hub-banner-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.25rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.hub-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.74rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #b91c1c;
    background: #fef2f2;
    border: 1px solid #fecaca;
    padding: 0.22rem 0.65rem;
    border-radius: 999px;
    margin-bottom: 0.5rem;
}
.hub-banner h1 {
    margin: 0 0 0.25rem;
    font-size: clamp(1.45rem, 2.6vw, 1.9rem);
}
.hub-banner p {
    margin: 0;
    color: var(--text-muted);
    font-size: 0.93rem;
}
.hub-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    align-items: center;
}
.hub-kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.9rem;
    padding-top: 1.15rem;
    border-top: 1px solid var(--border);
}
.hub-kpi {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 0.9rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.85rem;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.hub-kpi:hover {
    border-color: #fecaca;
    box-shadow: 0 4px 12px rgba(185, 28, 28, 0.06);
}
.hub-kpi-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: #fef2f2;
    color: #b91c1c;
    display: grid;
    place-items: center;
    font-size: 1.05rem;
    flex-shrink: 0;
}
.hub-kpi-icon--slate { background: #f1f5f9; color: #334155; }
.hub-kpi-icon--green { background: #f0fdf4; color: #15803d; }
.hub-kpi-icon--blue  { background: #f0f9ff; color: #0369a1; }
.hub-kpi-val {
    font-size: 1.45rem;
    font-weight: 800;
    line-height: 1.1;
    color: var(--text);
}
.hub-kpi-label {
    font-size: 0.78rem;
    color: var(--text-muted);
    font-weight: 600;
    margin-top: 0.15rem;
}
.hub-spotlight-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(270px, 1fr);
    gap: 1.25rem;
    margin-bottom: 1.75rem;
    align-items: stretch;
}
.hub-spotlight-grid .next-rdv {
    margin-bottom: 0;
    border: 1px solid var(--border);
    box-shadow: var(--shadow-card);
    height: 100%;
}
.ice-card {
    background: #ffffff;
    border: 1px solid #fecaca;
    border-radius: var(--radius);
    box-shadow: var(--shadow-card);
    padding: 1.35rem 1.4rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 1rem;
    position: relative;
    overflow: hidden;
}
.ice-card::before {
    content: "";
    position: absolute;
    inset: 0 0 auto 0;
    height: 4px;
    background: linear-gradient(90deg, #b91c1c, #dc2626);
}
.ice-card-head {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.ice-card-badge {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #b91c1c, #dc2626);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 1.2rem;
    flex-shrink: 0;
}
.ice-card h2 {
    margin: 0;
    font-size: 1.08rem;
}
.ice-card p {
    margin: 0.35rem 0 0;
    font-size: 0.86rem;
    color: var(--text-muted);
}
.ice-meta-list {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    margin: 0.25rem 0 0;
    padding: 0;
    list-style: none;
}
.ice-meta-list li {
    font-size: 0.75rem;
    font-weight: 600;
    color: #991b1b;
    background: #fef2f2;
    border: 1px solid #fecaca;
    border-radius: 999px;
    padding: 0.2rem 0.6rem;
}
.cnom-notice {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-left: 4px solid #b91c1c;
    border-radius: var(--radius-sm);
    padding: 0.85rem 1rem;
    font-size: 0.86rem;
    color: var(--text-muted);
    margin-bottom: 1.25rem;
}
.cnom-notice i {
    color: #b91c1c;
    margin-top: 0.15rem;
    flex-shrink: 0;
}
@media (max-width: 960px) {
    .hub-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .hub-spotlight-grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    .hub-kpi-grid { grid-template-columns: 1fr; }
    .hub-banner { padding: 1.2rem; }
}
</style>

<!-- BANNIERE DE COMMANDE PATIENT -->
<section class="hub-banner" aria-labelledby="patient-hub-title">
    <div class="hub-banner-top">
        <div>
            <span class="hub-eyebrow"><i class="fa-solid fa-heart-pulse" aria-hidden="true"></i> Espace Santé Personnel</span>
            <h1 id="patient-hub-title">Bonjour, <bdi><?= $e($user->getDisplayName()) ?></bdi></h1>
            <p>Pilotez vos rendez-vous, vos praticiens favoris, votre carte d'urgence ICE et vos retours qualité confidentiels.</p>
        </div>
        <div class="hub-pills">
            <a href="index.php?action=directory" class="btn btn-primary btn-sm btn-pill">
                <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i> Prendre RDV
            </a>
            <a href="index.php?action=body_map" class="btn btn-outline btn-sm btn-pill">
                <i class="fa-solid fa-person-dots-from-line" aria-hidden="true"></i> Studio Corps 3D
            </a>
            <a href="index.php?action=medical_passport" class="btn btn-outline btn-sm btn-pill">
                <i class="fa-solid fa-id-card-clip" aria-hidden="true"></i> Ma Carte Santé ICE
            </a>
            <a href="index.php?action=question_form" class="btn btn-outline btn-sm btn-pill">
                <i class="fa-solid fa-stethoscope" aria-hidden="true"></i> Poser une question
            </a>
            <a href="index.php?action=profile" class="btn btn-outline btn-sm btn-pill" title="Modifier mes coordonnées">
                <i class="fa-solid fa-user-gear" aria-hidden="true"></i> Mon profil
            </a>
        </div>
    </div>

    <div class="hub-kpi-grid">
        <div class="hub-kpi">
            <div class="hub-kpi-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></div>
            <div>
                <div class="hub-kpi-val mono"><?= $upcomingTotal ?></div>
                <div class="hub-kpi-label">RDV à venir</div>
            </div>
        </div>
        <div class="hub-kpi">
            <div class="hub-kpi-icon hub-kpi-icon--green"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i></div>
            <div>
                <div class="hub-kpi-val mono"><?= count($favorites) ?></div>
                <div class="hub-kpi-label">Médecins favoris</div>
            </div>
        </div>
        <div class="hub-kpi">
            <div class="hub-kpi-icon hub-kpi-icon--blue"><i class="fa-solid fa-comments" aria-hidden="true"></i></div>
            <div>
                <div class="hub-kpi-val mono"><?= count($myQuestions) ?></div>
                <div class="hub-kpi-label">Questions posées</div>
            </div>
        </div>
        <div class="hub-kpi">
            <div class="hub-kpi-icon hub-kpi-icon--slate"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></div>
            <div>
                <div class="hub-kpi-val mono"><?= count($myReviews) ?></div>
                <div class="hub-kpi-label">Retours qualité privés</div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- SPOTLIGHT PROCHAIN RDV + CARTE SANTE D'URGENCE (ICE) -->
<div class="hub-spotlight-grid">
    <section class="next-rdv" aria-labelledby="next-rdv-title">
        <?php if ($nextRdv === null): ?>
            <div style="display:flex;flex-direction:column;justify-content:center;gap:0.5rem;">
                <span class="badge badge-info" style="align-self:flex-start;">Agenda libre</span>
                <h2 id="next-rdv-title">Aucun rendez-vous à venir</h2>
                <p class="muted">Choisissez un médecin dans l'annuaire ou utilisez le Studio Corps 3D pour réserver un créneau.</p>
                <div class="action-row" style="margin-top:0.25rem;">
                    <a href="index.php?action=directory" class="btn btn-primary btn-sm">Parcourir l'annuaire</a>
                    <a href="index.php?action=body_map" class="btn btn-outline btn-sm">Triage 3D</a>
                </div>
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
                <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.25rem;">
                    <h2 id="next-rdv-title" style="margin:0;">Prochain rendez-vous</h2>
                    <span class="badge <?= $statusClass ?>"><?= $e($statusLabel) ?></span>
                </div>
                <p class="next-rdv-when">
                    <?= $e(ucfirst(FrontController::formatDateFr($nextRdv->getAppointmentDate()))) ?> à <span class="mono"><?= $e($nextRdv->getAppointmentTime()) ?></span>
                </p>
                <p>
                    <a href="index.php?action=doctor_profile&id=<?= $nextRdv->getDoctorId() ?>"><strong><bdi><?= $e($nextRdv->getDoctorName()) ?></bdi></strong></a>
                    &bull; <?= $e($nextRdv->getDoctorSpecialty()) ?><br>
                    <span class="muted"><?= $e(FrontController::getVisitTypeLabel($nextRdv)) ?> &bull; Motif : <?= $e($nextRdv->getVisitReason()) ?> &bull; Réf. <span class="mono"><?= $nextRdv->getReference() ?></span></span>
                </p>
                <?php
                $rdv = $nextRdv;
                require __DIR__ . '/includes/appointment_actions.php';
                ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="ice-card" aria-labelledby="ice-shortcut-title">
        <div>
            <div class="ice-card-head">
                <div class="ice-card-badge" aria-hidden="true">
                    <i class="fa-solid fa-kit-medical"></i>
                </div>
                <div>
                    <h2 id="ice-shortcut-title">Carte Santé d'Urgence (ICE)</h2>
                    <small class="muted">Passeport médical sécurisé</small>
                </div>
            </div>
            <p>
                Centralisez votre groupe sanguin, allergies, traitements vitaux et contact d'urgence (In Case of Emergency) dans un passeport imprimable et accessible rapidement.
            </p>
            <ul class="ice-meta-list" aria-label="Éléments inclus">
                <li>Groupe sanguin</li>
                <li>Allergies</li>
                <li>Contact ICE</li>
                <li>INPDP</li>
            </ul>
        </div>
        <div>
            <a href="index.php?action=medical_passport" class="btn btn-primary btn-block">
                <i class="fa-solid fa-id-card" aria-hidden="true"></i> Ouvrir ma Carte Santé ICE
            </a>
        </div>
    </aside>
</div>

<!-- ONGLETS DE NAVIGATION -->
<nav class="space-tabs" aria-label="Sections de mon espace">
    <?php foreach ($tabs as $key => [$label, $count, $icon]): ?>
        <a href="index.php?action=user_space&tab=<?= $key ?>" <?= $key === $tab ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid <?= $icon ?>" aria-hidden="true" style="margin-right:0.35rem;"></i>
            <?= $e($label) ?><?php if ($count !== null): ?> <span class="mono">(<?= $count ?>)</span><?php endif; ?>

        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'rdv'): ?>
    <section class="card mb-24">
        <div class="section-title">
            <h2>Autres rendez-vous à venir</h2>
            <a href="index.php?action=directory" class="btn btn-outline btn-sm">+ Nouveau rendez-vous</a>
        </div>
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
                            <small class="muted"><?= $e(FrontController::getVisitTypeLabel($rdv)) ?>. Motif : <?= $e($rdv->getVisitReason()) ?>. Réf. <span class="mono"><?= $rdv->getReference() ?></span></small>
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
                                <td data-label="Date et heure"><?= $e(FrontController::formatDateFr($rdv->getAppointmentDate())) ?> à <span class="mono"><?= $e($rdv->getAppointmentTime()) ?></span></td>
                                <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                                <td data-label="Statut"><span class="badge <?= $statusClass ?>"><?= $e($statusLabel) ?></span></td>
                                <td data-label="Actions">
                                    <div class="action-row">
                                        <?php if (in_array($rdv->getId(), $reviewableIds, true)): ?>
                                            <a href="index.php?action=review_form&appointment_id=<?= $rdv->getId() ?>" class="btn btn-primary btn-sm">Retour qualité</a>
                                        <?php endif; ?>
                                        <?php if ($rdv->getStatus() !== 'cancelled'): ?>
                                            <a href="index.php?action=consultation_summary&id=<?= $rdv->getId() ?>" class="btn btn-outline btn-sm" aria-label="Récapitulatif imprimable, rendez-vous <?= $rdv->getReference() ?>">Récapitulatif</a>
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

<?php elseif ($tab === 'fiche'): ?>
    <?php
    // Après une erreur, on garde la saisie ; sinon les valeurs enregistrées
    $ficheOld = ($old['form'] ?? '') === 'fiche' ? $old : [];
    $fiche = [
        'full_name'          => $ficheOld['full_name'] ?? $user->getFullName(),
        'phone'              => $ficheOld['phone'] ?? $user->getPhone(),
        'governorate'        => $ficheOld['governorate'] ?? $user->getGovernorate(),
        'blood_group'        => $ficheOld['blood_group'] ?? $user->getBloodGroup(),
        'allergies'          => $ficheOld['allergies'] ?? $user->getAllergies(),
        'chronic_conditions' => $ficheOld['chronic_conditions'] ?? $user->getChronicConditions(),
    ];
    ?>
    <section class="card mb-24">
        <h2>Ma fiche médicale</h2>
        <p class="muted">Vos coordonnées et vos informations de santé, enregistrées dans votre compte. Votre <a href="index.php?action=medical_passport">carte santé d'urgence (ICE)</a> se remplit séparément.</p>
        <form method="POST" action="index.php?action=update_fiche" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="form" value="fiche">
            <div class="form-row-2">
                <div class="form-group">
                    <label for="fi_name">Nom complet *</label>
                    <input type="text" id="fi_name" name="full_name" value="<?= $e($fiche['full_name']) ?>" required data-validate-minlen="3" data-validate-maxlen="120">
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <div class="form-group">
                    <label for="fi_phone">Téléphone</label>
                    <input type="tel" id="fi_phone" name="phone" value="<?= $e($fiche['phone']) ?>" placeholder="22345678" data-validate-type="phone_optional">
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label for="fi_gov">Gouvernorat</label>
                    <select id="fi_gov" name="governorate">
                        <?php foreach ($governorates ?? [] as $gov): ?>
                            <option value="<?= $e($gov) ?>" <?= $fiche['governorate'] === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="fi_blood">Groupe sanguin</label>
                    <select id="fi_blood" name="blood_group">
                        <?php foreach ($bloodGroups ?? [''] as $group): ?>
                            <option value="<?= $e($group) ?>" <?= $fiche['blood_group'] === $group ? 'selected' : '' ?>><?= $group === '' ? 'Non renseigné' : $e($group) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="fi_allergies">Allergies</label>
                <textarea id="fi_allergies" name="allergies" rows="2" placeholder="Ex : Pénicilline, arachide" data-validate-maxlen="1000"><?= $e($fiche['allergies']) ?></textarea>
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label for="fi_chronic">Maladies chroniques</label>
                <textarea id="fi_chronic" name="chronic_conditions" rows="2" placeholder="Ex : Diabète, asthme" data-validate-maxlen="1000"><?= $e($fiche['chronic_conditions']) ?></textarea>
                <small class="field-error" aria-live="polite"></small>
            </div>
            <button type="submit" class="btn btn-primary" style="align-self:flex-start;">Enregistrer ma fiche</button>
        </form>
    </section>

<?php elseif ($tab === 'commandes'): ?>
    <section class="card" id="mes-commandes">
        <div class="section-title">
            <h2>Mes commandes</h2>
            <a href="index.php?action=store" class="btn btn-outline btn-sm">Ouvrir la parapharmacie</a>
        </div>
        <?php require __DIR__ . '/includes/orders_table.php'; ?>
    </section>

<?php elseif ($tab === 'favoris'): ?>
    <section aria-label="Mes médecins favoris">
        <?php if (empty($favorites)): ?>
            <div class="card empty-state">
                <i class="fa-regular fa-heart" aria-hidden="true"></i>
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
                                <span class="badge badge-success"><i class="fa-solid fa-check-double" aria-hidden="true"></i> <?= $doc->getRatingCount() ?> retour<?= $doc->getRatingCount() > 1 ? 's' : '' ?> qualité</span>
                            <?php endif; ?>
                        </div>
                        <h3><a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>"><bdi><?= $e($doc->getDisplayName()) ?></bdi></a></h3>
                        <p class="muted"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($doc->getGovernorate()) ?></p>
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
        <div class="section-title">
            <h2>Mes retours qualité confidentiels (CNOM)</h2>
            <span class="badge badge-danger"><i class="fa-solid fa-lock" aria-hidden="true"></i> Confidentiel</span>
        </div>

        <div class="cnom-notice">
            <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
            <div>
                <strong>Conformité déontologique (CNOM Tunisie) :</strong> vos retours qualité après consultation sont strictement confidentiels et destinés à l'amélioration de la prise en charge au sein du cabinet. Ils ne constituent pas un classement public de praticiens.
            </div>
        </div>

        <?php if (!empty($reviewable)): ?>
            <h3>Consultations terminées en attente d'un retour qualité</h3>
            <ul class="rdv-list mb-24">
                <?php foreach ($reviewable as $rdv): ?>
                    <li>
                        <span><strong><bdi><?= $e($rdv->getDoctorName()) ?></bdi></strong> &bull; <?= $e(FrontController::formatDateFr($rdv->getAppointmentDate())) ?></span>
                        <a href="index.php?action=review_form&appointment_id=<?= $rdv->getId() ?>" class="btn btn-primary btn-sm">Transmettre un retour qualité</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (empty($myReviews)): ?>
            <p class="muted">Vous n'avez encore transmis aucun retour qualité confidentiel.</p>
        <?php else: ?>
            <div class="table-wrapper" tabindex="0" role="region" aria-label="Liste de mes retours qualité confidentiels">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Médecin</th>
                            <th scope="col">Date du rendez-vous</th>
                            <th scope="col">Évaluation qualité</th>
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
                                <td data-label="Évaluation qualité" class="mono"><?= $rv->getRating() ?>/5</td>
                                <td data-label="Statut"><span class="badge <?= $badgeClass ?>"><?= $e(ReviewController::STATUSES[$rv->getStatus()] ?? $rv->getStatus()) ?></span></td>
                                <td data-label="Actions">
                                    <div class="action-row">
                                        <a href="index.php?action=review_form&id=<?= $rv->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
                                        <form method="POST" action="index.php?action=review_delete" class="inline-form"
                                              data-confirm="Supprimer ce retour qualité définitivement ?" data-validate="true" novalidate>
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
    <strong>Confidentialité médicale (Loi INPDP 2004-63) :</strong> vos fiches médicales sont tenues par le cabinet de chaque médecin et sa secrétaire médicale.
</p>
