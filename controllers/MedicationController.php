<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/MedicationModel.php';
require_once __DIR__ . '/../models/MedicationCategoryModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * MedicationController — Répertoire des médicaments : medications JOIN medication_categories
 */
class MedicationController extends Controller
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    /** @return MedicationModel[] */
    public function searchMedications(string $search, int $categoryId, bool $cnamOnly): array
    {
        return [];
    }

    /** Fiche complète avec le nom de sa classe. */
    public function findMedication(int $id): ?MedicationModel
    {
        return null;
    }

    /** Classes avec leur nombre de médicaments. @return MedicationCategoryModel[] */
    public function getCategories(): array
    {
        return [];
    }

    /** Crée ou modifie (medication_id > 0). Un médecin ne modifie que ses fiches (created_by). */
    public function saveMedication(array $post, int $userId, bool $isAdmin): array
    {
        return [];
    }

    /** Un médecin ne supprime que ses fiches. */
    public function deleteMedication(int $id, int $userId, bool $isAdmin): array
    {
        return [];
    }

    /** Crée ou modifie (category_id > 0) une classe. */
    public function saveCategory(array $post): array
    {
        return [];
    }

    /** Refusé si la classe contient encore des médicaments. */
    public function deleteCategory(int $id): array
    {
        return [];
    }
}
