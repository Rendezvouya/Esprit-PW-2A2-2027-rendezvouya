<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $clinic */
/** @var UserModel[] $doctors */
/** @var ClinicOfferModel[] $offers */
/** @var CandidatureModel[] $candidatures */
$doctors = $doctors ?? [];
$offers = $offers ?? [];
$candidatures = $candidatures ?? [];
$govs = $governorates ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$old = $old ?? [];

$pendingCandCount = 0;
foreach ($candidatures as $c) {
    if ($c->getStatus() === 'pending') $pendingCandCount++;
}

$candStatusMap = [
    'pending'  => ['En attente', 'badge-warning'],
    'accepted' => ['Acceptée', 'badge-success'],
    'rejected' => ['Refusée', 'badge-danger'],
];
?>
<style>
.clinic-banner {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 65%, #fef2f2 100%);
    border: 1px solid var(--border);
    border-top: 4px solid #b91c1c;
    border-radius: var(--radius);
    padding: 1.45rem 1.65rem;
    box-shadow: var(--shadow-card);
    margin-bottom: 1.5rem;
}
.clinic-banner-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1.25rem;
    flex-wrap: wrap;
    margin-bottom: 1.15rem;
}
.clinic-eyebrow {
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
.clinic-banner h1 {
    margin: 0 0 0.25rem;
    font-size: clamp(1.4rem, 2.5vw, 1.85rem);
}
.clinic-banner p {
    margin: 0;
    color: var(--text-muted);
    font-size: 0.92rem;
}
.clinic-kpi-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.95rem;
    padding-top: 1.1rem;
    border-top: 1px solid var(--border);
}
.clinic-kpi {
    background: #ffffff;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 0.9rem 1.05rem;
    display: flex;
    align-items: center;
    gap: 0.85rem;
}
.clinic-kpi-icon {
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
.clinic-kpi-icon--blue  { background: #f0f9ff; color: #0369a1; }
.clinic-kpi-icon--warn  { background: #fffbeb; color: #b45309; }
.clinic-kpi-val {
    font-size: 1.5rem;
    font-weight: 800;
    line-height: 1.1;
    color: var(--text);
}
.clinic-kpi-lbl {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--text-muted);
    margin-top: 0.15rem;
}
.clinic-section-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
    padding-bottom: 0.7rem;
    border-bottom: 1px solid var(--border);
}
.clinic-section-head h2 {
    margin: 0;
    font-size: 1.18rem;
}
.offer-card-item {
    padding: 0.95rem 1rem;
    background: #ffffff;
    border: 1px solid var(--border);
    border-left: 3px solid #b91c1c;
    border-radius: var(--radius-sm);
}
@media (max-width: 820px) {
    .clinic-kpi-grid { grid-template-columns: 1fr; }
    .clinic-banner { padding: 1.15rem; }
}
</style>

<!-- CENTRE D'OPERATIONS CLINIQUE -->
<section class="clinic-banner" aria-labelledby="clinic-space-title">
    <div class="clinic-banner-top">
        <div>
            <span class="clinic-eyebrow"><i class="fa-solid fa-hospital" aria-hidden="true"></i> Centre d'Opérations Établissement</span>
            <h1 id="clinic-space-title"><?= $e($clinic->getFullName() ?: $clinic->getUsername()) ?></h1>
            <p>
                Gouvernorat de <strong><?= $e($clinic->getGovernorate()) ?></strong> &bull;
                Pilotez vos praticiens affiliés, vos offres médicales, vos candidatures et vos établissements.
            </p>
        </div>
        <div class="action-row">
            <a href="index.php?action=my_facilities" class="btn btn-primary btn-sm btn-pill">
                <i class="fa-solid fa-clinic-medical" aria-hidden="true"></i> Gérer mes établissements &amp; gardes
            </a>
            <a href="index.php?action=profile" class="btn btn-outline btn-sm btn-pill">
                <i class="fa-solid fa-gear" aria-hidden="true"></i> Paramètres
            </a>
        </div>
    </div>

    <div class="clinic-kpi-grid">
        <div class="clinic-kpi">
            <div class="clinic-kpi-icon clinic-kpi-icon--blue"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i></div>
            <div>
                <div class="clinic-kpi-val mono"><?= count($doctors) ?></div>
                <div class="clinic-kpi-lbl">Médecins affiliés (<?= $e($clinic->getGovernorate()) ?>)</div>
            </div>
        </div>
        <div class="clinic-kpi">
            <div class="clinic-kpi-icon"><i class="fa-solid fa-briefcase-medical" aria-hidden="true"></i></div>
            <div>
                <div class="clinic-kpi-val mono"><?= count($offers) ?></div>
                <div class="clinic-kpi-lbl">Offres publiées</div>
            </div>
        </div>
        <div class="clinic-kpi">
            <div class="clinic-kpi-icon clinic-kpi-icon--warn"><i class="fa-solid fa-file-signature" aria-hidden="true"></i></div>
            <div>
                <div class="clinic-kpi-val mono"><?= count($candidatures) ?></div>
                <div class="clinic-kpi-lbl">Candidatures reçues <?php if ($pendingCandCount > 0): ?>(<?= $pendingCandCount ?> en attente)<?php endif; ?></div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- 1. CANDIDATURES DE MEDECINS SOUHAITANT REJOINDRE LA CLINIQUE -->
<section class="card mb-24">
    <div class="clinic-section-head">
        <h2><i class="fa-solid fa-inbox" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Candidatures reçues (Médecins &amp; Praticiens)</h2>
        <?php if (!empty($candidatures)): ?>
            <div style="max-width:260px;width:100%;">
                <label for="clinic-cand-filter" class="visually-hidden">Filtrer les candidatures</label>
                <input type="search" id="clinic-cand-filter" data-live-filter="#clinic-cand-tbody" placeholder="Filtrer par candidat, poste...">
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($candidatures)): ?>
        <div class="empty-state">
            <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
            <p class="muted">Aucune candidature reçue pour vos offres pour le moment.</p>
        </div>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Candidatures reçues" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Candidat</th>
                        <th scope="col">Poste demandé</th>
                        <th scope="col">Expérience &amp; Motivation</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Décision</th>
                    </tr>
                </thead>
                <tbody id="clinic-cand-tbody">
                    <?php foreach ($candidatures as $cand): ?>
                        <?php
                        $st = $cand->getStatus();
                        [$stLabel, $badgeClass] = $candStatusMap[$st] ?? [$st, 'badge-warning'];
                        $candSearch = trim($cand->getApplicantName() . ' ' . $cand->getOfferTitle() . ' ' . $stLabel);
                        ?>
                        <tr data-search="<?= $e($candSearch) ?>">
                            <th scope="row">
                                <strong><?= $e($cand->getApplicantName()) ?></strong><br>
                                <small class="muted"><?= $e($cand->getApplicantEmail()) ?> &bull; <span class="mono"><?= $e($cand->getApplicantPhone()) ?></span></small>
                            </th>
                            <td data-label="Poste"><span class="badge badge-info"><?= $e($cand->getOfferTitle()) ?></span></td>
                            <td data-label="Motivation">
                                <strong class="mono"><?= $cand->getExperienceYears() ?> ans</strong> — <?= $e($cand->getMotivation()) ?>
                            </td>
                            <td data-label="Statut"><span class="badge <?= $badgeClass ?>"><?= $e($stLabel) ?></span></td>
                            <td data-label="Décision">
                                <form method="POST" action="index.php?action=clinic_candidature_status" class="inline-form" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                    <select name="status" required style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;" aria-label="Décision candidature">
                                        <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>En attente</option>
                                        <option value="accepted" <?= $st === 'accepted' ? 'selected' : '' ?>>Accepter</option>
                                        <option value="rejected" <?= $st === 'rejected' ? 'selected' : '' ?>>Refuser</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Valider</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- 2. PRATICIENS AFFILIES (MEME GOUVERNORAT) -->
<section class="card mb-24">
    <div class="clinic-section-head">
        <h2><i class="fa-solid fa-user-doctor" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Praticiens affiliés — <?= $e($clinic->getGovernorate()) ?></h2>
        <span class="badge badge-info mono"><?= count($doctors) ?> praticien<?= count($doctors) > 1 ? 's' : '' ?></span>
    </div>
    <?php if (empty($doctors)): ?>
        <p class="muted">Aucun médecin enregistré dans le gouvernorat de <?= $e($clinic->getGovernorate()) ?>.</p>
    <?php else: ?>
        <div tabindex="0" role="region" aria-label="Liste des médecins" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Médecin</th>
                        <th scope="col">Spécialité</th>
                        <th scope="col">Gouvernorat</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Tarif CNOM</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctors as $doc): ?>
                        <tr>
                            <th scope="row">
                                <a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>"><strong><?= $e($doc->getDisplayName()) ?></strong></a>
                            </th>
                            <td data-label="Spécialité"><span class="badge badge-info"><?= $e($doc->getSpecialty() ?: 'Médecine Générale') ?></span></td>
                            <td data-label="Gouvernorat"><?= $e($doc->getGovernorate()) ?></td>
                            <td data-label="Contact"><?= $e($doc->getEmail()) ?><br><small class="muted mono"><?= $e($doc->getPhone()) ?></small></td>
                            <td data-label="Tarif"><strong class="mono" style="color:#b91c1c;"><?= number_format($doc->getConsultationFee(), 0) ?> TND</strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- 3. PUBLIER UNE OFFRE + MES OFFRES -->
<div class="grid-2">
    <section class="card">
        <div class="clinic-section-head">
            <h2><i class="fa-solid fa-plus-circle" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Publier une offre de recrutement</h2>
        </div>
        <?php $isClinicOffer = ($old['form'] ?? '') === 'clinic_offer'; ?>
        <form method="POST" action="index.php?action=clinic_offer_create" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="form" value="clinic_offer">

            <div class="form-group">
                <label for="co_title">Intitulé du poste *</label>
                <input type="text" id="co_title" name="title" placeholder="Ex: Cardiologue Senior" maxlength="150" required data-validate-minlen="4" data-validate-maxlen="150" value="<?= $isClinicOffer ? $e($old['title'] ?? '') : '' ?>">
                <small class="field-error" aria-live="polite"><?= $isClinicOffer ? $e($errors['title'] ?? '') : '' ?></small>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="co_spec">Spécialité *</label>
                    <input type="text" id="co_spec" name="specialty" placeholder="Ex: Cardiologie" maxlength="100" required data-validate-minlen="2" data-validate-maxlen="100" value="<?= $isClinicOffer ? $e($old['specialty'] ?? '') : '' ?>">
                    <small class="field-error" aria-live="polite"><?= $isClinicOffer ? $e($errors['specialty'] ?? '') : '' ?></small>
                </div>
                <div class="form-group">
                    <label for="co_gov">Gouvernorat</label>
                    <select id="co_gov" name="governorate">
                        <?php $selCoGov = $isClinicOffer ? ($old['governorate'] ?? $clinic->getGovernorate()) : $clinic->getGovernorate(); ?>
                        <?php foreach ($govs as $gov): ?>
                            <option value="<?= $e($gov) ?>" <?= $selCoGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error" aria-live="polite"><?= $isClinicOffer ? $e($errors['governorate'] ?? '') : '' ?></small>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="co_contract">Type de contrat</label>
                    <input type="text" id="co_contract" name="contract_type" maxlength="40" data-validate-maxlen="40" value="<?= $isClinicOffer ? $e($old['contract_type'] ?? 'CDI Temps Plein') : 'CDI Temps Plein' ?>">
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <div class="form-group">
                    <label for="co_salary">Rémunération</label>
                    <input type="text" id="co_salary" name="salary_range" maxlength="80" data-validate-maxlen="80" placeholder="Ex: 4 500 - 6 000 TND" value="<?= $isClinicOffer ? $e($old['salary_range'] ?? '') : '' ?>">
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <div class="form-group">
                <label for="co_desc">Description du poste *</label>
                <textarea id="co_desc" name="description" data-validate-type="text" rows="3" maxlength="3000" placeholder="Missions, gardes, plateau technique..." required data-validate-minlen="10" data-validate-maxlen="3000"><?= $isClinicOffer ? $e($old['description'] ?? '') : '' ?></textarea>
                <small class="field-error" aria-live="polite"><?= $isClinicOffer ? $e($errors['description'] ?? '') : '' ?></small>
            </div>

            <button type="submit" class="btn btn-primary">Publier l'offre</button>
        </form>
    </section>

    <section class="card">
        <div class="clinic-section-head">
            <h2><i class="fa-solid fa-list-check" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Mes offres publiées</h2>
            <span class="badge badge-info mono"><?= count($offers) ?></span>
        </div>
        <?php if (empty($offers)): ?>
            <p class="muted">Vous n'avez pas encore publié d'offre.</p>
        <?php else: ?>
            <div class="form-stack">
                <?php foreach ($offers as $off): ?>
                    <article class="offer-card-item">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;flex-wrap:wrap;">
                            <strong><?= $e($off->getTitle()) ?></strong>
                            <span><span class="badge badge-danger"><?= $e($off->getContractType()) ?></span> <?php if ($off->getStatus() === 'closed'): ?><span class="badge badge-warning">Clôturée</span><?php endif; ?></span>
                        </div>
                        <small class="muted"><?= $e($off->getSpecialty()) ?> &bull; <?= $e($off->getGovernorate()) ?></small>
                        <p style="margin:0.45rem 0 0;font-size:0.86rem;"><?= $e($off->getDescription()) ?></p>
                        <div class="action-row mt-16">
                            <a href="index.php?action=offer_edit&id=<?= $off->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
                            <form method="POST" action="index.php?action=offer_delete" class="inline-form" data-confirm="Supprimer cette offre et toutes ses candidatures ?">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="offer_id" value="<?= $off->getId() ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
