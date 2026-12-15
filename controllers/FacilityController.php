<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/FacilityModel.php';
require_once __DIR__ . '/../models/PharmacyDutyModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * FacilityController — Établissements et gardes : facilities JOIN pharmacy_duties
 */
class FacilityController extends Controller
{
    public const TYPES = ['clinic' => 'Clinique', 'pharmacy' => 'Pharmacie', 'laboratory' => 'Laboratoire'];
    public const DUTY_TYPES = ['garde' => 'Garde de jour', 'nuit' => 'Garde de nuit'];
    /** Filtres : clé dans l'URL => libellé. */
    public const BADGES = ['cnam' => 'CNAM', 'h24' => 'Ouvert 24h/24', 'emergency' => 'Urgences'];

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    /** Gardes du jour. $when : 'today' (garde de jour) | 'tonight' (garde de nuit) | 'tomorrow' (toutes). @return PharmacyDutyModel[] */
    public function getDuties(string $governorate, string $when): array
    {
        return [];
    }

    /** @return FacilityModel[] */
    public function searchFacilities(string $type, string $governorate, string $search, array $badges): array
    {
        return [];
    }

    /** @return FacilityModel[] */
    public function getOwnedFacilities(int $ownerId): array
    {
        return [];
    }

    /** Gardes à partir d'aujourd'hui ; $ownerId = null : toutes (admin). @return PharmacyDutyModel[] */
    public function getUpcomingDuties(?int $ownerId): array
    {
        return [];
    }

    /** Crée ou modifie (facility_id > 0). $ownerId = null : admin. */
    public function saveFacility(array $post, ?int $ownerId): array
    {
        return [];
    }

    /** $ownerId = null : admin. */
    public function deleteFacility(int $id, ?int $ownerId): array
    {
        return [];
    }

    /** Crée ou modifie (duty_id > 0) une garde. $ownerId = null : admin. */
    public function saveDuty(array $post, ?int $ownerId): array
    {
        return [];
    }

    /** $ownerId = null : admin. */
    public function deleteDuty(int $id, ?int $ownerId): array
    {
        return [];
    }
}
