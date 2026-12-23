<?php

declare(strict_types=1);

/**
 * Tests sans base de données de la logique de réservation.
 * Lancer : php tests/booking_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/FrontController.php';

$check = static function (string $name, bool $ok): void {
    echo ($ok ? 'OK    ' : 'ECHEC ') . $name . "\n";
    if (!$ok) {
        exit(1);
    }
};

$doctor = UserModel::fromArray([
    'id' => 4, 'role' => 'doctor', 'doctor_title' => 'Pr.', 'full_name' => 'Amira Khelifi',
    'specialty' => 'Cardiologie', 'address' => 'Immeuble Pasteur; étage 2, Tunis', 'phone' => '71234567',
]);
$rdv = AppointmentModel::fromArray([
    'id' => 42, 'patient_id' => 2, 'doctor_id' => 4, 'appointment_date' => '2026-12-29', 'appointment_time' => '10:00',
    'visit_reason' => 'Motif privé', 'status' => 'confirmed', 'notes' => "Type de visite : Cabinet (présentiel)\nNote privée",
]);

$check('référence', $rdv->getReference() === 'RDV-000042');
$check('type de visite lu dans les notes', FrontController::getVisitTypeLabel($rdv) === 'Cabinet (présentiel)');
$check('ancien rendez-vous sans type : cabinet', FrontController::getVisitTypeLabel(new AppointmentModel()) === 'Cabinet (présentiel)');
$check('notes du patient sans le type de visite', FrontController::getPatientNotes($rdv) === 'Note privée');
$check('notes : type de visite seul', FrontController::getPatientNotes(AppointmentModel::fromArray(['notes' => 'Type de visite : Téléconsultation'])) === '');
$check('notes : ancien rendez-vous sans type', FrontController::getPatientNotes(AppointmentModel::fromArray(['notes' => "Ligne 1\nLigne 2"])) === "Ligne 1\nLigne 2");
$check('modes non proposés retirés', array_keys(FrontController::getSupportedVisitTypes($doctor)) === ['cabinet']);
$check('date en français', FrontController::formatDateFr('2026-12-29') === 'mardi 29 décembre 2026');

$ics = FrontController::buildAppointmentIcs($rdv, $doctor);
$unfolded = str_replace("\r\n ", '', $ics);
$check('ics : heure de Tunis convertie en UTC', str_contains($ics, "DTSTART:20261229T090000Z\r\n"));
$check('ics : durée de la spécialité (30 min)', str_contains($ics, "DTEND:20261229T093000Z\r\n"));
$check('ics : virgule et point-virgule échappés', str_contains($unfolded, 'LOCATION:Immeuble Pasteur\\; étage 2\\, Tunis'));
$check('ics : motif et notes absents', !str_contains($unfolded, 'privé'));
$check('ics : lignes de 75 octets maximum', max(array_map('strlen', explode("\r\n", $ics))) <= 75);
$check('ics : UTF-8 intact après pliage', mb_check_encoding($unfolded, 'UTF-8') && !str_contains(str_replace("\r\n", '', $ics), "\n"));

$past = AppointmentModel::fromArray(['id' => 1, 'appointment_date' => '2020-01-01', 'appointment_time' => '09:00', 'status' => 'confirmed']);
$soon = AppointmentModel::fromArray(['id' => 2, 'appointment_date' => date('Y-m-d', strtotime('+2 day')), 'appointment_time' => '09:00', 'status' => 'pending']);
$gone = AppointmentModel::fromArray(['id' => 3, 'appointment_date' => date('Y-m-d', strtotime('+3 day')), 'appointment_time' => '09:00', 'status' => 'cancelled']);
$check('à venir / historique', FrontController::splitUpcomingAndPast([$past, $soon, $gone]) === [[$soon], [$gone, $past]]);
