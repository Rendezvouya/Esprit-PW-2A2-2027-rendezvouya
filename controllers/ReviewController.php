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

    /** Avis approuvés affichés sur le profil. @return ReviewModel[] */
    public function getDoctorReviews(int $doctorId): array
    {
        return [];
    }

    /** Avis du patient, tous statuts. @return ReviewModel[] */
    public function getPatientReviews(int $patientId): array
    {
        return [];
    }

    /** Back Office. @return ReviewModel[] */
    public function getAllReviews(string $status): array
    {
        return [];
    }

    /** Rendez-vous terminés (completed) sans avis. null : tous les patients (admin). @return AppointmentModel[] */
    public function getReviewableAppointments(?int $patientId): array
    {
        return [];
    }

    /** Rendez-vous terminé de ce patient, sans avis. */
    public function findReviewableAppointment(int $appointmentId, int $patientId): ?AppointmentModel
    {
        return null;
    }

    /** Avis appartenant à ce patient. */
    public function findPatientReview(int $reviewId, int $patientId): ?ReviewModel
    {
        return null;
    }

    /** Crée (appointment_id) ou modifie (review_id > 0) ; repasse en attente. null : admin. */
    public function saveReview(array $post, ?int $patientId): array
    {
        return [];
    }

    /** null : admin. */
    public function deleteReview(int $id, ?int $patientId): array
    {
        return [];
    }

    /** Modération. */
    public function setReviewStatus(int $id, string $status): array
    {
        return [];
    }

    /** Ajoute ou retire le favori. */
    public function toggleFavorite(int $userId, int $doctorId): array
    {
        return [];
    }

    /** @return int[] */
    public function getFavoriteIds(int $userId): array
    {
        return [];
    }

    /** @return UserModel[] */
    public function getFavoriteDoctors(int $userId): array
    {
        return [];
    }
}
