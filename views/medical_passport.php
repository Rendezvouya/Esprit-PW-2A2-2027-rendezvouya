<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $user */
/** @var ?MedicalPassportModel $passport */
$passport    = $passport    ?? null;
$bloodGroups = $bloodGroups ?? [];
$maxText     = (int) ($maxText ?? 150);
$old         = $old ?? [];

// Après une erreur, on garde la saisie ; sinon on affiche le passeport enregistré (ou un passeport vide)
$saved  = $passport ?? new MedicalPassportModel();
$values = [
    'blood_group'             => $saved->getBloodGroup(),
    'allergies'               => $saved->getAllergies(),
    'chronic_conditions'      => $saved->getChronicConditions(),
    'current_medications'     => $saved->getCurrentMedications(),
    'emergency_contact_name'  => $saved->getEmergencyContactName(),
    'emergency_contact_phone' => $saved->getEmergencyContactPhone(),
];
$values = array_merge($values, array_intersect_key($old, $values));

$textFields = [
    'allergies'           => ['Allergies', 'Ex : Pénicilline, arachide'],
    'chronic_conditions'  => ['Maladies chroniques', 'Ex : Asthme, diabète de type 2'],
    'current_medications' => ['Traitements en cours', 'Ex : Ventoline 100 µg si besoin'],
];
?>
<link rel="stylesheet" href="assets/css/passport.css?v=1">

<div class="page-header">
    <div>
        <h1>Mon passeport médical</h1>
        <p>Les informations vitales à montrer aux secours. La carte et son QR code se mettent à jour pendant la saisie.</p>
    </div>
    <div class="action-row">
        <a href="index.php?action=user_space" class="btn btn-outline btn-sm">&larr; Mon espace santé</a>
    </div>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<div class="passport-columns">
    <!-- FORMULAIRE -->
    <section class="card passport-form" aria-labelledby="passport-form-title">
        <h2 id="passport-form-title">Mes informations d'urgence</h2>
        <form method="POST" action="index.php?action=passport_save" class="form-stack" id="passport-form" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

            <div class="form-group">
                <label for="mp_blood">Groupe sanguin *</label>
                <select id="mp_blood" name="blood_group" required>
                    <?php foreach ($bloodGroups as $group): ?>
                        <option value="<?= $e($group) ?>" <?= $values['blood_group'] === $group ? 'selected' : '' ?>><?= $e($group) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"></small>
            </div>

            <?php foreach ($textFields as $name => [$label, $placeholder]): ?>
                <div class="form-group">
                    <label for="mp_<?= $name ?>"><?= $e($label) ?></label>
                    <textarea id="mp_<?= $name ?>" name="<?= $name ?>" rows="2" maxlength="<?= $maxText ?>" data-validate-maxlen="<?= $maxText ?>"
                              placeholder="<?= $e($placeholder) ?>"><?= $e($values[$name]) ?></textarea>
                    <small class="field-error" aria-live="polite"></small>
                </div>
            <?php endforeach; ?>

            <div class="form-row-2">
                <div class="form-group">
                    <label for="mp_contact">Contact d'urgence *</label>
                    <input type="text" id="mp_contact" name="emergency_contact_name" value="<?= $e($values['emergency_contact_name']) ?>"
                           placeholder="Ex : Leila Ben Ali (mère)" maxlength="80" required data-validate-type="contact_name" data-validate-minlen="3" data-validate-maxlen="80">
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <div class="form-group">
                    <label for="mp_phone">Téléphone du contact *</label>
                    <input type="tel" id="mp_phone" name="emergency_contact_phone" value="<?= $e($values['emergency_contact_phone']) ?>"
                           placeholder="Ex : 22 345 678" inputmode="numeric" maxlength="12" required data-validate-type="phone">
                    <small class="field-error" aria-live="polite"></small>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= $passport === null ? 'Créer mon passeport' : 'Mettre à jour mon passeport' ?>
            </button>
        </form>

        <?php if ($passport !== null): ?>
            <form method="POST" action="index.php?action=passport_delete" class="passport-delete"
                  data-confirm="Supprimer définitivement votre passeport médical ?" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer mon passeport</button>
                <small class="muted">Enregistré le <?= $e(date('d/m/Y à H:i', (int) strtotime($passport->getUpdatedAt()))) ?></small>
            </form>
        <?php endif; ?>
    </section>

    <!-- CARTE ICE (remplie par passport.js) -->
    <section class="passport-preview" aria-labelledby="ice-title">
        <article class="ice-card" id="ice-card" data-patient="<?= $e($user->getFullName()) ?>">
            <header class="ice-head">
                <h2 id="ice-title"><i class="fa-solid fa-truck-medical" aria-hidden="true"></i> Carte Santé d'Urgence</h2>
                <strong class="mono">ICE</strong>
            </header>
            <div class="ice-body">
                <div class="ice-info">
                    <p class="ice-name"><bdi><?= $e($user->getFullName()) ?></bdi></p>
                    <div class="ice-field ice-field--alert">
                        <span>Allergies</span>
                        <strong data-ice="allergies" dir="auto"></strong>
                    </div>
                    <div class="ice-field">
                        <span>Maladies chroniques</span>
                        <strong data-ice="chronic_conditions" dir="auto"></strong>
                    </div>
                    <div class="ice-field">
                        <span>Traitements en cours</span>
                        <strong data-ice="current_medications" dir="auto"></strong>
                    </div>
                </div>
                <div class="ice-side">
                    <div class="ice-blood"><span>Groupe</span><strong class="mono" data-ice="blood_group"></strong></div>
                    <svg id="ice-qr" class="ice-qr" role="img" aria-label="QR code contenant le résumé d'urgence"><path></path></svg>
                </div>
            </div>
            <footer class="ice-foot">
                <span>En cas d'urgence, prévenir <strong data-ice="emergency_contact_name" dir="auto"></strong></span>
                <a id="ice-phone" class="mono"></a>
                <span class="ice-samu">SAMU <strong class="mono">190</strong></span>
            </footer>
        </article>

        <div class="passport-actions">
            <button type="button" id="ice-print" class="btn btn-primary">
                <i class="fa-solid fa-print" aria-hidden="true"></i> Imprimer / Sauvegarder en PDF
            </button>
            <p id="ice-status" class="muted" aria-live="polite"></p>
        </div>
        <p class="muted passport-note">
            <i class="fa-solid fa-lock" aria-hidden="true"></i>
            Le QR code est créé dans votre navigateur, sans service externe. Il contient ces informations en clair :
            toute personne qui le scanne peut les lire, même sans connexion.
        </p>
    </section>
</div>

<script src="assets/js/qr-svg.js?v=1" defer></script>
<script src="assets/js/passport.js?v=1" defer></script>
