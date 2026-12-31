<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/MedicalPassportModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * PassportController — Passeport médical & carte d'urgence ICE : patient_passports (1 -- 1 users)
 * Chaque requête est filtrée par l'utilisateur connecté : personne ne lit le passeport d'un autre.
 */
class PassportController extends Controller
{
    public const BLOOD_GROUPS = ['Inconnu', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** Limite des champs libres : au-delà, le QR code devient trop dense pour être scanné. */
    public const MAX_TEXT = 150;

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    public function findPassport(int $userId): ?MedicalPassportModel
    {
        $stmt = $this->db->prepare('SELECT * FROM patient_passports WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();

        return $row !== false ? MedicalPassportModel::fromArray($row) : null;
    }

    /**
     * Crée le passeport, ou le met à jour s'il existe déjà (user_id est UNIQUE).
     */
    public function savePassport(int $userId, array $post): array
    {
        $text = static fn (string $key): string => is_string($post[$key] ?? null) ? trim($post[$key]) : '';

        $bloodGroup  = $text('blood_group');
        $contactName = $text('emergency_contact_name');
        $phone       = (string) preg_replace('/\s+/', '', $text('emergency_contact_phone'));
        $freeTexts   = [
            'allergies'           => ['Les allergies', $text('allergies')],
            'chronic_conditions'  => ['Les maladies chroniques', $text('chronic_conditions')],
            'current_medications' => ['Les traitements en cours', $text('current_medications')],
        ];

        $errors = [];
        if (!in_array($bloodGroup, self::BLOOD_GROUPS, true)) {
            $errors['blood_group'] = 'Groupe sanguin invalide.';
        }
        foreach ($freeTexts as $key => [$label, $value]) {
            if (mb_strlen($value) > self::MAX_TEXT) {
                $errors[$key] = $label . ' ne doivent pas dépasser ' . self::MAX_TEXT . ' caractères.';
            }
        }
        if (mb_strlen($contactName) < 3 || mb_strlen($contactName) > 80) {
            $errors['emergency_contact_name'] = 'Le nom du contact d\'urgence doit contenir de 3 à 80 caractères.';
        } elseif ($format = self::checkFormat(['Contact d\'urgence' => ['contact_name', $contactName]])) {
            $errors['emergency_contact_name'] = $format[0];
        }
        if (!preg_match('/^[2-9][0-9]{7}$/', $phone)) {
            $errors['emergency_contact_phone'] = 'Le téléphone du contact doit contenir 8 chiffres et commencer par 2 à 9.';
        }
        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO patient_passports
                (user_id, blood_group, allergies, chronic_conditions, current_medications, emergency_contact_name, emergency_contact_phone)
             VALUES (:uid, :blood, :allergies, :chronic, :meds, :contact, :phone)
             ON DUPLICATE KEY UPDATE
                blood_group = VALUES(blood_group),
                allergies = VALUES(allergies),
                chronic_conditions = VALUES(chronic_conditions),
                current_medications = VALUES(current_medications),
                emergency_contact_name = VALUES(emergency_contact_name),
                emergency_contact_phone = VALUES(emergency_contact_phone),
                updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            ':uid'       => $userId,
            ':blood'     => $bloodGroup,
            ':allergies' => $freeTexts['allergies'][1],
            ':chronic'   => $freeTexts['chronic_conditions'][1],
            ':meds'      => $freeTexts['current_medications'][1],
            ':contact'   => $contactName,
            ':phone'     => $phone,
        ]);
        // Aucune donnée de santé dans le journal d'activité
        $this->auth->logHistory($userId, 'PASSPORT_SAVE', 'Passeport médical enregistré');

        return ['success' => true, 'message' => 'Votre passeport médical a été enregistré.'];
    }

    public function deletePassport(int $userId): array
    {
        $stmt = $this->db->prepare('DELETE FROM patient_passports WHERE user_id = :uid');
        $stmt->execute([':uid' => $userId]);
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Aucun passeport médical à supprimer.']];
        }
        $this->auth->logHistory($userId, 'PASSPORT_DELETE', 'Passeport médical supprimé');

        return ['success' => true, 'message' => 'Votre passeport médical a été supprimé.'];
    }
}
