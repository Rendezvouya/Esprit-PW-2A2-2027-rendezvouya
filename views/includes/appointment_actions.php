<?php
/**
 * Actions du patient sur un rendez-vous à venir : agenda .ics, récapitulatif A4, déplacer, annuler.
 * Variables attendues : AppointmentModel $rdv, string $csrfToken
 */
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$rdvId = $rdv->getId();
?>
<div class="rdv-actions">
    <div class="action-row">
        <a href="index.php?action=appointment_ics&id=<?= $rdvId ?>" class="btn btn-outline btn-sm" aria-label="Télécharger .ics, rendez-vous <?= $rdv->getReference() ?>">
            <i class="fa-regular fa-calendar-plus" aria-hidden="true"></i> Télécharger .ics
        </a>
        <a href="index.php?action=consultation_summary&id=<?= $rdvId ?>" class="btn btn-outline btn-sm" aria-label="Récapitulatif imprimable, rendez-vous <?= $rdv->getReference() ?>">
            <i class="fa-solid fa-print" aria-hidden="true"></i> Récapitulatif
        </a>
        <form method="POST" action="index.php?action=cancel_rdv" class="inline-form" data-confirm="Annuler ce rendez-vous ?" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="appointment_id" value="<?= $rdvId ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Annuler le rendez-vous <?= $rdv->getReference() ?>">Annuler</button>
        </form>
    </div>

    <!-- Les créneaux sont chargés à l'ouverture (slots.js) -->
    <details class="accordion">
        <summary>Déplacer ce rendez-vous</summary>
        <form method="POST" action="index.php?action=reschedule_rdv" class="form-stack" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="appointment_id" value="<?= $rdvId ?>">
            <div class="form-group">
                <label for="move_date_<?= $rdvId ?>">Nouvelle date *</label>
                <input type="date" id="move_date_<?= $rdvId ?>" name="appointment_date" min="<?= date('Y-m-d') ?>"
                       value="<?= $e($rdv->getAppointmentDate()) ?>" required data-validate-type="future_date">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group js-slot-picker" data-doctor-id="<?= $rdv->getDoctorId() ?>">
                <span class="muted js-slot-duration"></span>
                <input type="hidden" name="appointment_time" value="" required>
                <div class="slot-grid js-slot-grid" role="group" aria-label="Créneaux horaires"></div>
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div class="form-group">
                <label for="move_reason_<?= $rdvId ?>">Motif *</label>
                <input type="text" id="move_reason_<?= $rdvId ?>" name="visit_reason" value="<?= $e($rdv->getVisitReason()) ?>"
                       required data-validate-minlen="3" data-validate-maxlen="150">
                <small class="field-error" aria-live="polite"></small>
            </div>
            <div><button type="submit" class="btn btn-primary btn-sm">Confirmer le nouveau créneau</button></div>
        </form>
    </details>
</div>
