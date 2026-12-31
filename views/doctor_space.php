<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $doctor */
/** @var AppointmentModel[] $appointments */
/** @var UserModel[] $secretaries */
/** @var ClinicOfferModel[] $secretaryOffers */
/** @var CandidatureModel[] $secretaryCandidatures */
$appointments = $appointments ?? [];
$secretaries = $secretaries ?? [];
$cabinetFiches = $cabinetFiches ?? [];
$ficheSearch = (string) ($ficheSearch ?? '');
$selectedFicheId = (int) ($selectedFicheId ?? 0);
$secretaryOffers = $secretaryOffers ?? [];
$secretaryCandidatures = $secretaryCandidatures ?? [];
$patientsList = $patientsList ?? [];
$bloodGroups = $bloodGroups ?? [''];
$doctorTab = (string) ($doctorTab ?? 'agenda');
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$old = $old ?? [];

$todayStr = date('Y-m-d');
$countTotal = count($appointments);
$countToday = 0;
$countConfirmed = 0;
$countPending = 0;
$countCompleted = 0;
foreach ($appointments as $a) {
    $st = $a->getStatus();
    if ($a->getAppointmentDate() === $todayStr && $st !== 'cancelled') $countToday++;
    if ($st === 'confirmed') $countConfirmed++;
    if ($st === 'pending') $countPending++;
    if ($st === 'completed') $countCompleted++;
}
$countFiches = count($cabinetFiches);
$tariffInfo = AuthController::getRegulatedConsultationFee($doctor->getSpecialty());
$durationMin = FrontController::getSpecialtyDurationMinutes($doctor->getSpecialty());

// Trouver la fiche sélectionnée (pour affichage maître-détail propre)
$selectedFiche = null;
foreach ($cabinetFiches as $f) {
    if ((int) $f['id'] === $selectedFicheId) {
        $selectedFiche = $f;
        break;
    }
}

$statusLabels = [
    'confirmed' => ['Confirmé', 'badge-success'],
    'pending'   => ['En attente', 'badge-warning'],
    'completed' => ['Terminé', 'badge-info'],
    'cancelled' => ['Annulé', 'badge-danger'],
];
?>
<style>
.doc-banner {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 65%, #fef2f2 100%);
    border: 1px solid var(--border);
    border-top: 4px solid #b91c1c;
    border-radius: var(--radius);
    padding: 1.45rem 1.65rem;
    box-shadow: var(--shadow-card);
    margin-bottom: 1.4rem;
}
.doc-banner-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.25rem;
    flex-wrap: wrap;
    margin-bottom: 1.15rem;
}
.doc-eyebrow {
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
.doc-banner h1 {
    margin: 0 0 0.3rem;
    font-size: clamp(1.4rem, 2.5vw, 1.85rem);
}
.doc-meta-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    margin-top: 0.35rem;
}
.doc-meta-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text);
    background: #ffffff;
    border: 1px solid var(--border);
    padding: 0.22rem 0.65rem;
    border-radius: 999px;
}
.doc-meta-chip i { color: #b91c1c; }
.doc-kpi-strip {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.9rem;
    padding-top: 1.1rem;
    border-top: 1px solid var(--border);
}
.doc-kpi {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    display: flex;
    align-items: center;
    gap: 0.8rem;
}
.doc-kpi-icon {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: #fef2f2;
    color: #b91c1c;
    display: grid;
    place-items: center;
    font-size: 1rem;
    flex-shrink: 0;
}
.doc-kpi-icon--warn  { background: #fffbeb; color: #b45309; }
.doc-kpi-icon--ok    { background: #f0fdf4; color: #15803d; }
.doc-kpi-icon--info  { background: #f0f9ff; color: #0369a1; }
.doc-kpi-num {
    font-size: 1.45rem;
    font-weight: 800;
    line-height: 1.1;
    color: var(--text);
}
.doc-kpi-lbl {
    font-size: 0.77rem;
    font-weight: 600;
    color: var(--text-muted);
    margin-top: 0.15rem;
}
.cnom-cabinet-notice {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    background: #ffffff;
    border: 1px solid #fecaca;
    border-left: 4px solid #b91c1c;
    border-radius: var(--radius-sm);
    padding: 0.85rem 1rem;
    font-size: 0.85rem;
    color: var(--text-muted);
    margin-bottom: 1.4rem;
}
.cnom-cabinet-notice i {
    color: #b91c1c;
    margin-top: 0.15rem;
    flex-shrink: 0;
}
.doc-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}
.doc-search-box {
    max-width: 300px;
    width: 100%;
}
.allergy-pill {
    display: inline-block;
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    border-radius: 6px;
    padding: 0.15rem 0.5rem;
    font-weight: 600;
    font-size: 0.82rem;
}
@media (max-width: 960px) {
    .doc-kpi-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
    .doc-kpi-strip { grid-template-columns: 1fr; }
    .doc-banner { padding: 1.15rem; }
}
</style>

<!-- POSTE DE TRAVAIL CLINIQUE — EN-TETE & KPI -->
<section class="doc-banner" aria-labelledby="doctor-space-title">
    <div class="doc-banner-top">
        <div>
            <span class="doc-eyebrow"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i> Poste Clinique Praticien</span>
            <h1 id="doctor-space-title">Cabinet <?= $e($doctor->getDisplayName()) ?></h1>
            <div class="doc-meta-chips">
                <span class="doc-meta-chip"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i> <?= $e($doctor->getSpecialty() ?: 'Médecine Générale') ?></span>
                <span class="doc-meta-chip"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Tarif CNOM <?= $e($tariffInfo['code']) ?> : <strong class="mono"><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong></span>
                <span class="doc-meta-chip"><i class="fa-regular fa-clock" aria-hidden="true"></i> Séance : <strong class="mono"><?= $durationMin ?> min</strong></span>
            </div>
        </div>
        <div class="action-row">
            <a href="index.php?action=medication_form" class="btn btn-primary btn-sm btn-pill">
                <i class="fa-solid fa-pills" aria-hidden="true"></i> Ajouter un médicament
            </a>
            <a href="index.php?action=questions" class="btn btn-outline btn-sm btn-pill">
                <i class="fa-solid fa-comments-dollar" aria-hidden="true"></i> Répondre aux questions
            </a>
            <a href="index.php?action=doctor_profile&id=<?= $doctor->getId() ?>" class="btn btn-outline btn-sm btn-pill">
                <i class="fa-solid fa-id-card" aria-hidden="true"></i> Mon profil public
            </a>
        </div>
    </div>

    <div class="doc-kpi-strip">
        <div class="doc-kpi">
            <div class="doc-kpi-icon"><i class="fa-solid fa-calendar-day" aria-hidden="true"></i></div>
            <div>
                <div class="doc-kpi-num mono"><?= $countToday ?></div>
                <div class="doc-kpi-lbl">RDV aujourd'hui</div>
            </div>
        </div>
        <div class="doc-kpi">
            <div class="doc-kpi-icon doc-kpi-icon--warn"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i></div>
            <div>
                <div class="doc-kpi-num mono"><?= $countPending ?></div>
                <div class="doc-kpi-lbl">En attente de confirmation</div>
            </div>
        </div>
        <div class="doc-kpi">
            <div class="doc-kpi-icon doc-kpi-icon--ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></div>
            <div>
                <div class="doc-kpi-num mono"><?= $countCompleted ?></div>
                <div class="doc-kpi-lbl">Consultations terminées</div>
            </div>
        </div>
        <div class="doc-kpi">
            <div class="doc-kpi-icon doc-kpi-icon--info"><i class="fa-solid fa-notes-medical" aria-hidden="true"></i></div>
            <div>
                <div class="doc-kpi-num mono"><?= $countFiches ?></div>
                <div class="doc-kpi-lbl">Fiches patients actives</div>
            </div>
        </div>
    </div>
</section>

<!-- NOTICE DE CONFIDENTIALITE CNOM -->
<div class="cnom-cabinet-notice" role="note">
    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
    <div>
        <strong>Confidentialité CNOM &amp; Retours Qualité :</strong> conformément au Code de déontologie médicale tunisien, les retours qualité patients sont <strong>strictement privés au cabinet</strong> et ne font l'objet d'aucun classement public concurrentiel.
    </div>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- SOUS-ONGLETS DU CABINET (UNIQUE NAVIGATION INTERNE) -->
<nav class="space-tabs" aria-label="Navigation du cabinet médical">
    <a href="index.php?action=doctor_space&tab=agenda" <?= $doctorTab === 'agenda' ? 'aria-current="page"' : '' ?>>
        <i class="fa-solid fa-calendar-days" aria-hidden="true" style="margin-right:0.35rem;"></i> Mon Agenda &amp; Salle d'attente <span class="mono">(<?= $countTotal ?>)</span>
    </a>
    <a href="index.php?action=doctor_space&tab=fiches" <?= $doctorTab === 'fiches' ? 'aria-current="page"' : '' ?>>
        <i class="fa-solid fa-notes-medical" aria-hidden="true" style="margin-right:0.35rem;"></i> Fiches Patients <span class="mono">(<?= $countFiches ?>)</span>
    </a>
    <a href="index.php?action=doctor_space&tab=secretary" <?= $doctorTab === 'secretary' ? 'aria-current="page"' : '' ?>>
        <i class="fa-solid fa-user-tie" aria-hidden="true" style="margin-right:0.35rem;"></i> Ma Secrétaire &amp; Recrutement <span class="mono">(<?= count($secretaries) ?>)</span>
    </a>
</nav>

<?php if ($doctorTab === 'agenda'): ?>
    <?php
    $calendarAction = 'doctor_space';
    $calendarRole = 'doctor';
    require __DIR__ . '/includes/calendar.php';
    ?>

    <section class="card">
        <div class="doc-toolbar">
            <div>
                <h2 style="margin:0;">File des patients &amp; Salle d'attente</h2>
                <small class="muted">Confirmés : <strong class="mono"><?= $countConfirmed ?></strong> &bull; En attente : <strong class="mono"><?= $countPending ?></strong> &bull; Affichés : <strong class="mono" data-live-count><?= $countTotal ?></strong></small>
            </div>
            <?php if (!empty($appointments)): ?>
                <div class="doc-search-box">
                    <label for="doc-rdv-filter" class="visually-hidden">Filtrer les rendez-vous</label>
                    <input type="search" id="doc-rdv-filter" data-live-filter="#doc-rdv-tbody" placeholder="Filtrer par patient, motif, statut...">
                </div>
            <?php endif; ?>
        </div>

        <?php if (empty($appointments)): ?>
            <div class="empty-state">
                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                <p class="muted">Aucun patient n'a encore réservé de créneau avec vous.</p>
            </div>
        <?php else: ?>
            <div tabindex="0" role="region" aria-label="Agenda des rendez-vous patients" class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th scope="col">Patient</th>
                            <th scope="col">Date &amp; Heure</th>
                            <th scope="col">Motif</th>
                            <th scope="col">Statut</th>
                            <th scope="col">Mettre à jour</th>
                        </tr>
                    </thead>
                    <tbody id="doc-rdv-tbody">
                        <?php foreach ($appointments as $rdv): ?>
                            <?php
                            $st = $rdv->getStatus();
                            [$stLabel, $badgeClass] = $statusLabels[$st] ?? [$st, 'badge-info'];
                            $searchBlob = trim($rdv->getPatientName() . ' ' . $rdv->getAppointmentDate() . ' ' . $rdv->getVisitReason() . ' ' . $stLabel . ' ' . $st);
                            ?>
                            <tr data-search="<?= $e($searchBlob) ?>">
                                <th scope="row">
                                    <a href="index.php?action=user_profile&id=<?= $rdv->getPatientId() ?>" style="color:inherit;text-decoration:underline;"><strong><bdi><?= $e($rdv->getPatientName()) ?></bdi></strong></a>
                                    <?php if ($rdv->getAppointmentDate() === $todayStr): ?>
                                        <span class="badge badge-danger" style="margin-left:0.35rem;">Aujourd'hui</span>
                                    <?php endif; ?>
                                </th>
                                <td data-label="Date & Heure"><strong class="mono"><?= $e($rdv->getAppointmentDate()) ?></strong> à <span class="mono"><?= $e($rdv->getAppointmentTime()) ?></span></td>
                                <td data-label="Motif">
                                    <?= $e($rdv->getVisitReason()) ?>
                                    <?php if ($rdv->getNotes() !== ''): ?>
                                        <small class="rdv-notes muted"><?= $e($rdv->getNotes()) ?></small>
                                    <?php endif; ?>
                                    <?php if ($rdv->getTriageSnapshotPath() !== ''): ?>
                                        <div class="doc-triage-box">
                                            <a href="<?= $e($rdv->getTriageSnapshotPath()) ?>" target="_blank" rel="noopener" class="doc-triage-thumb-link" title="Ouvrir la capture 3D en grand">
                                                <img src="<?= $e($rdv->getTriageSnapshotPath()) ?>" alt="Capture 3D des zones douloureuses du patient" class="doc-triage-thumb">
                                            </a>
                                            <div class="doc-triage-meta">
                                                <span class="badge badge-danger"><i class="fa-solid fa-cube" aria-hidden="true"></i> Capture 3D Patient</span>
                                                <?php if ($rdv->getTriageZones() !== ''): ?>
                                                    <small class="muted"><?= $e($rdv->getTriageZones()) ?></small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Statut"><span class="badge <?= $badgeClass ?>"><?= $e($stLabel) ?></span></td>
                                <td data-label="Mettre à jour">
                                    <form method="POST" action="index.php?action=doctor_rdv_status" class="inline-form" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <select name="status" required style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;" aria-label="Statut du rendez-vous">
                                            <option value="confirmed" <?= $st === 'confirmed' ? 'selected' : '' ?>>Confirmé</option>
                                            <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>En attente</option>
                                            <option value="completed" <?= $st === 'completed' ? 'selected' : '' ?>>Terminé</option>
                                            <option value="cancelled" <?= $st === 'cancelled' ? 'selected' : '' ?>>Annulé</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">Enregistrer</button>
                                    </form>
                                    <?php if ($st !== 'cancelled'): ?>
                                        <a href="index.php?action=consultation_summary&id=<?= $rdv->getId() ?>" class="btn btn-outline btn-sm" aria-label="Récapitulatif imprimable, rendez-vous <?= $rdv->getReference() ?>">Récapitulatif</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($doctorTab === 'fiches'): ?>
    <!-- VUE MAITRE-DETAIL : RECHERCHE & LISTE COMPACTE A GAUCHE, FICHE COMPLETE A DROITE -->
    <div class="fiche-master-detail mb-24">
        <aside class="card">
            <h2 style="margin-bottom:0.75rem;"><i class="fa-solid fa-magnifying-glass" aria-hidden="true" style="color:var(--primary);margin-right:0.35rem;"></i>Rechercher un patient</h2>
            <form method="GET" action="index.php" class="inline-form mb-16" style="width:100%;">
                <input type="hidden" name="action" value="doctor_space">
                <input type="hidden" name="tab" value="fiches">
                <input type="text" name="fq" value="<?= $e($ficheSearch) ?>" placeholder="Nom, tél ou email..." style="flex:1;">
                <button type="submit" class="btn btn-primary btn-sm" aria-label="Rechercher">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>
            </form>

            <?php if (empty($cabinetFiches)): ?>
                <p class="muted" style="font-size:0.88rem;">Aucune fiche trouvée.</p>
            <?php else: ?>
                <div class="fiche-name-list">
                    <?php foreach ($cabinetFiches as $f): ?>
                        <?php $isSel = ((int) $f['id'] === $selectedFicheId); ?>
                        <a href="index.php?action=doctor_space&tab=fiches&fiche_id=<?= (int) $f['id'] ?><?= $ficheSearch !== '' ? '&fq=' . urlencode($ficheSearch) : '' ?>"
                           class="fiche-list-item <?= $isSel ? 'is-selected' : '' ?>">
                            <div>
                                <strong><?= $e($f['patient_name']) ?></strong><br>
                                <small class="muted"><?= $e($f['patient_phone'] ?: $f['patient_email']) ?></small>
                            </div>
                            <i class="fa-solid fa-chevron-right" aria-hidden="true" style="font-size:0.75rem;"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <hr style="border:none;border-top:1px solid var(--border);margin:1rem 0;">
            <details>
                <summary style="cursor:pointer;font-weight:600;color:var(--primary);font-size:0.88rem;">+ Ouvrir une nouvelle fiche</summary>
                <?php $isDocFiche = ($old['form'] ?? '') === 'doc_fiche'; ?>
                <form method="POST" action="index.php?action=cabinet_save_fiche" class="form-stack mt-16" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="form" value="doc_fiche">
                    <div class="form-group">
                        <label>Patient *</label>
                        <select name="patient_id" required>
                            <option value="">— Choisir un patient —</option>
                            <?php foreach ($patientsList as $pat): ?>
                                <option value="<?= (int) $pat['id'] ?>" <?= $isDocFiche && (string) ($old['patient_id'] ?? '') === (string) $pat['id'] ? 'selected' : '' ?>><?= $e($pat['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group">
                        <label>Statut CNAM (vérifié)</label>
                        <input type="text" name="cnam_status" maxlength="60" data-validate-maxlen="60" value="<?= $isDocFiche ? $e($old['cnam_status'] ?? '') : '' ?>" placeholder="Ex: Carnet Jaune vérifié">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group">
                        <label>Groupe sanguin</label>
                        <select name="blood_group">
                            <?php foreach ($bloodGroups as $bg): ?>
                                <option value="<?= $e($bg) ?>" <?= $isDocFiche && ($old['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg === '' ? 'Non renseigné' : $e($bg) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Allergies</label>
                        <input type="text" name="allergies" maxlength="500" data-validate-maxlen="500" value="<?= $isDocFiche ? $e($old['allergies'] ?? '') : '' ?>" placeholder="Ex: Pénicilline...">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                </form>
            </details>
        </aside>

        <section class="card">
            <?php if ($selectedFiche === null): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
                    <strong>Sélectionnez un patient à gauche</strong>
                    <p class="muted" style="margin:0.35rem 0 0;font-size:0.88rem;">Cliquez sur le nom d'un patient pour consulter son dossier clinique et rédiger une ordonnance.</p>
                </div>
            <?php else: ?>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.75rem;flex-wrap:wrap;margin-bottom:1rem;padding-bottom:0.85rem;border-bottom:1px solid var(--border);">
                    <div>
                        <h2 style="margin:0 0 0.25rem;"><?= $e($selectedFiche['patient_name']) ?></h2>
                        <small class="muted">
                            <span class="mono"><?= $e($selectedFiche['patient_phone'] ?: '—') ?></span> &bull;
                            <?= $e($selectedFiche['patient_email']) ?> &bull;
                            <?= $e($selectedFiche['patient_gov']) ?>
                        </small>
                    </div>
                    <span class="badge badge-info"><?= $e($selectedFiche['cnam_status']) ?></span>
                </div>

                <div class="grid-3 mb-16" style="font-size:0.88rem;">
                    <div class="history-item">
                        <strong class="muted" style="font-size:0.75rem;text-transform:uppercase;">Groupe sanguin</strong><br>
                        <strong class="mono" style="font-size:1rem;color:#b91c1c;"><?= $e($selectedFiche['blood_group'] ?: 'Non renseigné') ?></strong>
                    </div>
                    <div class="history-item">
                        <strong class="muted" style="font-size:0.75rem;text-transform:uppercase;">Allergies</strong><br>
                        <?php if (!empty($selectedFiche['allergies'])): ?>
                            <span class="allergy-pill"><?= $e($selectedFiche['allergies']) ?></span>
                        <?php else: ?>
                            <span>Aucune</span>
                        <?php endif; ?>
                    </div>
                    <div class="history-item">
                        <strong class="muted" style="font-size:0.75rem;text-transform:uppercase;">Antécédents</strong><br>
                        <?= $e($selectedFiche['chronic_conditions'] ?: 'Aucun') ?>
                    </div>
                </div>

                <?php if (!empty($selectedFiche['admin_notes'])): ?>
                    <p class="muted" style="font-size:0.86rem;margin-bottom:1rem;"><strong>Notes d'accueil (Secrétaire) :</strong> <?= $e($selectedFiche['admin_notes']) ?></p>
                <?php endif; ?>

                <h3 style="margin-bottom:0.5rem;">Historique des consultations &amp; ordonnances</h3>
                <?php if (empty($selectedFiche['entries'])): ?>
                    <p class="muted" style="font-size:0.88rem;">Aucune ordonnance enregistrée pour ce patient.</p>
                <?php else: ?>
                    <div class="form-stack mb-24">
                        <?php foreach ($selectedFiche['entries'] as $en): ?>
                            <div class="history-item" style="border-left:3px solid #b91c1c;">
                                <div style="display:flex;justify-content:space-between;gap:0.5rem;flex-wrap:wrap;">
                                    <span class="badge badge-success mono"><?= $e($en['visit_date']) ?></span>
                                    <small class="muted"><?= $e($en['vitals']) ?></small>
                                </div>
                                <div style="margin-top:0.35rem;"><strong>Diagnostic :</strong> <?= $e($en['diagnosis']) ?></div>
                                <div style="margin-top:0.25rem;white-space:pre-line;"><strong>Ordonnance :</strong><br><?= $e($en['ordonnance']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">
                <h3>Rédiger une nouvelle ordonnance</h3>
                <?php $isDocOrd = ($old['form'] ?? '') === 'doc_ordonnance' && (string) ($old['fiche_id'] ?? '') === (string) $selectedFiche['id']; ?>
                <form method="POST" action="index.php?action=doctor_add_ordonnance" class="form-stack" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="form" value="doc_ordonnance">
                    <input type="hidden" name="fiche_id" value="<?= (int) $selectedFiche['id'] ?>">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Date consultation *</label>
                            <input type="date" name="visit_date" min="2000-01-01" max="<?= date('Y-m-d') ?>" data-validate-type="past_or_today" value="<?= $isDocOrd ? $e($old['visit_date'] ?? date('Y-m-d')) : date('Y-m-d') ?>" required>
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label>Constantes (TA, poids...)</label>
                            <input type="text" name="vitals" maxlength="150" data-validate-maxlen="150" value="<?= $isDocOrd ? $e($old['vitals'] ?? '') : '' ?>" placeholder="Ex: TA 12/8, 72 kg">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Diagnostic / Observation clinique *</label>
                        <input type="text" name="diagnosis" maxlength="500" value="<?= $isDocOrd ? $e($old['diagnosis'] ?? '') : '' ?>" placeholder="Ex: Rhinopharyngite aiguë..." required data-validate-minlen="3" data-validate-maxlen="500">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group">
                        <label>Ordonnance *</label>
                        <textarea name="ordonnance" rows="3" maxlength="3000" placeholder="Médicaments, posologie, examens à faire..." required data-validate-minlen="3" data-validate-maxlen="3000"><?= $isDocOrd ? $e($old['ordonnance'] ?? '') : '' ?></textarea>
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">Enregistrer l'ordonnance</button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </div>

<?php elseif ($doctorTab === 'secretary'): ?>
    <div class="grid-2 mb-24">
        <!-- GAUCHE : SECRETAIRE ACTUELLE + RATTACHEMENT PAR EMAIL -->
        <section class="card">
            <h2><i class="fa-solid fa-user-tie" aria-hidden="true" style="color:var(--primary);margin-right:0.35rem;"></i>Ma Secrétaire Actuelle</h2>
            <?php if (empty($secretaries)): ?>
                <p class="muted">Aucune secrétaire rattachée à votre cabinet pour le moment.</p>
            <?php else: ?>
                <ul class="history-list mb-16">
                    <?php foreach ($secretaries as $sec): ?>
                        <li class="history-item" style="display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap;border-left:3px solid #15803d;">
                            <div>
                                <strong><?= $e($sec->getFullName()) ?></strong><br>
                                <small class="muted"><?= $e($sec->getEmail()) ?> &bull; <span class="mono"><?= $e($sec->getPhone() ?: '—') ?></span></small>
                            </div>
                            <form method="POST" action="index.php?action=doctor_remove_secretary" data-confirm="Révoquer l'accès de cette secrétaire ?" data-validate="true" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="secretary_id" value="<?= $sec->getId() ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Révoquer</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <hr style="border:none;border-top:1px solid var(--border);margin:1.25rem 0;">

            <h3>Connecter une secrétaire déjà inscrite</h3>
            <p class="muted" style="margin-top:0;font-size:0.85rem;">
                Si vous avez déjà engagé votre secrétaire et qu'elle possède un compte Rendezvouya, saisissez son email pour la relier à votre cabinet.
            </p>
            <?php $isDocLinkSec = ($old['form'] ?? '') === 'doc_link_sec'; ?>
            <form method="POST" action="index.php?action=doctor_link_secretary" class="form-stack mb-16" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <input type="hidden" name="form" value="doc_link_sec">
                <div class="form-group">
                    <label for="link_sec_email">Email de la secrétaire *</label>
                    <input type="email" id="link_sec_email" name="secretary_email" value="<?= $isDocLinkSec ? $e($old['secretary_email'] ?? '') : '' ?>" placeholder="secretaire@email.tn" required data-validate-type="email">
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-start;">Rattacher à mon cabinet</button>
            </form>

            <details>
                <summary style="cursor:pointer;font-size:0.86rem;font-weight:600;color:var(--text-muted);">Ou créer un compte directement pour ma secrétaire</summary>
                <form method="POST" action="index.php?action=doctor_assign_secretary" class="form-stack mt-16" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Nom d'utilisateur *</label>
                            <input type="text" name="username" placeholder="ex: sec_mariem" required data-validate-type="username">
                            <small class="field-error"></small>
                        </div>
                        <div class="form-group">
                            <label>Nom complet *</label>
                            <input type="text" name="full_name" placeholder="Mariem Ben Othman" required data-validate-minlen="3">
                            <small class="field-error"></small>
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" placeholder="sec@cabinet.tn" required data-validate-type="email">
                            <small class="field-error"></small>
                        </div>
                        <div class="form-group">
                            <label>Téléphone</label>
                            <input type="tel" name="phone" placeholder="71234568" data-validate-type="phone_optional">
                            <small class="field-error"></small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Mot de passe initial (min. 8 car.) *</label>
                        <input type="password" name="password" required data-validate-type="password">
                        <small class="field-error"></small>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm" style="align-self:flex-start;">Créer &amp; Assigner</button>
                </form>
            </details>
        </section>

        <!-- DROITE : RECRUTER UNE SECRETAIRE (OFFRE + CANDIDATURES) -->
        <section class="card">
            <h2><i class="fa-solid fa-bullhorn" aria-hidden="true" style="color:var(--primary);margin-right:0.35rem;"></i>Recruter une Secrétaire Médicale</h2>
            <p class="muted" style="margin-top:0;font-size:0.85rem;">
                Publiez une offre de recrutement pour votre cabinet (visible dans la page <strong>Offres</strong>) et recrutez en 1 clic parmi les candidatures reçues.
            </p>
            <form method="POST" action="index.php?action=doctor_secretary_offer_create" class="form-stack mb-24" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <div class="form-group">
                    <label>Intitulé du poste *</label>
                    <input type="text" name="title" value="Secrétaire Médicale — <?= $e($doctor->getSpecialty()) ?>" required data-validate-minlen="4">
                    <small class="field-error"></small>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label>Contrat</label>
                        <input type="text" name="contract_type" value="CDI Temps Plein">
                    </div>
                    <div class="form-group">
                        <label>Salaire proposé</label>
                        <input type="text" name="salary_range" placeholder="Ex: 900 - 1 200 TND">
                    </div>
                </div>
                <div class="form-group">
                    <label>Description du poste *</label>
                    <textarea name="description" data-validate-type="text" rows="2" placeholder="Accueil patients, gestion agenda, vérification carnets CNAM..." required data-validate-minlen="10"></textarea>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-start;">Publier l'offre de recrutement</button>
            </form>

            <?php if (!empty($secretaryOffers)): ?>
                <h3>Mes offres (<span class="mono"><?= count($secretaryOffers) ?></span>)</h3>
                <ul class="history-list" style="margin-bottom:1.5rem;">
                    <?php foreach ($secretaryOffers as $off): ?>
                        <li class="history-item">
                            <strong><?= $e($off->getTitle()) ?></strong> <?php if ($off->getStatus() === 'closed'): ?><span class="badge badge-warning">Clôturée</span><?php endif; ?><br>
                            <small class="muted"><?= $e($off->getContractType()) ?><?= $off->getSalaryRange() !== '' ? ' &bull; ' . $e($off->getSalaryRange()) : '' ?></small>
                            <div class="action-row mt-16">
                                <a href="index.php?action=offer_edit&id=<?= $off->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
                                <form method="POST" action="index.php?action=offer_delete" class="inline-form" data-confirm="Supprimer cette offre et toutes ses candidatures ?">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="offer_id" value="<?= $off->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <h3>Candidatures reçues (<span class="mono"><?= count($secretaryCandidatures) ?></span>)</h3>
            <?php if (empty($secretaryCandidatures)): ?>
                <p class="muted" style="font-size:0.86rem;">Aucune candidature reçue pour vos offres de secrétariat pour le moment.</p>
            <?php else: ?>
                <ul class="history-list">
                    <?php foreach ($secretaryCandidatures as $cand): ?>
                        <?php
                        $candSt = $cand->getStatus();
                        $candBadge = match ($candSt) {
                            'accepted' => 'badge-success',
                            'rejected' => 'badge-danger',
                            default    => 'badge-warning',
                        };
                        ?>
                        <li class="history-item">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                                <strong><?= $e($cand->getApplicantName()) ?></strong>
                                <span class="badge <?= $candBadge ?>"><?= $e($candSt) ?></span>
                            </div>
                            <small class="muted"><?= $e($cand->getApplicantEmail()) ?> &bull; <span class="mono"><?= $e($cand->getApplicantPhone()) ?></span> &bull; <?= $cand->getExperienceYears() ?> ans d'exp.</small>
                            <p style="margin:0.35rem 0 0.5rem;font-size:0.84rem;"><?= $e($cand->getMotivation()) ?></p>
                            <?php if ($candSt !== 'accepted'): ?>
                                <form method="POST" action="index.php?action=doctor_hire_secretary" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Recruter &amp; Rattacher au cabinet</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
