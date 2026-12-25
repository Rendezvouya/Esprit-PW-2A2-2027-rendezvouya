<?php

declare(strict_types=1);

/**
 * Tests sans base de données du Secrétaire IA.
 * Lancer : php tests/secretary_ai_test.php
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
$ids = static fn (array $list): array => array_map(static fn (AppointmentModel $rdv): int => $rdv->getId(), $list);
$rdv = static fn (int $id, string $patient, string $date, string $status, string $reason, string $notes = ''): AppointmentModel => AppointmentModel::fromArray([
    'id' => $id, 'doctor_id' => 4, 'patient_name' => $patient, 'doctor_name' => 'Pr. Amira Khelifi', 'appointment_date' => $date,
    'appointment_time' => '10:00', 'status' => $status, 'visit_reason' => $reason, 'notes' => $notes, 'cnam_card_type' => 'jaune',
]);

$today = '2026-12-26';
$deaf = $rdv(5, 'Sonia Mejri', '2026-12-27', 'confirmed', 'Contrôle privé', "Type de visite : Cabinet (présentiel)\n[Accessibilité : Sourd / Malentendant · Accès PMR] note");
$agenda = [
    $rdv(1, 'Ali Ancien', '2026-12-20', 'confirmed', 'Contrôle'),
    $rdv(2, 'Leila Trabelsi', '2026-12-26', 'pending', 'Triage 3D : Fémur (Gauche) — Orthopédie'),
    $rdv(3, 'Omar Gharbi', '2026-12-26', 'confirmed', 'Contrôle non urgent'),
    $rdv(4, 'Karim Annule', '2026-12-27', 'cancelled', 'Urgent'),
    $deaf,
    $rdv(6, 'Nour Jaziri', '2026-12-29', 'confirmed', '[Triage 3D] Douleur thoracique'),
];

$brief = FrontController::buildSecretaryBriefing($agenda, $today);
$check('jour, demain, en attente', [$ids($brief['today']), $ids($brief['tomorrow']), $ids($brief['pending'])] === [[2, 3], [5], [2]]);
$check('signe d\'alerte avant simple triage 3D, « non urgent » ignoré', $ids($brief['urgent']) === [6, 2]);
$check('alertes : urgent, triage, accessibilité', $ids($brief['alerts']) === [6, 2, 5]);
$check('date passée à clôturer, annulé exclu', $ids($brief['overdue']) === [1] && !in_array(4, $ids($brief['upcoming']), true));
$check('agenda vide : aucune action', FrontController::buildSecretaryBriefing([], $today)['actions'] === []);
$check('besoins lus dans les notes', FrontController::getAccessibilityNeeds($deaf) === ['Sourd / Malentendant', 'Accès PMR']);

$ask = static fn (string $question): array => FrontController::answerSecretaryQuestion($agenda, $question, $today);
$check('question : résumé', $ask('Résumé du jour')['intent'] === 'summary' && $ask('Résumé du jour')['actions'] !== []);
$check('question : en attente', $ids($ask('RDV en attente')['appointments']) === [2]);
$check('question : accessibilité', $ids($ask('Besoins d\'accessibilité')['appointments']) === [5]);
$check('question : rappels de demain', $ids($ask('Préparer rappels de demain')['appointments']) === [5]);
$check('question : nom de patient', $ids($ask('Quand vient Nour ?')['appointments']) === [6] && str_starts_with($ask('Quand vient Nour ?')['answer'], 'Pour Nour Jaziri'));
$check('question : incomprise', $ask('xyz')['intent'] === 'unknown' && $ask('xyz')['appointments'] === []);
$later = FrontController::answerSecretaryQuestion([$agenda[5]], 'Préparer rappels de demain', $today);
$check('rappels : prochaine journée si demain est vide', $ids($later['appointments']) === [6] && str_starts_with($later['answer'], 'Aucun rendez-vous demain'));

$doctor = UserModel::fromArray(['id' => 4, 'role' => 'doctor', 'phone' => '71234567', 'address' => 'Immeuble Pasteur, Tunis']);
$messages = FrontController::buildReminderMessages($deaf, $doctor, $today);
$check('message : date, médecin, référence', str_contains($messages['sms'], 'dimanche 27 décembre 2026 à 10:00 avec Pr. Amira Khelifi') && str_contains($messages['sms'], 'RDV-000005'));
$check('message : jamais le motif', !str_contains(implode($messages), 'Contrôle privé'));
$check('SMS : besoin noté sans le nommer', str_contains($messages['sms'], 'besoins d\'accessibilité') && !str_contains($messages['sms'], 'Sourd'));
$check('patient sourd : réponse écrite, pas d\'appel', str_contains($messages['sms'], 'par écrit') && !str_contains(implode($messages), '71234567'));
$check('email : besoin et adresse', str_contains($messages['email'], 'Accès PMR') && str_contains($messages['email'], 'Immeuble Pasteur'));
$check('autre patient : numéro du cabinet', str_contains(FrontController::buildReminderMessages($agenda[2], $doctor, $today)['sms'], '71234567'));
$check('rendez-vous annulé : message d\'annulation', str_contains(FrontController::buildReminderMessages($agenda[3], $doctor, $today)['sms'], 'est annulé'));
