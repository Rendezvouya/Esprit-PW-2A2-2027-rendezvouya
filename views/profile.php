<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $user */
$govs = $governorates ?? [];
$specs = $specialties ?? [];
$titles = $doctorTitles ?? ['Dr.', 'Pr.'];
$cnamList = $cnamModes ?? ['Conventionné CNAM', 'Tiers Payant CNAM', 'Remboursement Direct', 'Non conventionné'];
$certificates = $certificates ?? [];
$tariffInfo = $tariffInfo ?? AuthController::getRegulatedConsultationFee($user->getSpecialty());
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$old = $old ?? [];

$roleLabel = match ($user->getRole()) {
    'doctor'    => 'Médecin',
    'secretary' => 'Secrétaire médicale',
    'clinic'    => 'Clinique',
    'admin'     => 'Administrateur',
    default     => 'Patient',
};
// Lu sur le hash réel du compte : password_hash() utilise bcrypt par défaut
$passwordAlgo = password_get_info($user->getPassword())['algoName'] ?: 'bcrypt';
$sessionMin = (int) ($sessionMinutes ?? 30);
?>
<style>
.profile-banner {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 65%, #fef2f2 100%);
    border: 1px solid var(--border);
    border-top: 4px solid #b91c1c;
    border-radius: var(--radius);
    padding: 1.35rem 1.6rem;
    box-shadow: var(--shadow-card);
    margin-bottom: 1.5rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    flex-wrap: wrap;
}
.profile-banner-id {
    display: flex;
    align-items: center;
    gap: 1rem;
}
.profile-banner-avatar {
    width: 64px;
    height: 64px;
    border-radius: 50%;
    object-fit: cover;
    background: linear-gradient(135deg, #b91c1c, #dc2626);
    color: #ffffff;
    display: grid;
    place-items: center;
    font-size: 1.55rem;
    font-weight: 800;
    border: 3px solid #fecaca;
    flex-shrink: 0;
}
.profile-banner h1 {
    margin: 0 0 0.2rem;
    font-size: clamp(1.35rem, 2.3vw, 1.75rem);
}
.profile-banner p {
    margin: 0;
    color: var(--text-muted);
    font-size: 0.9rem;
}
.profile-hub-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.65fr) minmax(300px, 0.95fr);
    gap: 1.5rem;
    align-items: start;
}
.profile-right-rail {
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
    position: sticky;
    top: 5.5rem;
}
.inpdp-card {
    background: #ffffff;
    border: 1px solid #fecaca;
    border-top: 4px solid #b91c1c;
    border-radius: var(--radius);
    padding: 1.3rem 1.35rem;
    box-shadow: var(--shadow-card);
}
.inpdp-card h2 {
    margin: 0 0 0.35rem;
    font-size: 1.1rem;
    display: flex;
    align-items: center;
    gap: 0.45rem;
}
.inpdp-card h2 i {
    color: #b91c1c;
}
.inpdp-sub {
    margin: 0 0 1rem;
    font-size: 0.83rem;
    color: var(--text-muted);
}
.sec-badge-list {
    list-style: none;
    margin: 0 0 1.1rem;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.55rem;
}
.sec-badge-list li {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.6rem;
    padding: 0.55rem 0.7rem;
    background: #f8fafc;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 0.83rem;
}
.sec-badge-list li span.sec-label {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-weight: 600;
    color: var(--text);
}
.sec-badge-list li span.sec-label i {
    color: #15803d;
    width: 1rem;
    text-align: center;
}
.inpdp-links {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    padding-top: 0.9rem;
    border-top: 1px solid var(--border);
}
.identity-dl {
    margin: 0.85rem 0 0;
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 0.45rem 0.9rem;
    font-size: 0.85rem;
}
.identity-dl dt {
    color: var(--text-muted);
    font-weight: 600;
}
.identity-dl dd {
    margin: 0;
    color: var(--text);
    text-align: right;
    overflow-wrap: anywhere;
}
@media (max-width: 960px) {
    .profile-hub-grid {
        grid-template-columns: 1fr;
    }
    .profile-right-rail {
        position: static;
    }
}
</style>

<!-- EN-TETE CENTRE COMPTE & CONFIDENTIALITE -->
<section class="profile-banner" aria-labelledby="profile-hub-title">
    <div class="profile-banner-id">
        <?php if ($user->getAvatarPath() !== ''): ?>
            <img src="<?= $e($user->getAvatarPath()) ?>" alt="Photo de profil" class="profile-banner-avatar">
        <?php else: ?>
            <div class="profile-banner-avatar" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr($user->getFullName() ?: $user->getUsername(), 0, 1))) ?></div>
        <?php endif; ?>
        <div>
            <h1 id="profile-hub-title"><bdi><?= $e($user->getDisplayName()) ?></bdi></h1>
            <p>
                <span class="badge badge-danger"><?= $e($roleLabel) ?></span>
                &bull; <?= $e($user->getGovernorate()) ?>
                &bull; Membre depuis <?= $e(FrontController::formatDateFr($user->getCreatedAt())) ?>
            </p>
        </div>
    </div>
    <div class="action-row">
        <?php if ($user->getRole() === 'doctor'): ?>
            <a href="index.php?action=doctor_profile&id=<?= $user->getId() ?>" class="btn btn-outline btn-sm btn-pill">
                <i class="fa-solid fa-id-card" aria-hidden="true"></i> Voir mon profil public
            </a>
        <?php endif; ?>
        <a href="index.php?action=medical_passport" class="btn btn-primary btn-sm btn-pill">
            <i class="fa-solid fa-kit-medical" aria-hidden="true"></i> Ma Carte Santé ICE
        </a>
    </div>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<div class="profile-hub-grid">
    <!-- COLONNE GAUCHE : IDENTITE & FORMULAIRE D'EDITION -->
    <div class="profile-left-main">
        <section class="card mb-24">
            <div class="section-title" style="margin-bottom:1rem;padding-bottom:0.7rem;border-bottom:1px solid var(--border);">
                <h2 style="margin:0;"><i class="fa-solid fa-user-pen" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Identité &amp; Coordonnées du compte</h2>
                <span class="badge badge-info">Validation sécurisée</span>
            </div>
            <?php $isProf = ($old['form'] ?? '') === 'update_profile'; ?>
            <form method="POST" action="index.php?action=update_profile" enctype="multipart/form-data" class="form-stack" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <input type="hidden" name="form" value="update_profile">

                <?php if ($user->getRole() === 'doctor'): ?>
                    <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
                        <div class="form-group" style="flex:1;min-width:220px;">
                            <label for="prof_avatar">Photo de profil (optionnel — JPG, PNG, WEBP, max 2 Mo)</label>
                            <input type="file" id="prof_avatar" name="avatar" accept="image/jpeg,image/png,image/webp" data-validate-type="image">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="prof_title">Titre professionnel (Dr. / Pr.) *</label>
                            <?php $selTitle = $isProf ? ($old['doctor_title'] ?? ($user->getDoctorTitle() ?: 'Dr.')) : ($user->getDoctorTitle() ?: 'Dr.'); ?>
                            <select id="prof_title" name="doctor_title" required>
                                <?php foreach ($titles as $t): ?>
                                    <option value="<?= $e($t) ?>" <?= $selTitle === $t ? 'selected' : '' ?>>
                                        <?= $t === 'Pr.' ? 'Pr. (Professeur)' : 'Dr. (Docteur)' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="field-error" aria-live="polite"></small>
                        </div>

                        <div class="form-group">
                            <label for="prof_spec">Spécialité *</label>
                            <select id="prof_spec" name="specialty" required>
                                <option value="">— Choisir une spécialité —</option>
                                <?php
                                $currentSpec = $isProf ? ($old['specialty'] ?? $user->getSpecialty()) : $user->getSpecialty();
                                if ($currentSpec !== '' && !in_array($currentSpec, $specs, true)) {
                                    $specs[] = $currentSpec;
                                }
                                foreach ($specs as $sp):
                                ?>
                                    <option value="<?= $e($sp) ?>" <?= $currentSpec === $sp ? 'selected' : '' ?>><?= $e($sp) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="tariff-info-box">
                        <strong><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Tarif officiel réglementé (CNOM Tunisie) :</strong>
                        <strong class="mono"><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong>
                        (Catégorie <?= $e($tariffInfo['category']) ?> — Code <code><?= $e($tariffInfo['code']) ?></code>, grille <?= $e($tariffInfo['range']) ?>).
                        <span class="muted">Ce tarif est fixé par l'État et s'adapte automatiquement à votre spécialité.</span>
                    </div>
                <?php endif; ?>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="prof_fullname"><?= $user->getRole() === 'clinic' ? 'Nom de la clinique *' : 'Nom complet *' ?></label>
                        <input type="text" id="prof_fullname" name="full_name" value="<?= $isProf ? $e($old['full_name'] ?? $user->getFullName()) : $e($user->getFullName()) ?>" maxlength="120" required <?= $user->getRole() === 'clinic' ? 'data-validate-type="label"' : 'data-validate-type="name"' ?> data-validate-minlen="3" data-validate-maxlen="120">
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="prof_phone">Téléphone (8 chiffres)</label>
                        <input type="tel" id="prof_phone" name="phone" value="<?= $isProf ? $e($old['phone'] ?? $user->getPhone()) : $e($user->getPhone()) ?>" placeholder="22345678" inputmode="numeric" maxlength="12" data-validate-type="phone_optional">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="prof_email">Adresse Email *</label>
                        <input type="email" id="prof_email" name="email" value="<?= $isProf ? $e($old['email'] ?? $user->getEmail()) : $e($user->getEmail()) ?>" maxlength="120" required data-validate-type="email" data-validate-maxlen="120">
                        <small class="field-error" aria-live="polite"></small>
                    </div>

                    <div class="form-group">
                        <label for="prof_gov">Gouvernorat *</label>
                        <select id="prof_gov" name="governorate" required>
                            <?php $selProfGov = $isProf ? ($old['governorate'] ?? $user->getGovernorate()) : $user->getGovernorate(); ?>
                            <?php foreach ($govs as $gov): ?>
                                <option value="<?= $e($gov) ?>" <?= $selProfGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                </div>

                <?php if ($user->getRole() === 'doctor'): ?>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="prof_cnam">Convention CNAM</label>
                            <?php $selCnam = $isProf ? ($old['cnam_mode'] ?? $user->getCnamMode()) : $user->getCnamMode(); ?>
                            <select id="prof_cnam" name="cnam_mode">
                                <?php foreach ($cnamList as $cm): ?>
                                    <option value="<?= $e($cm) ?>" <?= $selCnam === $cm ? 'selected' : '' ?>><?= $e($cm) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="prof_address">Adresse du cabinet (optionnel)</label>
                            <input type="text" id="prof_address" name="address" value="<?= $isProf ? $e($old['address'] ?? $user->getAddress()) : $e($user->getAddress()) ?>" placeholder="Ex: Centre Urbain Nord, Tunis" maxlength="255" data-validate-maxlen="255">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="prof_lat">Latitude GPS (optionnel pour la carte)</label>
                            <input type="text" id="prof_lat" name="latitude" value="<?= $isProf ? $e($old['latitude'] ?? ($user->getLatitude() !== null ? (string) $user->getLatitude() : '')) : $e($user->getLatitude() !== null ? (string) $user->getLatitude() : '') ?>" placeholder="36.846500" data-validate-range="-90,90" data-validate-pair="prof_lng">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label for="prof_lng">Longitude GPS (optionnel pour la carte)</label>
                            <div style="display:flex;gap:0.5rem;">
                                <input type="text" id="prof_lng" name="longitude" value="<?= $isProf ? $e($old['longitude'] ?? ($user->getLongitude() !== null ? (string) $user->getLongitude() : '')) : $e($user->getLongitude() !== null ? (string) $user->getLongitude() : '') ?>" placeholder="10.197200" data-validate-range="-180,180" data-validate-pair="prof_lat">
                                <button type="button" id="btn-use-my-coords" class="btn btn-outline btn-sm" style="white-space:nowrap;">
                                    <i class="fa-solid fa-location-crosshairs" aria-hidden="true"></i> Ma position
                                </button>
                            </div>
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="prof_bio">À propos / Parcours professionnel (optionnel)</label>
                        <textarea id="prof_bio" name="bio" rows="3" maxlength="1500" data-validate-maxlen="1500" placeholder="Présentez votre parcours, vos spécialisations, votre expérience hospitalière..."><?= $isProf ? $e($old['bio'] ?? $user->getBio()) : $e($user->getBio()) ?></textarea>
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                <?php endif; ?>

                <hr style="border:none;border-top:1px solid var(--border, #e2e8f0);margin:0.5rem 0;">
                <h3 style="margin:0;"><i class="fa-solid fa-key" aria-hidden="true" style="color:var(--primary);margin-right:0.35rem;"></i>Changer le mot de passe (optionnel)</h3>
                <p class="muted" style="margin:0;font-size:0.85rem;">Laissez ces champs vides si vous ne souhaitez pas modifier votre mot de passe.</p>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="prof_current_pw">Mot de passe actuel</label>
                        <input type="password" id="prof_current_pw" name="current_password" autocomplete="current-password" data-validate-required-with="prof_new_pw">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group">
                        <label for="prof_new_pw">Nouveau mot de passe (min. 8 car.)</label>
                        <input type="password" id="prof_new_pw" name="new_password" autocomplete="new-password" data-validate-type="password">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                </div>

                <div class="form-group">
                    <label for="prof_new_pw_confirm">Confirmer le nouveau mot de passe</label>
                    <input type="password" id="prof_new_pw_confirm" name="new_password_confirm" autocomplete="new-password" data-validate-match="prof_new_pw">
                    <small class="field-error" aria-live="polite"></small>
                </div>

                <div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Enregistrer les modifications
                    </button>
                </div>
            </form>
        </section>

        <?php if ($user->getRole() === 'doctor'): ?>
            <section class="card mb-24">
                <h2><i class="fa-solid fa-sliders" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Mes services dans l'annuaire</h2>
                <p class="muted">Les patients filtrent les médecins selon ces services.</p>
                <form method="POST" action="index.php?action=update_services" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <div class="toggle-row mb-16">
                        <label class="toggle"><input type="checkbox" name="teleconsultation" value="1" <?= $services?->isTeleconsultation() ? 'checked' : '' ?>> Téléconsultation</label>
                        <label class="toggle"><input type="checkbox" name="home_visit" value="1" <?= $services?->isHomeVisit() ? 'checked' : '' ?>> Visite à domicile</label>
                        <label class="toggle"><input type="checkbox" name="open_24_7" value="1" <?= $services?->isOpen247() ? 'checked' : '' ?>> Disponible 24h/24</label>
                    </div>
                    <button type="submit" class="btn btn-primary">Enregistrer mes services</button>
                </form>
            </section>

            <section class="card">
                <h2><i class="fa-solid fa-award" aria-hidden="true" style="color:var(--primary);margin-right:0.4rem;"></i>Mes Diplômes &amp; Certificats (Optionnel)</h2>
                <p class="muted" style="margin-top:0;">Ajoutez des photos de vos diplômes ou certifications pour enrichir votre profil public.</p>

                <?php $isCert = ($old['form'] ?? '') === 'add_cert'; ?>
                <form method="POST" action="index.php?action=add_certificate" enctype="multipart/form-data" class="form-stack mb-24" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                    <input type="hidden" name="form" value="add_cert">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="cert_title">Intitulé du diplôme / certificat *</label>
                            <input type="text" id="cert_title" name="cert_title" value="<?= $isCert ? $e($old['cert_title'] ?? '') : '' ?>" placeholder="Ex: Doctorat d'État en Médecine" maxlength="150" required data-validate-minlen="3" data-validate-maxlen="150">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label for="cert_inst">Université / Organisme</label>
                            <input type="text" id="cert_inst" name="cert_institution" value="<?= $isCert ? $e($old['cert_institution'] ?? '') : '' ?>" placeholder="Ex: Faculté de Médecine de Tunis" maxlength="150" data-validate-maxlen="150">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="cert_year">Année d'obtention</label>
                            <input type="text" id="cert_year" name="cert_year" value="<?= $isCert ? $e($old['cert_year'] ?? '') : '' ?>" placeholder="Ex: 2019" inputmode="numeric" maxlength="4" data-validate-type="integer" data-validate-range="1950,<?= date('Y') ?>">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                        <div class="form-group">
                            <label for="cert_img">Image du certificat (JPG, PNG, WEBP, max 2 Mo) *</label>
                            <input type="file" id="cert_img" name="cert_image" accept="image/jpeg,image/png,image/webp" required data-validate-type="image">
                            <small class="field-error" aria-live="polite"></small>
                        </div>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-upload" aria-hidden="true"></i> Ajouter ce certificat
                        </button>
                    </div>
                </form>

                <?php if (empty($certificates)): ?>
                    <p class="muted">Aucun certificat ajouté pour le moment.</p>
                <?php else: ?>
                    <div class="cert-grid">
                        <?php foreach ($certificates as $cert): ?>
                            <article class="cert-card">
                                <a href="<?= $e($cert['image_path']) ?>" target="_blank" rel="noopener">
                                    <img src="<?= $e($cert['image_path']) ?>" alt="<?= $e($cert['title']) ?>" class="cert-thumb">
                                </a>
                                <div class="cert-body">
                                    <strong><?= $e($cert['title']) ?></strong>
                                    <?php if (!empty($cert['institution'])): ?>
                                        <small class="muted"><?= $e($cert['institution']) ?></small>
                                    <?php endif; ?>
                                    <?php if (!empty($cert['year_obtained'])): ?>
                                        <span class="badge mono" style="align-self:flex-start;"><?= $e($cert['year_obtained']) ?></span>
                                    <?php endif; ?>
                                    <form method="POST" action="index.php?action=delete_certificate" class="mt-16" data-confirm="Supprimer ce certificat ?" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                        <input type="hidden" name="certificate_id" value="<?= (int) $cert['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>

    <!-- COLONNE DROITE : SECURITE & CONFORMITE INPDP + RESUME IDENTITE -->
    <aside class="profile-right-rail" aria-label="Sécurité, conformité INPDP et résumé du compte">
        <section class="inpdp-card">
            <h2><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Sécurité &amp; Conformité INPDP</h2>
            <p class="inpdp-sub">Protections actives sur votre session Rendezvouya et conformité tunisienne aux données de santé.</p>

            <ul class="sec-badge-list">
                <li>
                    <span class="sec-label"><i class="fa-solid fa-lock" aria-hidden="true"></i> Mot de passe</span>
                    <span class="badge badge-success mono">Mot de passe <?= $e($passwordAlgo) ?></span>
                </li>
                <li>
                    <span class="sec-label"><i class="fa-solid fa-cookie-bite" aria-hidden="true"></i> Cookie de session</span>
                    <span class="badge badge-success">HttpOnly + SameSite=Lax</span>
                </li>
                <li>
                    <span class="sec-label"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Protection formulaires</span>
                    <span class="badge badge-success">Protection CSRF active</span>
                </li>
                <li>
                    <span class="sec-label"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> Expiration auto</span>
                    <span class="badge badge-success mono">Session <?= $sessionMin ?> min</span>
                </li>
                <li>
                    <span class="sec-label"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Données personnelles</span>
                    <span class="badge badge-danger">INPDP Loi 2004-63</span>
                </li>
            </ul>

            <div class="inpdp-links">
                <a href="index.php?action=medical_passport" class="btn btn-primary btn-sm btn-block">
                    <i class="fa-solid fa-id-card-clip" aria-hidden="true"></i> Ma Carte Santé d'Urgence (ICE)
                </a>
                <a href="index.php?action=legal" class="btn btn-outline btn-sm btn-block">
                    <i class="fa-solid fa-file-shield" aria-hidden="true"></i> Mentions légales &amp; Confidentialité INPDP
                </a>
            </div>
        </section>

        <section class="card">
            <h2 style="margin:0 0 0.25rem;font-size:1.05rem;"><i class="fa-solid fa-address-card" aria-hidden="true" style="color:var(--primary);margin-right:0.35rem;"></i>Résumé de l'identité</h2>
            <dl class="identity-dl">
                <dt>Identifiant</dt>
                <dd class="mono"><?= $e($user->getUsername()) ?></dd>
                <dt>Rôle</dt>
                <dd><span class="badge badge-info"><?= $e($roleLabel) ?></span></dd>
                <dt>Email</dt>
                <dd><?= $e($user->getEmail()) ?></dd>
                <dt>Téléphone</dt>
                <dd class="mono"><?= $e($user->getPhone() ?: 'Non renseigné') ?></dd>
                <dt>Gouvernorat</dt>
                <dd><?= $e($user->getGovernorate()) ?></dd>
                <dt>Inscrit le</dt>
                <dd><?= $e(FrontController::formatDateFr($user->getCreatedAt())) ?></dd>
            </dl>
        </section>
    </aside>
</div>
