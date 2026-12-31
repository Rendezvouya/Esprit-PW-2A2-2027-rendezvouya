<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ReviewModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * ReviewController — Avis vérifiés et favoris : reviews JOIN appointments JOIN users
 */
class ReviewController extends Controller
{
    public const STATUSES = ['pending' => 'En attente', 'approved' => 'Approuvé', 'rejected' => 'Refusé'];

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    // Colonnes communes à toutes les requêtes de lecture des avis
    private const REVIEW_SELECT = "
        SELECT rv.id, rv.appointment_id, rv.rating, rv.comment, rv.status, rv.created_at,
               u.full_name AS patient_full_name,
               a.doctor_id,
               du.full_name AS doctor_name,
               a.appointment_date
        FROM reviews rv
        JOIN appointments a ON rv.appointment_id = a.id
        JOIN users u ON a.patient_id = u.id
        JOIN users du ON a.doctor_id = du.id
    ";

    // Anonymise "Rania Ferjani" en "Rania F." pour l'affichage public
    private function anonymize(string $fullName): string
    {
        $parts = explode(' ', trim($fullName));
        $first = $parts[0] ?? '';
        $last  = count($parts) > 1 ? end($parts) : '';
        return $last !== '' ? $first . ' ' . mb_strtoupper(mb_substr($last, 0, 1)) . '.' : $first;
    }

    // Construit un ReviewModel depuis une ligne SQL ; anonymise le nom si demandé
    private function rowToReview(array $row, bool $anonymize = false): ReviewModel
    {
        $row['patient_name'] = $anonymize
            ? $this->anonymize((string) ($row['patient_full_name'] ?? ''))
            : (string) ($row['patient_full_name'] ?? '');
        return ReviewModel::fromArray($row);
    }

    /** Avis approuvés affichés sur le profil. @return ReviewModel[] */
    public function getDoctorReviews(int $doctorId): array
    {
        $stmt = $this->db->prepare(
            self::REVIEW_SELECT .
            "WHERE a.doctor_id = :doctor_id AND rv.status = 'approved'
             ORDER BY rv.created_at DESC"
        );
        $stmt->execute([':doctor_id' => $doctorId]);
        return array_map(fn($r) => $this->rowToReview($r, true), $stmt->fetchAll());
    }

    /** Avis du patient, tous statuts. @return ReviewModel[] */
    public function getPatientReviews(int $patientId): array
    {
        $stmt = $this->db->prepare(
            self::REVIEW_SELECT .
            'WHERE a.patient_id = :patient_id ORDER BY rv.created_at DESC'
        );
        $stmt->execute([':patient_id' => $patientId]);
        return array_map(fn($r) => $this->rowToReview($r), $stmt->fetchAll());
    }

    /** Back Office. @return ReviewModel[] */
    public function getAllReviews(string $status): array
    {
        // Filtre optionnel par statut (liste blanche)
        if ($status !== '' && !array_key_exists($status, self::STATUSES)) {
            $status = '';
        }
        $where = $status !== '' ? "WHERE rv.status = :status " : '';
        $stmt = $this->db->prepare(self::REVIEW_SELECT . $where . 'ORDER BY rv.created_at DESC');
        if ($status !== '') {
            $stmt->bindValue(':status', $status);
        }
        $stmt->execute();
        return array_map(fn($r) => $this->rowToReview($r), $stmt->fetchAll());
    }

    /** Rendez-vous terminés (completed) sans avis. null : tous les patients (admin). @return AppointmentModel[] */
    public function getReviewableAppointments(?int $patientId): array
    {
        $where  = "WHERE a.status = 'completed' AND rv.id IS NULL";
        $params = [];
        if ($patientId !== null) {
            // Un patient ne peut pas noter un rdv où il est lui-même le médecin
            $where .= ' AND a.patient_id = :patient_id AND a.patient_id != a.doctor_id';
            $params[':patient_id'] = $patientId;
        }
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS patient_name, du.full_name AS doctor_name,
                    du.specialty AS doctor_specialty
             FROM appointments a
             JOIN users u ON a.patient_id = u.id
             JOIN users du ON a.doctor_id = du.id
             LEFT JOIN reviews rv ON rv.appointment_id = a.id
             $where
             ORDER BY a.appointment_date DESC"
        );
        $stmt->execute($params);
        return array_map(fn($r) => AppointmentModel::fromArray($r), $stmt->fetchAll());
    }

    /** Rendez-vous terminé de ce patient, sans avis. */
    public function findReviewableAppointment(int $appointmentId, int $patientId): ?AppointmentModel
    {
        if ($appointmentId <= 0 || $patientId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT a.*, u.full_name AS patient_name, du.full_name AS doctor_name,
                    du.specialty AS doctor_specialty
             FROM appointments a
             JOIN users u ON a.patient_id = u.id
             JOIN users du ON a.doctor_id = du.id
             LEFT JOIN reviews rv ON rv.appointment_id = a.id
             WHERE a.id = :appt_id AND a.patient_id = :patient_id
               AND a.status = 'completed' AND rv.id IS NULL
               AND a.patient_id != a.doctor_id"
        );
        $stmt->execute([':appt_id' => $appointmentId, ':patient_id' => $patientId]);
        $row = $stmt->fetch();
        return $row ? AppointmentModel::fromArray($row) : null;
    }

    /** Avis appartenant à ce patient. */
    public function findPatientReview(int $reviewId, int $patientId): ?ReviewModel
    {
        if ($reviewId <= 0 || $patientId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            self::REVIEW_SELECT .
            'WHERE rv.id = :review_id AND a.patient_id = :patient_id'
        );
        $stmt->execute([':review_id' => $reviewId, ':patient_id' => $patientId]);
        $row = $stmt->fetch();
        return $row ? $this->rowToReview($row) : null;
    }

    /** Crée (appointment_id) ou modifie (review_id > 0) ; repasse en attente. null : admin. */
    public function saveReview(array $post, ?int $patientId): array
    {
        $reviewId  = (int) ($post['review_id'] ?? 0);
        $rating    = (int) ($post['rating'] ?? 0);
        $comment   = trim((string) ($post['comment'] ?? ''));
        $errors    = [];

        // Validation de la note et du commentaire (mêmes règles que côté JS)
        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'La note doit être entre 1 et 5.';
        }
        $len = mb_strlen($comment);
        if ($len < 10) {
            $errors['comment'] = 'Le commentaire doit contenir au moins 10 caractères.';
        } elseif ($len > 1000) {
            $errors['comment'] = 'Le commentaire ne doit pas dépasser 1 000 caractères.';
        }
        array_push($errors, ...self::checkFormat([
            'Commentaire' => ['text', $comment],
        ]));
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($reviewId > 0) {
            // Modification : vérifier la propriété si le demandeur est un patient
            if ($patientId !== null) {
                $stmt = $this->db->prepare(
                    'SELECT rv.id FROM reviews rv
                     JOIN appointments a ON rv.appointment_id = a.id
                     WHERE rv.id = :review_id AND a.patient_id = :patient_id'
                );
                $stmt->execute([':review_id' => $reviewId, ':patient_id' => $patientId]);
                if (!$stmt->fetch()) {
                    return ['success' => false, 'errors' => ['global' => 'Avis introuvable ou accès refusé.']];
                }
            }
            $this->db->prepare(
                "UPDATE reviews SET rating = :rating, comment = :comment, status = 'pending' WHERE id = :id"
            )->execute([':rating' => $rating, ':comment' => $comment, ':id' => $reviewId]);
            if ($patientId !== null) {
                $this->auth->logHistory($patientId, 'REVIEW_EDIT', 'Avis modifié (id ' . $reviewId . ')');
            }
            return ['success' => true, 'message' => 'Avis modifié. Il sera de nouveau visible après validation.'];
        }

        // Création : vérifier que le rendez-vous est éligible
        $appointmentId = (int) ($post['appointment_id'] ?? 0);
        if ($appointmentId <= 0) {
            return ['success' => false, 'errors' => ['global' => 'Rendez-vous introuvable.']];
        }
        $where  = "a.id = :appt_id AND a.status = 'completed' AND rv.id IS NULL";
        $params = [':appt_id' => $appointmentId];
        if ($patientId !== null) {
            $where .= ' AND a.patient_id = :patient_id AND a.patient_id != a.doctor_id';
            $params[':patient_id'] = $patientId;
        }
        $stmt = $this->db->prepare(
            "SELECT a.id FROM appointments a
             LEFT JOIN reviews rv ON rv.appointment_id = a.id
             WHERE $where"
        );
        $stmt->execute($params);
        if (!$stmt->fetch()) {
            return ['success' => false, 'errors' => ['global' => "Ce rendez-vous n'est pas éligible à un avis."]];
        }
        $this->db->prepare(
            "INSERT INTO reviews (appointment_id, rating, comment, status)
             VALUES (:appointment_id, :rating, :comment, 'pending')"
        )->execute([':appointment_id' => $appointmentId, ':rating' => $rating, ':comment' => $comment]);
        if ($patientId !== null) {
            $this->auth->logHistory($patientId, 'REVIEW_CREATE', 'Avis créé pour le rendez-vous id ' . $appointmentId);
        }
        return ['success' => true, 'message' => 'Merci pour votre avis. Il sera visible après validation par notre équipe.'];
    }

    /** null : admin. */
    public function deleteReview(int $id, ?int $patientId): array
    {
        if ($id <= 0) {
            return ['success' => false, 'errors' => ['global' => 'Avis introuvable.']];
        }
        if ($patientId !== null) {
            $stmt = $this->db->prepare(
                'SELECT rv.id FROM reviews rv
                 JOIN appointments a ON rv.appointment_id = a.id
                 WHERE rv.id = :review_id AND a.patient_id = :patient_id'
            );
            $stmt->execute([':review_id' => $id, ':patient_id' => $patientId]);
            if (!$stmt->fetch()) {
                return ['success' => false, 'errors' => ['global' => 'Avis introuvable ou accès refusé.']];
            }
        }
        $this->db->prepare('DELETE FROM reviews WHERE id = :id')->execute([':id' => $id]);
        if ($patientId !== null) {
            $this->auth->logHistory($patientId, 'REVIEW_DELETE', 'Avis supprimé (id ' . $id . ')');
        }
        return ['success' => true, 'message' => 'Avis supprimé.'];
    }

    /** Modération. */
    public function setReviewStatus(int $id, string $status): array
    {
        if ($id <= 0 || !array_key_exists($status, self::STATUSES)) {
            return ['success' => false, 'errors' => ['global' => 'Paramètres invalides.']];
        }
        $this->db->prepare('UPDATE reviews SET status = :status WHERE id = :id')
            ->execute([':status' => $status, ':id' => $id]);
        return ['success' => true, 'message' => 'Statut mis à jour : ' . self::STATUSES[$status] . '.'];
    }

    /** Ajoute ou retire le favori (toggle idempotent). */
    public function toggleFavorite(int $userId, int $doctorId): array
    {
        if ($userId <= 0 || $doctorId <= 0) {
            return ['success' => false, 'errors' => ['global' => 'Paramètres invalides.']];
        }
        // La cible doit être un médecin existant
        $stmt = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role = 'doctor'");
        $stmt->execute([':id' => $doctorId]);
        if (!$stmt->fetch()) {
            return ['success' => false, 'errors' => ['global' => 'Médecin introuvable.']];
        }
        $del = $this->db->prepare(
            'DELETE FROM favorites WHERE user_id = :user_id AND doctor_id = :doctor_id'
        );
        $del->execute([':user_id' => $userId, ':doctor_id' => $doctorId]);
        if ($del->rowCount() === 0) {
            // Rien supprimé → le favori n'existait pas, on l'ajoute
            $this->db->prepare(
                'INSERT INTO favorites (user_id, doctor_id) VALUES (:user_id, :doctor_id)'
            )->execute([':user_id' => $userId, ':doctor_id' => $doctorId]);
            return ['success' => true, 'message' => 'Médecin ajouté à vos favoris.'];
        }
        return ['success' => true, 'message' => 'Médecin retiré de vos favoris.'];
    }

    /** @return int[] */
    public function getFavoriteIds(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare('SELECT doctor_id FROM favorites WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        return array_map('intval', array_column($stmt->fetchAll(), 'doctor_id'));
    }

    /** @return UserModel[] Médecins favoris avec colonnes de notation. */
    public function getFavoriteDoctors(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT u.*, s.teleconsultation, s.home_visit, s.open_24_7,
                    r.rating_avg, r.rating_count
             FROM users u
             JOIN favorites f ON f.doctor_id = u.id AND f.user_id = :user_id
             LEFT JOIN doctor_services s ON s.doctor_id = u.id
             LEFT JOIN (
                 SELECT a.doctor_id,
                        AVG(rv.rating)  AS rating_avg,
                        COUNT(*)        AS rating_count
                 FROM reviews rv
                 JOIN appointments a ON rv.appointment_id = a.id
                 WHERE rv.status = 'approved'
                 GROUP BY a.doctor_id
             ) r ON r.doctor_id = u.id
             ORDER BY u.full_name"
        );
        $stmt->execute([':user_id' => $userId]);
        return array_map(fn($r) => UserModel::fromArray($r), $stmt->fetchAll());
    }
}
