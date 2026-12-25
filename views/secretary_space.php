<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $secretary */
/** @var UserModel|null $employerDoctor */
/** @var AppointmentModel[] $appointments */
$appointments = $appointments ?? [];
$cabinetFiches = $cabinetFiches ?? [];
$patientsList = $patientsList ?? [];
$bloodGroups = $bloodGroups ?? [''];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$old = $old ?? [];

$todayStr = date('Y-m-d');
$countTotal = count($appointments);
$countPending = 0;
$countConfirmed = 0;
$countToday = 0;
foreach ($appointments as $a) {
    $st = $a->getStatus();
    if ($st === 'pending') $countPending++;
    if ($st === 'confirmed') $countConfirmed++;
    if ($a->getAppointmentDate() === $todayStr && $st !== 'cancelled') $countToday++;
}

$statusMap = [
    'confirmed' => ['Confirmé', 'badge-success'],
    'pending'   => ['En attente', 'badge-warning'],
    'completed' => ['Terminé', 'badge-info'],
    'cancelled' => ['Annulé', 'badge-danger'],
];

// Les messages sont calculés par le serveur ; secretary-ai.js les affiche dans la fenêtre « Rappel IA »
$reminderButton = static fn (AppointmentModel $rdv): string => '<button type="button" class="btn btn-outline btn-sm" data-sai-reminder="'
    . $e(json_encode(FrontController::buildReminderMessages($rdv, $employerDoctor), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE))
    . '" data-patient="' . $e($rdv->getPatientName()) . '" aria-haspopup="dialog" aria-label="Rappel IA pour ' . $e($rdv->getPatientName() . ', ' . $rdv->getReference())
    . '"><i class="fa-regular fa-message" aria-hidden="true"></i> Rappel IA</button>';
?>
<link rel="stylesheet" href="assets/css/secretary-ai.css?v=1">
<style>
.sec-banner {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 65%, #fef2f2 100%);
    border: 1px solid var(--border);
    border-top: 4px solid #b91c1c;
    border-radius: var(--radius);
    padding: 1.4rem 1.6rem;
    box-shadow: var(--shadow-card);
    margin-bottom: 1.5rem;
}
.sec-banner-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    flex-wrap: wrap;
    margin-bottom: 1.1rem;
}
.sec-eyebrow {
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
    margin-bottom: 0.45rem;
}
.sec-banner h1 {
    margin: 0 0 0.25rem;
    font-size: clamp(1.38rem, 2.4vw, 1.8rem);
}
.sec-banner p {
    margin: 0;
    color: var(--text-muted);
    font-size: 0.92rem;
}
.sec-kpi-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.9rem;
    padding-top: 1.05rem;
    border-top: 1px solid var(--border);
}
.sec-kpi {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.8rem;
}
.sec-kpi-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #f1f5f9;
    color: #334155;
    display: grid;
    place-items: center;
    font-size: 1rem;
    flex-shrink: 0;
}
.sec-kpi-icon--warn  { background: #fffbeb; color: #b45309; }
.sec-kpi-icon--ok    { background: #f0fdf4; color: #15803d; }
.sec-kpi-icon--red   { background: #fef2f2; color: #b91c1c; }
.sec-kpi-val {
    font-size: 1.45rem;
    font-weight: 800;
    line-height: 1.1;
    color: var(--text);
}
.sec-kpi-lbl {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--text-muted);
    margin-top: 0.15rem;
}
.sec-queue-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--border);
}
.sec-queue-head h2 {
    margin: 0;
    font-size: 1.18rem;
}
.sec-quick-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    align-items: center;
}
@media (max-width: 960px) {
    .sec-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
    .sec-kpi-strip { grid-template-columns: 1fr; }
    .sec-banner { padding: 1.15rem; }
}
</style>

<!-- POSTE ACCUEIL SECRETAIRE — EN-TETE & KPI -->
<section class="sec-banner" aria-labelledby="sec-space-title">
    <div class="sec-banner-top">
        <div>
            <span class="sec-eyebrow"><i class="fa-solid fa-headset" aria-hidden="true"></i> Poste d'Accueil &amp; Réception</span>
            <h1 id="sec-space-title">Secrétariat Médical</h1>
            <p>
                <strong><?= $e($secretary->getFullName()) ?></strong>
                <?php if ($employerDoctor !== null): ?>
                    &bull; Cabinet de <strong><?= $e($employerDoctor->getDisplayName()) ?></strong>
                    (<?= $e($employerDoctor->getSpecialty() ?: 'Médecine Générale') ?>)
                <?php endif; ?>
            </p>
        </div>
        <div class="action-row">
            <span class="badge badge-danger"><i class="fa-solid fa-user-tie" aria-hidden="true"></i> SECRÉTAIRE DU CABINET</span>
            <a href="index.php?action=profile" class="btn btn-outline btn-sm btn-pill">Mon profil</a>
        </div>
    </div>

    <div class="sec-kpi-strip">
        <div class="sec-kpi">
            <div class="sec-kpi-icon"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></div>
            <div>
                <div class="sec-kpi-val mono"><?= $countTotal ?></div>
                <div class="sec-kpi-lbl">Total RDV</div>
            </div>
        </div>
        <div class="sec-kpi">
            <div class="sec-kpi-icon sec-kpi-icon--warn"><i class="fa-solid fa-clock" aria-hidden="true"></i></div>
            <div>
                <div class="sec-kpi-val mono"><?= $countPending ?></div>
                <div class="sec-kpi-lbl">En attente</div>
            </div>
        </div>
        <div class="sec-kpi">
            <div class="sec-kpi-icon sec-kpi-icon--ok"><i class="fa-solid fa-check-double" aria-hidden="true"></i></div>
            <div>
                <div class="sec-kpi-val mono"><?= $countConfirmed ?></div>
                <div class="sec-kpi-lbl">Confirmés</div>
            </div>
        </div>
        <div class="sec-kpi">
            <div class="sec-kpi-icon sec-kpi-icon--red"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></div>
            <div>
                <div class="sec-kpi-val mono"><?= $countToday ?></div>
                <div class="sec-kpi-lbl">Aujourd'hui</div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<?php if ($employerDoctor === null): ?>
    <div class="alert alert-warning">Aucun médecin employeur n'est actuellement associé à votre compte.</div>
<?php else: ?>
    <?php require __DIR__ . '/includes/secretary_ai.php'; ?>

    <!-- 1. FILE D'ACCUEIL FILTRABLE EN TEMPS REEL -->
    <section class="card mb-24">
        <div class="sec-queue-head">
            <div>
                <h2><i class="fa-solid fa-list-ul" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>File des Rendez-vous du Cabinet</h2>
                <small class="muted">Affichés : <strong class="mono" data-live-count><?= $countTotal ?></strong> / <span class="mono"><?= $countTotal ?></span></small>
            </div>
            <?php if (!empty($appointments)): ?>
                <div style="max-width:310px;width:100%;">
                    <label for="sec-queue-search" class="visually-hidden">Filtrer les rendez-vous</label>
                    <input type="search" id="sec-queue-search" data-live-filter="#sec-rdv-queue" placeholder="Filtrer par patient, date, motif, statut...">
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($appointments)): ?>
            <div class="empty-state">
                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                <p class="muted">Aucun rendez-vous planifié pour ce cabinet.</p>
            </div>
        <?php else: ?>
            <div tabindex="0" role="region" aria-label="Rendez-vous du cabinet" class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Patient</th>
                            <th scope="col">Date &amp; Heure</th>
                            <th scope="col">Motif</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Actions rapides (1 clic)</th>
                        </tr>
                    </thead>
                    <tbody id="sec-rdv-queue">
                        <?php foreach ($appointments as $rdv): ?>
                            <?php
                            $st = $rdv->getStatus();
                            [$stLabel, $stBadge] = $statusMap[$st] ?? [$st, 'badge-info'];
                            $searchStr = trim($rdv->getPatientName() . ' ' . $rdv->getAppointmentDate() . ' ' . $rdv->getAppointmentTime() . ' ' . $rdv->getVisitReason() . ' ' . $stLabel . ' ' . $st);
                            ?>
                            <tr data-search="<?= $e($searchStr) ?>">
                                <th scope="row">
                                    <strong><bdi><?= $e($rdv->getPatientName()) ?></bdi></strong>
                                    <?php if ($rdv->getAppointmentDate() === $todayStr): ?>
                                        <span class="badge badge-danger" style="margin-left:0.35rem;">Aujourd'hui</span>
                                    <?php endif; ?>
                                </th>
                                <td data-label="Date & Heure">
                                    <strong class="mono"><?= $e($rdv->getAppointmentDate()) ?></strong> à <span class="mono"><?= $e($rdv->getAppointmentTime()) ?></span>
                                </td>
                                <td data-label="Motif">
                                    <?= $e($rdv->getVisitReason()) ?>
                                    <?php if ($rdv->getNotes() !== ''): ?>
                                        <small class="rdv-notes muted"><?= $e($rdv->getNotes()) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Statut"><span class="badge <?= $stBadge ?>"><?= $e($stLabel) ?></span></td>
                                <td data-label="Actions">
                                    <div class="sec-quick-actions">
                                        <?= $reminderButton($rdv) ?>
                                        <?php if ($st !== 'confirmed'): ?>
                                            <form method="POST" action="index.php?action=secretary_rdv_status" class="inline-form" data-validate="true" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                                <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="fa-solid fa-check" aria-hidden="true"></i> Confirmer
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($st !== 'completed'): ?>
                                            <form method="POST" action="index.php?action=secretary_rdv_status" class="inline-form" data-validate="true" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                                <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn btn-outline btn-sm">
                                                    <i class="fa-solid fa-flag-checkered" aria-hidden="true"></i> Terminer
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($st !== 'cancelled'): ?>
                                            <form method="POST" action="index.php?action=secretary_rdv_status" class="inline-form" data-confirm="Annuler ce rendez-vous ?" data-validate="true" novalidate>
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                                <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                                <input type="hidden" name="status" value="cancelled">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">
                                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i> Annuler
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <!-- 2. AGENDA DU MEDECIN -->
    <?php
    $calendarAction = 'secretary_space';
    $calendarRole = 'doctor';
    require __DIR__ . '/includes/calendar.php';
    ?>

    <!-- 3. FICHES PATIENTS DU CABINET (CREATION / MISE A JOUR ADMINISTRATIVE & CNAM) -->
    <div class="grid-2 mb-24">
        <section class="card">
            <h2><i class="fa-solid fa-folder-plus" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Créer / Mettre à jour une Fiche Patient</h2>
            <p class="muted" style="margin-top:0;font-size:0.86rem;">
                Rôle secrétaire : vérification CNAM à l'accueil, groupe sanguin, allergies, antécédents et notes administratives.
                <em>(Seul le médecin rédige le diagnostic et l'ordonnance.)</em>
            </p>
            <?php $isFiche = ($old['form'] ?? '') === 'sec_fiche'; ?>
            <form method="POST" action="index.php?action=cabinet_save_fiche" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <input type="hidden" name="form" value="sec_fiche">

                <div class="form-group">
                    <label for="sec_pat">Patient *</label>
                    <select id="sec_pat" name="patient_id" required>
                        <option value="">— Sélectionner un patient —</option>
                        <?php foreach ($patientsList as $pat): ?>
                            <option value="<?= (int) $pat['id'] ?>" <?= $isFiche && (string) ($old['patient_id'] ?? '') === (string) $pat['id'] ? 'selected' : '' ?>>
                                <?= $e($pat['full_name']) ?> (<?= $e($pat['phone'] ?: $pat['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="sec_cnam">Situation CNAM (vérifiée à l'accueil)</label>
                        <input type="text" id="sec_cnam" name="cnam_status" placeholder="Ex: Carnet Jaune vérifié, APCI, Sans CNAM" value="<?= $e($isFiche ? ($old['cnam_status'] ?? '') : '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="sec_blood">Groupe sanguin</label>
                        <select id="sec_blood" name="blood_group">
                            <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $e($bg) ?>" <?= $isFiche && ($old['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg === '' ? 'Non renseigné' : $e($bg) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="sec_all">Allergies signalées</label>
                    <textarea id="sec_all" name="allergies" rows="2" placeholder="Ex: Pénicilline, aspirine..."><?= $e($isFiche ? ($old['allergies'] ?? '') : '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="sec_chr">Antécédents / Maladies chroniques</label>
                    <textarea id="sec_chr" name="chronic_conditions" rows="2" placeholder="Ex: Diabète, hypertension, asthme..."><?= $e($isFiche ? ($old['chronic_conditions'] ?? '') : '') ?></textarea>
                </div>

                <div class="form-group">
                    <label for="sec_notes">Notes d'accueil / Classement dossier</label>
                    <textarea id="sec_notes" name="admin_notes" rows="2" placeholder="Analyses déposées, bordereaux CNAM, remarques accueil..."><?= $e($isFiche ? ($old['admin_notes'] ?? '') : '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Enregistrer la fiche patient</button>
            </form>
        </section>

        <section class="card">
            <div class="sec-queue-head">
                <h2><i class="fa-solid fa-notes-medical" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Fiches du Cabinet</h2>
                <span class="badge badge-info mono"><?= count($cabinetFiches) ?></span>
            </div>
            <?php if (empty($cabinetFiches)): ?>
                <p class="muted">Aucune fiche patient créée dans ce cabinet pour le moment.</p>
            <?php else: ?>
                <div class="form-stack">
                    <?php foreach ($cabinetFiches as $f): ?>
                        <div class="history-item" style="border-left:3px solid #b91c1c;">
                            <div style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                                <strong><?= $e($f['patient_name']) ?></strong>
                                <span class="badge badge-info"><?= $e($f['cnam_status']) ?></span>
                            </div>
                            <small class="muted">
                                Tél : <span class="mono"><?= $e($f['patient_phone'] ?: '—') ?></span> &bull;
                                Groupe : <strong class="mono" style="color:#b91c1c;"><?= $e($f['blood_group'] ?: '—') ?></strong> &bull;
                                Allergies : <?= $e($f['allergies'] ?: 'Aucune') ?>
                            </small>
                            <?php if (!empty($f['admin_notes'])): ?>
                                <p style="margin:0.4rem 0 0;font-size:0.84rem;"><?= $e($f['admin_notes']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($f['entries'])): ?>
                                <div style="margin-top:0.5rem;padding-top:0.45rem;border-top:1px solid var(--border);font-size:0.82rem;">
                                    <strong>Ordonnances du médecin (lecture seule) :</strong>
                                    <?php foreach ($f['entries'] as $en): ?>
                                        <div style="margin-top:0.35rem;">
                                            <span class="badge mono"><?= $e($en['visit_date']) ?></span>
                                            <span class="muted"><?= $e($en['vitals']) ?></span><br>
                                            <em><?= $e($en['ordonnance']) ?></em>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
