<?php
/** Diplômes des médecins (doctor_certificates JOIN users) : création, ou modification avec &edit_cert=ID. */
$editCert = $findEdited($certificates, 'edit_cert');
$dv = (($old['form'] ?? '') === 'admin_cert' ? $old : []) + [
    'doctor_id'        => '',
    'cert_title'       => $editCert['title'] ?? '',
    'cert_institution' => $editCert['institution'] ?? '',
    'cert_year'        => $editCert['year_obtained'] ?? '',
];
$certDoctors = array_filter($doctorList, static fn (UserModel $u): bool => $u->getRole() === 'doctor');
usort($certDoctors, static fn (UserModel $a, UserModel $b): int => strcasecmp($a->getFullName(), $b->getFullName()));
?>
<section class="admin-card mb-20" id="edit">
    <div class="admin-card-header"><h2><?= $editCert === null ? 'Ajouter un diplôme' : 'Modifier le diplôme de ' . $e($editCert['doctor_name']) ?></h2></div>
    <form method="POST" action="index.php?action=<?= $editCert === null ? 'admin_cert_create' : 'admin_cert_update' ?>" enctype="multipart/form-data" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <input type="hidden" name="form" value="admin_cert">
        <?php if ($editCert !== null): ?>
            <input type="hidden" name="certificate_id" value="<?= (int) $editCert['id'] ?>">
        <?php else: ?>
        <div class="form-group">
            <label for="ad_doctor">Médecin *</label>
            <select id="ad_doctor" name="doctor_id" required>
                <option value="">— Choisir un médecin —</option>
                <?php foreach ($certDoctors as $u): ?>
                    <option value="<?= $u->getId() ?>" <?= (int) $dv['doctor_id'] === $u->getId() ? 'selected' : '' ?>><?= $e($u->getDisplayName()) ?> (<?= $e($u->getSpecialty()) ?>)</option>
                <?php endforeach; ?>
            </select>
            <small class="field-error"></small>
        </div>
        <?php endif; ?>
        <div class="form-group">
            <label for="ad_title">Intitulé *</label>
            <input type="text" id="ad_title" name="cert_title" value="<?= $e((string) $dv['cert_title']) ?>" required data-validate-minlen="3" data-validate-maxlen="150">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ad_inst">Établissement</label>
            <input type="text" id="ad_inst" name="cert_institution" value="<?= $e((string) $dv['cert_institution']) ?>" data-validate-maxlen="150">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ad_year">Année</label>
            <input type="text" id="ad_year" name="cert_year" value="<?= $e((string) $dv['cert_year']) ?>" placeholder="2018" inputmode="numeric" maxlength="4" data-validate-type="integer" data-validate-range="1950,<?= date('Y') ?>">
            <small class="field-error" aria-live="polite"></small>
        </div>
        <?php if ($editCert === null): ?>
            <div class="form-group">
                <label for="ad_img">Image (JPG, PNG ou WEBP) *</label>
                <input type="file" id="ad_img" name="cert_image" accept="image/jpeg,image/png,image/webp" required data-validate-type="image">
                <small class="field-error" aria-live="polite"></small>
            </div>
        <?php endif; ?>
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><?= $editCert === null ? 'Ajouter le diplôme' : 'Enregistrer' ?></button>
            <?php if ($editCert !== null): ?><a href="index.php?action=admin_space&tab=certificates" class="btn btn-outline">Annuler</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="admin-card">
    <div class="admin-card-header"><h2>Diplômes des médecins (<?= count($certificates) ?>)</h2></div>
    <?php if (empty($certificates)): ?>
        <p class="muted">Aucun diplôme enregistré pour le moment.</p>
    <?php else: ?>
    <div tabindex="0" role="region" aria-label="Tableau des diplômes" class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th scope="col">Médecin</th>
                    <th scope="col">Diplôme</th>
                    <th scope="col">Année</th>
                    <th scope="col">Image</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($certificates as $cert): ?>
                    <tr>
                        <th scope="row"><?= $e($cert['doctor_name']) ?></th>
                        <td data-label="Diplôme"><?= $e($cert['title']) ?><br><small class="muted"><?= $e($cert['institution']) ?></small></td>
                        <td data-label="Année"><?= $e($cert['year_obtained'] ?: '—') ?></td>
                        <td data-label="Image"><a href="<?= $e($cert['image_path']) ?>" target="_blank" rel="noopener">Voir</a></td>
                        <td data-label="Actions">
                            <a href="index.php?action=admin_space&tab=certificates&edit_cert=<?= (int) $cert['id'] ?>#edit" class="btn btn-outline btn-sm">Modifier</a>
                            <form method="POST" action="index.php?action=admin_cert_delete" class="inline-form" data-confirm="Supprimer définitivement ce diplôme ?">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="certificate_id" value="<?= (int) $cert['id'] ?>">
                                <input type="hidden" name="doctor_id" value="<?= (int) $cert['doctor_id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
