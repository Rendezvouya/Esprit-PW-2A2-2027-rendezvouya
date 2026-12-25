<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var AppointmentModel $rdv */
/** @var UserModel $doctor */
/** @var string $verifyUrl */
/** @var string $backUrl */
$tnd = static fn (float $amount): string => number_format($amount, 3, ',', ' ') . ' TND';

[$statusLabel, $statusClass] = FrontController::APPOINTMENT_STATUSES[$rdv->getStatus()];
$tariffInfo   = AuthController::getRegulatedConsultationFee($doctor->getSpecialty());
$patientNotes = FrontController::getPatientNotes($rdv);

// Montants enregistrés à la réservation : ils ne changent pas si le tarif du médecin évolue
$refund = $rdv->getEstimatedReimbursement();
$rest   = $rdv->getPatientPayRest();
$total  = $refund + $rest;
$rate   = $total > 0 ? (int) round($refund / $total * 100) : 0;
?>
<link rel="stylesheet" href="assets/css/consultation.css?v=2">

<div class="page-header">
    <div>
        <h1>Récapitulatif de consultation</h1>
        <p>Une page A4 à imprimer, ou à enregistrer en PDF depuis la fenêtre d'impression.</p>
    </div>
    <div class="action-row">
        <a href="<?= $e($backUrl) ?>" class="btn btn-outline">&larr; Retour à mes rendez-vous</a>
        <button type="button" id="cs-print" class="btn btn-primary">
            <i class="fa-solid fa-print" aria-hidden="true"></i> Imprimer / Enregistrer en PDF
        </button>
    </div>
</div>

<article class="cs-sheet" aria-label="Récapitulatif <?= $e($rdv->getReference()) ?>">
    <header class="cs-head">
        <div class="cs-brand">
            <img src="assets/img/brand-icon.png" alt="" width="44" height="44">
            <div>
                <strong>Rendezvouya</strong>
                <span>Plateforme de rendez-vous médicaux, Tunisie</span>
            </div>
        </div>
        <div class="cs-ref">
            <span>Référence</span>
            <strong class="mono"><?= $e($rdv->getReference()) ?></strong>
            <span class="badge <?= $statusClass ?>"><?= $e($statusLabel) ?></span>
        </div>
    </header>

    <div class="cs-parties">
        <section aria-labelledby="cs-doctor">
            <h2 id="cs-doctor">Médecin</h2>
            <p class="cs-name"><bdi><?= $e($doctor->getDisplayName()) ?></bdi></p>
            <p><?= $e($doctor->getSpecialty() ?: 'Médecine Générale') ?></p>
            <p><bdi><?= $e($doctor->getAddress() ?: $doctor->getGovernorate()) ?></bdi></p>
            <?php if ($doctor->getPhone() !== ''): ?>
                <p class="mono"><?= $e($doctor->getPhone()) ?></p>
            <?php endif; ?>
            <p>Tarif CNOM : code <strong class="mono"><?= $e($tariffInfo['code']) ?></strong>, grille <span class="mono"><?= $e($tariffInfo['range']) ?></span></p>
            <p><?= $e($doctor->getCnamMode()) ?></p>
        </section>
        <section aria-labelledby="cs-patient">
            <h2 id="cs-patient">Patient</h2>
            <p class="cs-name"><bdi><?= $e($rdv->getPatientName()) ?></bdi></p>
            <dl class="cs-facts">
                <dt>Date</dt>
                <dd><?= $e(ucfirst(FrontController::formatDateFr($rdv->getAppointmentDate()))) ?></dd>
                <dt>Heure</dt>
                <dd class="mono"><?= $e($rdv->getAppointmentTime()) ?></dd>
                <dt>Type de visite</dt>
                <dd><?= $e(FrontController::getVisitTypeLabel($rdv)) ?></dd>
            </dl>
        </section>
    </div>

    <section class="cs-block" aria-labelledby="cs-reason">
        <h2 id="cs-reason">Motif et notes</h2>
        <p dir="auto"><strong><?= $e($rdv->getVisitReason()) ?></strong></p>
        <p class="cs-notes" dir="auto"><?= $e($patientNotes !== '' ? $patientNotes : 'Aucune note complémentaire.') ?></p>
    </section>

    <section class="cs-block cs-money" aria-labelledby="cs-cnam">
        <div>
            <h2 id="cs-cnam">Prise en charge CNAM estimée</h2>
            <table class="cs-table">
                <tbody>
                    <tr><th scope="row">Régime déclaré</th><td><?= $e(FrontController::CNAM_CARDS[$rdv->getCnamCardType()] ?? 'Sans CNAM') ?></td></tr>
                    <tr><th scope="row">Honoraires à la réservation</th><td class="mono"><?= $tnd($total) ?></td></tr>
                    <tr><th scope="row">Part CNAM (<?= $rate ?> %)</th><td class="mono"><?= $tnd($refund) ?></td></tr>
                    <tr class="cs-total"><th scope="row">Reste à charge du patient</th><td class="mono"><?= $tnd($rest) ?></td></tr>
                </tbody>
            </table>
        </div>
        <figure class="cs-qr" id="cs-qr" data-url="<?= $e($verifyUrl) ?>" hidden>
            <svg role="img" aria-label="QR code de vérification du rendez-vous <?= $e($rdv->getReference()) ?>"><path></path></svg>
            <figcaption>Scannez pour comparer avec l'original (connexion requise)</figcaption>
        </figure>
    </section>

    <footer class="cs-foot">
        <p>
            Estimation indicative : seule la CNAM fixe le montant remboursé. Ce récapitulatif n'est ni une facture,
            ni une ordonnance, ni un bulletin de soins. Données de santé personnelles, protégées par la loi organique n° 2004-63 (INPDP).
        </p>
        <p>Édité le <span class="mono"><?= date('d/m/Y à H:i') ?></span></p>
    </footer>
</article>

<script src="assets/js/qr-svg.js?v=1" defer></script>
<script src="assets/js/consultation.js?v=1" defer></script>
