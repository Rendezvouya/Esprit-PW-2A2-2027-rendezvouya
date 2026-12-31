<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$stats = $stats ?? ['total_users' => 0, 'admins' => 0, 'doctors' => 0, 'patients' => 0, 'clinics' => 0, 'appointments' => 0, 'orders' => 0];
/** @var UserModel[] $users */
$users = $users ?? [];
/** @var AppointmentModel[] $appointments */
$appointments = $appointments ?? [];
/** @var ClinicOfferModel[] $offers */
$offers = $offers ?? [];
/** @var CandidatureModel[] $candidatures */
$candidatures = $candidatures ?? [];
/** @var ProductModel[] $products */
$products = $products ?? [];
/** @var array|null $orderPager Page de commandes, voir OrderController::getOrderPage() */
/** @var ProductCategoryModel[] $categories */
$categories = $categories ?? [];
$certificates = $certificates ?? [];
/** Élément à modifier, d'après l'adresse (&edit_rdv=12) ; null pour une création. */
$findEdited = static function (array $items, string $param): mixed {
    $id = (int) ($_GET[$param] ?? 0);
    foreach ($items as $item) {
        if ($id > 0 && $id === (is_array($item) ? (int) $item['id'] : $item->getId())) {
            return $item;
        }
    }
    return null;
};
$govs = $governorates ?? ['Tunis', 'Sfax', 'Sousse', 'Monastir', 'Ariana'];
$activeTab = $activeTab ?? 'users';
$search = $search ?? '';
/** @var UserModel[] $doctorList Tous les médecins, même quand la liste des utilisateurs est filtrée */
$doctorList = $doctorList ?? [];
$roleFilter = $roleFilter ?? '';
$errors = $errors ?? [];
$old = $old ?? [];
$flashSuccess = $flashSuccess ?? '';
?>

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

<!-- KPIs (l'onglet Statistiques a ses propres indicateurs) -->
<?php if ($activeTab !== 'analytics'): ?>
<section class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Utilisateurs</span>
        <strong class="kpi-value"><?= (int) $stats['total_users'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Médecins</span>
        <strong class="kpi-value"><?= (int) $stats['doctors'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Patients &amp; Cliniques</span>
        <strong class="kpi-value"><?= (int) $stats['patients'] + (int) $stats['clinics'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Rendez-vous</span>
        <strong class="kpi-value"><?= (int) $stats['appointments'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Commandes</span>
        <strong class="kpi-value"><?= (int) $stats['orders'] ?></strong>
    </div>
</section>
<?php endif; ?>

<!-- Onglets -->
<div class="admin-tabs">
    <a href="index.php?action=admin_space&tab=analytics" class="admin-tab <?= $activeTab === 'analytics' ? 'active' : '' ?>">Statistiques</a>
    <a href="index.php?action=admin_space&tab=users" class="admin-tab <?= $activeTab === 'users' ? 'active' : '' ?>">Utilisateurs &amp; Rôles</a>
    <a href="index.php?action=admin_space&tab=certificates" class="admin-tab <?= $activeTab === 'certificates' ? 'active' : '' ?>">Diplômes (<?= count($certificates) ?>)</a>
    <a href="index.php?action=admin_space&tab=rdv" class="admin-tab <?= $activeTab === 'rdv' ? 'active' : '' ?>">Rendez-vous (<?= (int) $stats['appointments'] ?>)</a>
    <a href="index.php?action=admin_space&tab=clinics" class="admin-tab <?= $activeTab === 'clinics' ? 'active' : '' ?>">Cliniques &amp; Offres (<?= count($candidatures) ?>)</a>
    <a href="index.php?action=admin_space&tab=store" class="admin-tab <?= $activeTab === 'store' ? 'active' : '' ?>">Produits &amp; Commandes (<?= (int) $stats['orders'] ?>)</a>
</div>

<?php if ($activeTab === 'analytics'): ?>
    <?php require __DIR__ . '/partials/analytics.php'; ?>

<?php elseif ($activeTab === 'users'): ?>
    <?php
    $employers = array_filter($doctorList, static fn (UserModel $u): bool => $u->getRole() === 'doctor');
    usort($employers, static fn (UserModel $a, UserModel $b): int => strcasecmp($a->getFullName(), $b->getFullName()));
    ?>
    <!-- Formulaire Création Utilisateur -->
    <section class="admin-card mb-20">
        <div class="admin-card-header">
            <h2>Ajouter un utilisateur</h2>
        </div>
        <form method="POST" action="index.php?action=admin_user_create" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label>Nom d'utilisateur *</label>
                <input type="text" name="username" placeholder="ex: dr_sami" maxlength="50" required data-validate-type="username" data-validate-maxlen="50">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Nom complet *</label>
                <input type="text" name="full_name" placeholder="Dr. Sami Gharbi" maxlength="120" required data-validate-minlen="3" data-validate-maxlen="120">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" placeholder="sami@rendezvouya.tn" maxlength="120" required data-validate-type="email" data-validate-maxlen="120">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Mot de passe (8+ car.) *</label>
                <input type="password" name="password" maxlength="128" required data-validate-type="password" data-validate-maxlen="128">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Rôle *</label>
                <select name="role">
                    <option value="user">Patient (user)</option>
                    <option value="doctor">Médecin (doctor)</option>
                    <option value="secretary">Secrétaire (secretary)</option>
                    <option value="clinic">Clinique (clinic)</option>
                    <option value="admin">Admin (admin)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Titre (si Médecin)</label>
                <select name="doctor_title">
                    <option value="Dr.">Dr. (Docteur)</option>
                    <option value="Pr.">Pr. (Professeur)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Spécialité (si Médecin)</label>
                <input type="text" name="specialty" maxlength="100" data-validate-maxlen="100" placeholder="Cardiologie, Pédiatrie...">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Gouvernorat</label>
                <select name="governorate">
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tarif (TND)</label>
                <input type="number" name="consultation_fee" step="0.5" min="0" max="5000" data-validate-range="0,5000" value="70">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label for="new_employer">Cabinet (si Secrétaire)</label>
                <select id="new_employer" name="employer_doctor_id">
                    <option value="">— Aucun —</option>
                    <?php foreach ($employers as $doc): ?>
                        <option value="<?= $doc->getId() ?>"><?= $e($doc->getDisplayName()) ?> (<?= $e($doc->getSpecialty()) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Créer l'utilisateur</button>
            </div>
        </form>
    </section>

    <!-- Panneau Modification Utilisateur (masqué par défaut) -->
    <section id="edit-user-panel" class="admin-card mb-20 is-hidden">
        <div class="admin-card-header">
            <h2>Modifier l'utilisateur <span id="edit-user-badge" class="badge badge-info"></span></h2>
            <button type="button" id="close-edit-panel" class="btn btn-outline btn-sm">Fermer</button>
        </div>
        <form method="POST" action="index.php?action=admin_user_update" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="user_id" id="edit_user_id">

            <div class="form-group">
                <label>Nom d'utilisateur *</label>
                <input type="text" id="edit_username" name="username" maxlength="50" required data-validate-type="username" data-validate-maxlen="50">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Nom complet *</label>
                <input type="text" id="edit_full_name" name="full_name" maxlength="120" required data-validate-minlen="3" data-validate-maxlen="120">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" id="edit_email" name="email" maxlength="120" required data-validate-type="email" data-validate-maxlen="120">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Rôle *</label>
                <select id="edit_role" name="role">
                    <option value="user">Patient (user)</option>
                    <option value="doctor">Médecin (doctor)</option>
                    <option value="secretary">Secrétaire (secretary)</option>
                    <option value="clinic">Clinique (clinic)</option>
                    <option value="admin">Admin (admin)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Titre (si Médecin)</label>
                <select id="edit_doctor_title" name="doctor_title">
                    <option value="Dr.">Dr. (Docteur)</option>
                    <option value="Pr.">Pr. (Professeur)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Téléphone</label>
                <input type="text" id="edit_phone" name="phone" inputmode="numeric" maxlength="12" data-validate-type="phone_optional">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Gouvernorat</label>
                <select id="edit_governorate" name="governorate">
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Spécialité</label>
                <input type="text" id="edit_specialty" name="specialty" maxlength="100" data-validate-maxlen="100">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label>Tarif (TND)</label>
                <input type="number" id="edit_fee" name="consultation_fee" step="0.5" min="0" max="5000" data-validate-range="0,5000">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label for="edit_employer">Cabinet (si Secrétaire)</label>
                <select id="edit_employer" name="employer_doctor_id">
                    <option value="">— Aucun —</option>
                    <?php foreach ($employers as $doc): ?>
                        <option value="<?= $doc->getId() ?>"><?= $e($doc->getDisplayName()) ?> (<?= $e($doc->getSpecialty()) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Nouveau mot de passe (optionnel)</label>
                <input type="password" name="new_password" maxlength="128" data-validate-type="password" data-validate-maxlen="128" placeholder="Laisser vide si inchangé">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </section>

    <!-- Liste des Utilisateurs -->
    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Liste des utilisateurs (<?= count($users) ?>)</h2>
            <form method="GET" action="index.php" class="inline-form" style="flex-wrap:wrap;">
                <input type="hidden" name="action" value="admin_space">
                <input type="hidden" name="tab" value="users">
                <input type="text" name="q" value="<?= $e($search) ?>" placeholder="Rechercher..." style="width:200px;">
                <select name="role_filter" style="width:auto;">
                    <option value="">Tous les rôles</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="doctor" <?= $roleFilter === 'doctor' ? 'selected' : '' ?>>Médecin</option>
                    <option value="secretary" <?= $roleFilter === 'secretary' ? 'selected' : '' ?>>Secrétaire</option>
                    <option value="clinic" <?= $roleFilter === 'clinic' ? 'selected' : '' ?>>Clinique</option>
                    <option value="user" <?= $roleFilter === 'user' ? 'selected' : '' ?>>Patient</option>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Filtrer</button>
            </form>
        </div>

        <div tabindex="0" role="region" aria-label="Tableau des utilisateurs" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Utilisateur</th>
                        <th scope="col">Email &amp; Tél</th>
                        <th scope="col">Rôle</th>
                        <th scope="col">Spécialité / Ville</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td data-label="ID">#<?= $u->getId() ?></td>
                            <th scope="row">
                                <a href="index.php?action=user_profile&id=<?= $u->getId() ?>" style="color:inherit;text-decoration:underline;">
                                    <?= $e($u->getDisplayName()) ?>
                                </a><br>
                                <small class="muted">@<?= $e($u->getUsername()) ?></small>
                            </th>
                            <td data-label="Contact"><?= $e($u->getEmail()) ?><br><small class="muted"><?= $e($u->getPhone() ?: '—') ?></small></td>
                            <td data-label="Rôle"><span class="badge badge-info"><?= strtoupper($e($u->getRole())) ?></span></td>
                            <td data-label="Détails">
                                <?= $e($u->getSpecialty() ?: '—') ?><br>
                                <small class="muted"><?= $e($u->getGovernorate()) ?></small>
                            </td>
                            <td data-label="Actions">
                                <div class="inline-form" style="flex-wrap:wrap;">
                                    <button
                                        type="button"
                                        class="btn btn-outline btn-sm js-edit-user"
                                        data-id="<?= $u->getId() ?>"
                                        data-username="<?= $e($u->getUsername()) ?>"
                                        data-fullname="<?= $e($u->getFullName()) ?>"
                                        data-email="<?= $e($u->getEmail()) ?>"
                                        data-role="<?= $e($u->getRole()) ?>"
                                        data-employer="<?= (int) $u->getEmployerDoctorId() ?: '' ?>"
                                        data-doctortitle="<?= $e($u->getDoctorTitle() ?: 'Dr.') ?>"
                                        data-phone="<?= $e($u->getPhone()) ?>"
                                        data-governorate="<?= $e($u->getGovernorate()) ?>"
                                        data-specialty="<?= $e($u->getSpecialty()) ?>"
                                        data-fee="<?= $e((string) $u->getConsultationFee()) ?>"
                                    >
                                        Modifier
                                    </button>
                                    <?php if ($u->getId() !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                                        <form method="POST" action="index.php?action=admin_user_delete" class="inline-form" data-confirm="Supprimer définitivement cet utilisateur ?" data-validate="true" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                            <input type="hidden" name="user_id" value="<?= $u->getId() ?>">
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($activeTab === 'certificates'): ?>
    <?php require __DIR__ . '/partials/admin_certificates.php'; ?>

<?php elseif ($activeTab === 'rdv'): ?>
    <?php
    $editRdv = $findEdited($appointments, 'edit_rdv');
    $oldRdv = ($old['form'] ?? '') === 'admin_rdv' ? $old : ($editRdv === null ? [] : [
        'doctor_id'        => $editRdv->getDoctorId(),
        'appointment_date' => $editRdv->getAppointmentDate(),
        'appointment_time' => $editRdv->getAppointmentTime(),
        'cnam_card_type'   => $editRdv->getCnamCardType(),
        'visit_reason'     => $editRdv->getVisitReason(),
    ]);
    $rdvPatients = array_filter($users, static fn (UserModel $u): bool => $u->getRole() === 'user');
    $rdvDoctors = array_filter($users, static fn (UserModel $u): bool => $u->getRole() === 'doctor');
    usort($rdvDoctors, static fn (UserModel $a, UserModel $b): int => [$a->getSpecialty(), $a->getFullName()] <=> [$b->getSpecialty(), $b->getFullName()]);
    ?>
    <section class="admin-card mb-20" id="edit">
        <div class="admin-card-header">
            <h2><?= $editRdv === null ? 'Créer un rendez-vous' : 'Modifier le rendez-vous ' . $editRdv->getReference() ?></h2>
        </div>
        <form method="POST" action="index.php?action=<?= $editRdv === null ? 'admin_rdv_create' : 'admin_rdv_update' ?>" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="form" value="admin_rdv">
            <div class="form-group">
                <label for="ar_patient">Patient *</label>
                <?php if ($editRdv !== null): ?>
                <input type="hidden" name="appointment_id" value="<?= $editRdv->getId() ?>">
                <input type="text" id="ar_patient" value="<?= $e($editRdv->getPatientName()) ?>" disabled>
                <?php else: ?>
                <select id="ar_patient" name="patient_id" required>
                    <option value="">— Choisir un patient —</option>
                    <?php foreach ($rdvPatients as $u): ?>
                        <option value="<?= $u->getId() ?>" <?= (int) ($oldRdv['patient_id'] ?? 0) === $u->getId() ? 'selected' : '' ?>><?= $e($u->getDisplayName()) ?> (<?= $e($u->getEmail()) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="ar_doctor">Médecin *</label>
                <select id="ar_doctor" name="doctor_id" required>
                    <option value="">— Choisir un médecin —</option>
                    <?php foreach ($rdvDoctors as $u): ?>
                        <option value="<?= $u->getId() ?>" <?= (int) ($oldRdv['doctor_id'] ?? 0) === $u->getId() ? 'selected' : '' ?>><?= $e($u->getSpecialty()) ?> : <?= $e($u->getDisplayName()) ?>, <?= $e($u->getGovernorate()) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="ar_date">Date *</label>
                <input type="date" id="ar_date" name="appointment_date" <?= $editRdv === null ? 'min="' . date('Y-m-d') . '" data-validate-type="future_date"' : '' ?> value="<?= $e($oldRdv['appointment_date'] ?? date('Y-m-d', strtotime('+1 day'))) ?>" required>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label for="ar_card">Carte CNAM</label>
                <select id="ar_card" name="cnam_card_type">
                    <?php foreach (['jaune' => 'Carnet jaune', 'rouge' => 'Carnet rouge', 'apci' => 'APCI', 'none' => 'Sans CNAM'] as $key => $label): ?>
                        <option value="<?= $key ?>" <?= ($oldRdv['cnam_card_type'] ?? 'jaune') === $key ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- Créneaux libres du médecin choisi (slots.js) -->
            <div class="form-group js-slot-picker" style="grid-column: 1 / -1;" data-doctor-id="<?= (int) ($oldRdv['doctor_id'] ?? 0) ?: '' ?>" data-selected-time="<?= $e($oldRdv['appointment_time'] ?? '') ?>"<?php if ($editRdv !== null): ?> data-keep="<?= $editRdv->getDoctorId() ?>|<?= $e($editRdv->getAppointmentDate()) ?>|<?= $e($editRdv->getAppointmentTime()) ?>"<?php endif; ?>>
                <span>Créneau * <span class="badge badge-info js-slot-duration"></span></span>
                <input type="hidden" name="appointment_time" value="" required>
                <div class="slot-grid js-slot-grid" role="group" aria-label="Créneaux horaires"><span class="muted">Choisissez d'abord un médecin.</span></div>
                <small class="field-error"></small>
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label for="ar_reason">Motif *</label>
                <input type="text" id="ar_reason" name="visit_reason" value="<?= $e($oldRdv['visit_reason'] ?? '') ?>" placeholder="Ex: Consultation, bilan, suivi..." required data-validate-minlen="3" data-validate-maxlen="150">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary"><?= $editRdv === null ? 'Créer le rendez-vous' : 'Enregistrer' ?></button>
                <?php if ($editRdv !== null): ?><a href="index.php?action=admin_space&tab=rdv" class="btn btn-outline">Annuler</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Tous les rendez-vous (<?= count($appointments) ?>)</h2>
            <div style="max-width:260px;width:100%;">
                <label for="f-rdv" class="visually-hidden">Filtrer le tableau</label>
                <input type="search" id="f-rdv" data-live-filter="#f-rdv-rows" placeholder="Patient, médecin, date...">
            </div>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des rendez-vous" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Patient</th>
                        <th scope="col">Médecin</th>
                        <th scope="col">Date &amp; Heure</th>
                        <th scope="col">Motif</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody id="f-rdv-rows">
                    <?php foreach ($appointments as $rdv): ?>
                        <tr data-search="<?= $e($rdv->getReference() . ' ' . $rdv->getPatientName() . ' ' . $rdv->getDoctorName() . ' ' . $rdv->getAppointmentDate() . ' ' . $rdv->getVisitReason() . ' ' . $rdv->getStatus()) ?>">
                            <th scope="row"><?= $e($rdv->getPatientName()) ?></th>
                            <td data-label="Médecin"><?= $e($rdv->getDoctorName()) ?><br><small class="muted"><?= $e($rdv->getDoctorSpecialty()) ?></small></td>
                            <td data-label="Date"><?= $e($rdv->getAppointmentDate()) ?> à <?= $e($rdv->getAppointmentTime()) ?></td>
                            <td data-label="Motif"><?= $e($rdv->getVisitReason()) ?></td>
                            <td data-label="Statut"><span class="badge"><?= $e($rdv->getStatus()) ?></span></td>
                            <td data-label="Actions">
                                <div class="inline-form" style="flex-wrap:wrap;">
                                    <form method="POST" action="index.php?action=admin_rdv_status" class="inline-form" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <select name="status" required style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                            <option value="confirmed" <?= $rdv->getStatus() === 'confirmed' ? 'selected' : '' ?>>confirmed</option>
                                            <option value="pending" <?= $rdv->getStatus() === 'pending' ? 'selected' : '' ?>>pending</option>
                                            <option value="completed" <?= $rdv->getStatus() === 'completed' ? 'selected' : '' ?>>completed</option>
                                            <option value="cancelled" <?= $rdv->getStatus() === 'cancelled' ? 'selected' : '' ?>>cancelled</option>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">OK</button>
                                    </form>
                                    <a href="index.php?action=admin_space&tab=rdv&edit_rdv=<?= $rdv->getId() ?>#edit" class="btn btn-outline btn-sm">Modifier</a>
                                    <form method="POST" action="index.php?action=admin_rdv_delete" class="inline-form" data-confirm="Supprimer ce rendez-vous ?" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="appointment_id" value="<?= $rdv->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($activeTab === 'clinics'): ?>
    <section class="admin-card mb-20">
        <div class="admin-card-header">
            <h2>Publier une offre clinique</h2>
        </div>
        <form method="POST" action="index.php?action=admin_offer_create" class="admin-form-grid" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <div class="form-group">
                <label>Nom de la clinique *</label>
                <input type="text" name="clinic_name" required data-validate-minlen="3">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Intitulé du poste *</label>
                <input type="text" name="title" required data-validate-minlen="4">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Spécialité *</label>
                <input type="text" name="specialty" required data-validate-minlen="2">
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <label>Gouvernorat</label>
                <select name="governorate">
                    <?php foreach ($govs as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Contrat</label>
                <input type="text" name="contract_type" value="CDI">
            </div>
            <div class="form-group">
                <label>Salaire</label>
                <input type="text" name="salary_range" placeholder="ex: 4 000 TND">
            </div>
            <div class="form-group" style="grid-column: 1 / -1;">
                <label>Description *</label>
                <textarea name="description" data-validate-type="text" rows="2" required data-validate-minlen="10"></textarea>
                <small class="field-error"></small>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Publier l'offre</button>
            </div>
        </form>
    </section>

    <section class="admin-card mb-20">
        <div class="admin-card-header">
            <h2>Offres publiées (<?= count($offers) ?>)</h2>
            <div style="max-width:260px;width:100%;">
                <label for="f-off" class="visually-hidden">Filtrer le tableau</label>
                <input type="search" id="f-off" data-live-filter="#f-off-rows" placeholder="Poste, clinique...">
            </div>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des offres" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Poste</th>
                        <th scope="col">Publiée par</th>
                        <th scope="col">Contrat</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody id="f-off-rows">
                    <?php foreach ($offers as $off): ?>
                        <tr data-search="<?= $e($off->getTitle() . ' ' . $off->getClinicName() . ' ' . $off->getGovernorate()) ?>">
                            <th scope="row"><?= $e($off->getTitle()) ?><br><small class="muted"><?= $e($off->getSpecialty()) ?></small></th>
                            <td data-label="Publiée par"><?= $e($off->getClinicName()) ?><br><small class="muted"><?= $e($off->getGovernorate()) ?></small></td>
                            <td data-label="Contrat"><?= $e($off->getContractType()) ?></td>
                            <td data-label="Statut"><span class="badge <?= $off->getStatus() === 'open' ? 'badge-success' : 'badge-warning' ?>"><?= $off->getStatus() === 'open' ? 'Ouverte' : 'Clôturée' ?></span></td>
                            <td data-label="Actions">
                                <div class="action-row">
                                    <a href="index.php?action=offer_edit&id=<?= $off->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
                                    <form method="POST" action="index.php?action=offer_delete" class="inline-form" data-confirm="Supprimer cette offre et toutes ses candidatures ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="offer_id" value="<?= $off->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php require __DIR__ . '/partials/admin_candidature_form.php'; ?>

    <section class="admin-card">
        <div class="admin-card-header">
            <h2>Candidatures reçues (<?= count($candidatures) ?>)</h2>
            <div style="max-width:260px;width:100%;">
                <label for="f-cand" class="visually-hidden">Filtrer le tableau</label>
                <input type="search" id="f-cand" data-live-filter="#f-cand-rows" placeholder="Candidat, offre...">
            </div>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des candidatures" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Candidat</th>
                        <th scope="col">Offre &amp; Clinique</th>
                        <th scope="col">Expérience</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Décision</th>
                    </tr>
                </thead>
                <tbody id="f-cand-rows">
                    <?php foreach ($candidatures as $cand): ?>
                        <tr data-search="<?= $e($cand->getApplicantName() . ' ' . $cand->getApplicantEmail() . ' ' . $cand->getOfferTitle() . ' ' . $cand->getStatus()) ?>">
                            <th scope="row"><?= $e($cand->getApplicantName()) ?><br><small class="muted"><?= $e($cand->getApplicantEmail()) ?></small></th>
                            <td data-label="Offre"><?= $e($cand->getOfferTitle()) ?><br><small class="muted"><?= $e($cand->getClinicName()) ?></small></td>
                            <td data-label="Expérience"><?= $cand->getExperienceYears() ?> ans</td>
                            <td data-label="Statut"><span class="badge"><?= $e($cand->getStatus()) ?></span></td>
                            <td data-label="Décision">
                                <form method="POST" action="index.php?action=admin_candidature_status" class="inline-form" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                    <select name="status" required style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                        <option value="pending" <?= $cand->getStatus() === 'pending' ? 'selected' : '' ?>>pending</option>
                                        <option value="accepted" <?= $cand->getStatus() === 'accepted' ? 'selected' : '' ?>>accepted</option>
                                        <option value="rejected" <?= $cand->getStatus() === 'rejected' ? 'selected' : '' ?>>rejected</option>
                                    </select>
                                    <button type="submit" class="btn btn-outline btn-sm">Valider</button>
                                </form>
                                <a href="index.php?action=admin_space&tab=clinics&edit_cand=<?= $cand->getId() ?>#edit" class="btn btn-outline btn-sm">Modifier</a>
                                <form method="POST" action="index.php?action=candidature_delete" class="inline-form" data-confirm="Supprimer définitivement cette candidature ?">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="candidature_id" value="<?= $cand->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

<?php elseif ($activeTab === 'store'): ?>
    <?php
    $lowStock = array_filter($products, static fn (ProductModel $p): bool => $p->isLowStock());
    usort($lowStock, static fn (ProductModel $a, ProductModel $b): int => $a->getStock() <=> $b->getStock());
    ?>
    <?php if ($lowStock !== []): ?>
        <div class="alert alert-warning" role="status">
            <strong><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Stock faible : <?= count($lowStock) ?> produit(s) à réapprovisionner</strong>
            <ul style="margin:0.4rem 0 0;padding-left:1.2rem;">
                <?php foreach (array_slice($lowStock, 0, 10) as $prod): ?>
                    <li><a href="index.php?action=admin_space&amp;tab=store&amp;edit_product=<?= $prod->getId() ?>#edit"><?= $e($prod->getName()) ?></a> : <?= $prod->getStock() === 0 ? 'épuisé' : $prod->getStock() . ' en stock' ?></li>
                <?php endforeach; ?>
                <?php if (count($lowStock) > 10): ?><li>et <?= count($lowStock) - 10 ?> autre(s)</li><?php endif; ?>
            </ul>
        </div>
    <?php endif; ?>
    <div class="grid-2 mb-20">
        <section class="admin-card">
            <div class="admin-card-header"><h2>Nouvelle catégorie</h2></div>
            <?php $oldCategory = ($old['form'] ?? '') === 'admin_category' ? $old : []; ?>
            <form method="POST" action="index.php?action=admin_category_create" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <input type="hidden" name="form" value="admin_category">
                <div class="form-group">
                    <label for="ac_name">Nom de la catégorie *</label>
                    <input type="text" id="ac_name" name="name" value="<?= $e($oldCategory['name'] ?? '') ?>" required data-validate-type="label" data-validate-minlen="3" data-validate-maxlen="100">
                    <small class="field-error"></small>
                </div>
                <div class="form-group">
                    <label for="ac_desc">Description</label>
                    <input type="text" id="ac_desc" name="description" value="<?= $e($oldCategory['description'] ?? '') ?>" data-validate-type="text" data-validate-maxlen="255">
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter la catégorie</button>
            </form>
        </section>

        <?php require __DIR__ . '/partials/admin_product_form.php'; ?>
    </div>

    <section class="admin-card mb-20">
        <div class="admin-card-header"><h2>Catégories (<?= count($categories) ?>)</h2></div>
        <div tabindex="0" role="region" aria-label="Tableau des catégories" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Nom et description</th>
                        <th scope="col">Produits</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td data-label="Catégorie">
                                <form method="POST" action="index.php?action=admin_category_update" class="inline-form" style="flex-wrap:wrap;align-items:flex-start;width:100%;" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="category_id" value="<?= $cat->getId() ?>">
                                    <div class="form-group" style="flex:1 1 180px;margin:0;">
                                        <input type="text" name="name" value="<?= $e($cat->getName()) ?>" required data-validate-type="label" data-validate-minlen="3" data-validate-maxlen="100" aria-label="Nom de la catégorie">
                                        <small class="field-error"></small>
                                    </div>
                                    <div class="form-group" style="flex:2 1 260px;margin:0;">
                                        <input type="text" name="description" value="<?= $e($cat->getDescription()) ?>" data-validate-type="text" data-validate-maxlen="255" aria-label="Description de la catégorie">
                                        <small class="field-error"></small>
                                    </div>
                                    <button type="submit" class="btn btn-outline btn-sm">Modifier</button>
                                </form>
                            </td>
                            <td data-label="Produits"><?= $cat->getProductCount() ?></td>
                            <td data-label="Action">
                                <?php if ($cat->getProductCount() === 0): ?>
                                    <form method="POST" action="index.php?action=admin_category_delete" class="inline-form" data-confirm="Supprimer cette catégorie ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="category_id" value="<?= $cat->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                <?php else: ?>
                                    <small class="muted">Contient des produits</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="admin-card mb-20" id="produits">
        <div class="admin-card-header"><h2>Catalogue Produits (<?= $productPager['total'] ?>)</h2>
            <form method="GET" action="index.php#produits" role="search" class="inline-form">
                <input type="hidden" name="action" value="admin_space">
                <input type="hidden" name="tab" value="store">
                <label for="f-prod" class="visually-hidden">Rechercher un produit</label>
                <input type="search" id="f-prod" name="product_q" value="<?= $e($productSearch) ?>" maxlength="100" placeholder="Produit ou SKU">
                <button type="submit" class="btn btn-outline btn-sm">Rechercher</button>
            </form>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des produits" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Photo</th>
                        <th scope="col">Produit</th>
                        <th scope="col">Catégorie</th>
                        <th scope="col">Prix</th>
                        <th scope="col">Stock</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($productPager['products'] === []): ?>
                        <tr><td colspan="6" class="muted">Aucun produit trouvé.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($productPager['products'] as $prod): ?>
                        <tr>
                            <td data-label="Photo"><?php if ($prod->getImage() !== ''): ?><img src="<?= $e($prod->getImage()) ?>" alt="" width="48" height="48" loading="lazy" style="object-fit:contain;background:#fff;"><?php else: ?><span class="muted">Aucune</span><?php endif; ?></td>
                            <th scope="row"><?= $e($prod->getName()) ?><br><small class="muted"><?= $e($prod->getSku()) ?></small></th>
                            <td data-label="Catégorie"><?= $e($prod->getCategoryName()) ?></td>
                            <td data-label="Prix"><?= number_format($prod->getPriceTnd(), 2) ?> TND</td>
                            <td data-label="Stock"><?php if ($prod->isLowStock()): ?><span class="badge <?= $prod->getStock() === 0 ? 'badge-danger' : 'badge-warning' ?>"><?= $prod->getStock() === 0 ? 'Épuisé' : $prod->getStock() . ' : faible' ?></span><?php else: ?><?= $prod->getStock() ?><?php endif; ?></td>
                            <td data-label="Action">
                                <a href="index.php?action=admin_space&tab=store&edit_product=<?= $prod->getId() ?>#edit" class="btn btn-outline btn-sm">Modifier</a>
                                <form method="POST" action="index.php?action=admin_product_delete" class="inline-form" data-confirm="Supprimer ce produit ?" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="product_id" value="<?= $prod->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $pager = $productPager;
        $pagerUrl = static fn (int $page): string => 'index.php?' . http_build_query(
            ['action' => 'admin_space', 'tab' => 'store'] + array_filter(['product_q' => $productSearch]) + ['product_page' => $page]
        ) . '#produits';
        require __DIR__ . '/includes/pager.php';
        ?>
    </section>

    <?php require __DIR__ . '/partials/admin_order_form.php'; ?>

    <section class="admin-card" id="commandes">
        <div class="admin-card-header"><h2>Commandes clients (<?= $orderPager['total'] ?>)</h2>
            <form method="GET" action="index.php#commandes" role="search" style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <input type="hidden" name="action" value="admin_space">
                <input type="hidden" name="tab" value="store">
                <input type="search" name="order_q" value="<?= $e($orderSearch) ?>" maxlength="100" placeholder="CMD-000042, client, téléphone, article..." aria-label="Rechercher une commande" style="width:auto;flex:1 1 220px;">
                <select name="order_status" aria-label="Statut" style="width:auto;">
                    <option value="">Tous les statuts</option>
                    <?php foreach (FrontController::ORDER_STATUSES as $value => [$label]): ?>
                        <option value="<?= $value ?>" <?= $orderStatus === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Rechercher</button>
            </form>
        </div>
        <div tabindex="0" role="region" aria-label="Tableau des commandes" class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Client</th>
                        <th scope="col">Articles</th>
                        <th scope="col">Total</th>
                        <th scope="col">Statut</th>
                        <th scope="col">Mettre à jour</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orderPager['orders'] === []): ?>
                        <tr><td colspan="5" class="muted">Aucune commande trouvée.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($orderPager['orders'] as $ord): ?>
                        <tr>
                            <th scope="row"><?= $e($ord->getCustomerName()) ?><br><small class="muted"><?= $e($ord->getGovernorate()) ?></small><br><a href="index.php?action=order_receipt&id=<?= $ord->getId() ?>" class="mono"><?= $ord->getReference() ?></a></th>
                            <td data-label="Articles"><?= $e($ord->getItemsSummary()) ?></td>
                            <td data-label="Total"><strong><?= FrontController::formatTnd($ord->getTotalTnd()) ?></strong></td>
                            <td data-label="Statut">
                                <?php [$orderLabel, $orderClass] = FrontController::ORDER_STATUSES[$ord->getStatus()]; ?>
                                <span class="badge <?= $orderClass ?>"><?= $e($orderLabel) ?></span>
                                <br><small class="muted"><?= $e(FrontController::getPaymentLabel($ord->getPaymentMethod())) ?></small>
                                <?php if ($ord->needsRefund()): ?><br><small><strong>À rembourser</strong></small><?php endif; ?>
                                <?php if ($ord->getStatus() === 'pending' && $ord->getExpiresAt() !== ''): ?><br><small class="muted">jusqu'au <?= date('d/m à H:i', strtotime($ord->getExpiresAt())) ?></small><?php endif; ?>
                                <?php if ($ord->isExpired()): ?><br><small class="muted">délai dépassé</small><?php endif; ?>
                            </td>
                            <td data-label="Action">
                                <?php if ($ord->getPaymentMethod() === 'pickup' && $ord->getStatus() === 'pending'): ?>
                                    <form method="POST" action="index.php?action=admin_order_pickup" class="inline-form" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                        <input type="text" name="pickup_code" required inputmode="numeric" autocomplete="off" maxlength="7" placeholder="Code client" aria-label="Code de retrait, <?= $ord->getReference() ?>" style="width:7.5rem;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                        <button type="submit" class="btn btn-primary btn-sm">Remis et payé</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($ord->nextStatuses() !== []): ?>
                                    <form method="POST" action="index.php?action=admin_order_status" class="inline-form" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                        <select name="status" required aria-label="Nouveau statut, <?= $ord->getReference() ?>" style="width:auto;padding:0.3rem 0.5rem;font-size:0.82rem;">
                                            <option value="">Passer à…</option>
                                            <?php foreach ($ord->nextStatuses() as $next): ?>
                                                <option value="<?= $next ?>"><?= $e(FrontController::ORDER_STATUSES[$next][0]) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-outline btn-sm">OK</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($ord->isRecipientEditable()): ?>
                                    <a href="index.php?action=admin_space&tab=store&edit_order=<?= $ord->getId() ?>#edit" class="btn btn-outline btn-sm">Modifier</a>
                                <?php endif; ?>
                                <?php if ($ord->getStatus() === 'cancelled' && !$ord->needsRefund()): ?>
                                    <form method="POST" action="index.php?action=admin_order_delete" class="inline-form" data-confirm="Supprimer définitivement cette commande ?">
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $pager = $orderPager;
        $pagerNoun = 'commandes';
        $pagerUrl = static fn (int $page): string => 'index.php?' . http_build_query(
            ['action' => 'admin_space', 'tab' => 'store'] + array_filter(['order_q' => $orderSearch, 'order_status' => $orderStatus]) + ['order_page' => $page]
        ) . '#commandes';
        require __DIR__ . '/includes/pager.php';
        ?>
    </section>
<?php endif; ?>
