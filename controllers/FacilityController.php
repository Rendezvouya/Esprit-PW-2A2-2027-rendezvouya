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

    // -------------------------------------------------------------------------
    // LECTURE PUBLIQUE & GESTION
    // -------------------------------------------------------------------------

    /**
     * Gardes du jour.
     * $when : 'today' (garde de jour) | 'tonight' (garde de nuit) | 'tomorrow' (toutes).
     * @return PharmacyDutyModel[]
     */
    public function getDuties(string $governorate, string $when): array
    {
        $targetDate = $when === 'tomorrow'
            ? date('Y-m-d', strtotime('+1 day'))
            : date('Y-m-d');

        $sql = "SELECT pd.*,
                       f.name AS facility_name,
                       f.governorate,
                       f.address,
                       f.phone,
                       f.latitude,
                       f.longitude
                FROM pharmacy_duties pd
                JOIN facilities f ON f.id = pd.facility_id
                WHERE f.type = 'pharmacy'
                  AND pd.duty_date = :duty_date";
        $params = [':duty_date' => $targetDate];

        if ($when === 'today') {
            $sql .= " AND pd.duty_type = 'garde'";
        } elseif ($when === 'tonight') {
            $sql .= " AND pd.duty_type = 'nuit'";
        }

        if ($governorate !== '') {
            $sql .= ' AND f.governorate = :gov';
            $params[':gov'] = $governorate;
        }

        $sql .= ' ORDER BY f.governorate ASC, pd.duty_type ASC, f.name ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(
            static fn (array $row): PharmacyDutyModel => PharmacyDutyModel::fromArray($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * Recherche d'établissements par type, gouvernorat, mot-clé et badges.
     * @return FacilityModel[]
     */
    public function searchFacilities(string $type, string $governorate, string $search, array $badges): array
    {
        $sql = 'SELECT f.* FROM facilities f WHERE 1=1';
        $params = [];

        if ($type !== '' && array_key_exists($type, self::TYPES)) {
            $sql .= ' AND f.type = :type';
            $params[':type'] = $type;
        }

        if ($governorate !== '') {
            $sql .= ' AND f.governorate = :gov';
            $params[':gov'] = $governorate;
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (f.name LIKE :q1 OR f.address LIKE :q2 OR f.description LIKE :q3)';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        if (in_array('cnam', $badges, true)) {
            $sql .= ' AND f.accepts_cnam = 1';
        }
        if (in_array('h24', $badges, true)) {
            $sql .= ' AND f.open_24_7 = 1';
        }
        if (in_array('emergency', $badges, true)) {
            $sql .= ' AND f.has_emergency = 1';
        }

        $sql .= ' ORDER BY f.governorate ASC, f.type ASC, f.name ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(
            static fn (array $row): FacilityModel => FacilityModel::fromArray($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * Établissements appartenant à un compte clinique.
     * @return FacilityModel[]
     */
    public function getOwnedFacilities(int $ownerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM facilities WHERE owner_id = :owner_id ORDER BY type ASC, name ASC'
        );
        $stmt->execute([':owner_id' => $ownerId]);

        return array_map(
            static fn (array $row): FacilityModel => FacilityModel::fromArray($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    /**
     * Gardes à partir d'aujourd'hui ; $ownerId = null : toutes (admin).
     * @return PharmacyDutyModel[]
     */
    public function getUpcomingDuties(?int $ownerId): array
    {
        $sql = "SELECT pd.*,
                       f.name AS facility_name,
                       f.governorate,
                       f.address,
                       f.phone,
                       f.latitude,
                       f.longitude
                FROM pharmacy_duties pd
                JOIN facilities f ON f.id = pd.facility_id
                WHERE pd.duty_date >= :today";
        $params = [':today' => date('Y-m-d')];

        if ($ownerId !== null) {
            $sql .= ' AND f.owner_id = :owner_id';
            $params[':owner_id'] = $ownerId;
        }

        $sql .= ' ORDER BY pd.duty_date ASC, pd.duty_type ASC, f.name ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(
            static fn (array $row): PharmacyDutyModel => PharmacyDutyModel::fromArray($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    // -------------------------------------------------------------------------
    // ÉCRITURE : ÉTABLISSEMENTS
    // -------------------------------------------------------------------------

    /**
     * Crée ou modifie (facility_id > 0) un établissement.
     * $ownerId = null : admin (peut tout gérer sans écraser owner_id).
     */
    public function saveFacility(array $post, ?int $ownerId): array
    {
        $errors = [];

        $facilityId   = (int) ($post['facility_id'] ?? 0);
        $type         = trim((string) ($post['type'] ?? ''));
        $name         = trim((string) ($post['name'] ?? ''));
        $governorate  = trim((string) ($post['governorate'] ?? ''));
        $address      = trim((string) ($post['address'] ?? ''));
        $phoneRaw     = trim((string) ($post['phone'] ?? ''));
        $phone        = preg_replace('/\s+/', '', $phoneRaw) ?? '';
        $openingHours = trim((string) ($post['opening_hours'] ?? ''));
        $latRaw       = trim((string) ($post['latitude'] ?? ''));
        $lngRaw       = trim((string) ($post['longitude'] ?? ''));
        $acceptsCnam  = !empty($post['accepts_cnam']) ? 1 : 0;
        $open247      = !empty($post['open_24_7']) ? 1 : 0;
        $hasEmergency = !empty($post['has_emergency']) ? 1 : 0;
        $description  = trim((string) ($post['description'] ?? ''));

        if (!array_key_exists($type, self::TYPES)) {
            $errors['type'] = 'Choisissez un type d\'établissement valide.';
        }

        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Le nom doit contenir au moins 2 caractères.';
        } elseif (mb_strlen($name) > 150) {
            $errors['name'] = 'Le nom ne peut pas dépasser 150 caractères.';
        }

        if (!in_array($governorate, AuthController::ALLOWED_GOVERNORATES, true)) {
            $errors['governorate'] = 'Choisissez un gouvernorat valide.';
        }

        if (mb_strlen($address) < 5) {
            $errors['address'] = 'L\'adresse doit contenir au moins 5 caractères.';
        } elseif (mb_strlen($address) > 255) {
            $errors['address'] = 'L\'adresse ne peut pas dépasser 255 caractères.';
        }

        if (!preg_match('/^[2-9][0-9]{7}$/', $phone)) {
            $errors['phone'] = 'Numéro tunisien invalide (8 chiffres, commençant par 2 à 9).';
        }

        array_push($errors, ...self::checkFormat([
            'Nom' => ['label', $name],
            'Adresse' => ['label', $address],
            'Horaires' => ['chars', $openingHours, 120],
            'Description' => ['text', $description],
        ]));
        if (mb_strlen($openingHours) > 120) {
            $errors['opening_hours'] = 'Les horaires ne peuvent pas dépasser 120 caractères.';
        }

        $latitude = null;
        $longitude = null;
        if (($latRaw !== '') xor ($lngRaw !== '')) {
            $errors['latitude'] = 'Renseignez la latitude et la longitude ensemble.';
            $errors['longitude'] = 'Renseignez la latitude et la longitude ensemble.';
        } else {
            if ($latRaw !== '') {
                if (!is_numeric($latRaw) || !is_finite((float) $latRaw) || (float) $latRaw < -90 || (float) $latRaw > 90) {
                    $errors['latitude'] = 'La latitude doit être comprise entre -90 et 90.';
                } else {
                    $latitude = (float) $latRaw;
                }
            }
            if ($lngRaw !== '') {
                if (!is_numeric($lngRaw) || !is_finite((float) $lngRaw) || (float) $lngRaw < -180 || (float) $lngRaw > 180) {
                    $errors['longitude'] = 'La longitude doit être comprise entre -180 et 180.';
                } else {
                    $longitude = (float) $lngRaw;
                }
            }
        }

        if (mb_strlen($description) > 500) {
            $errors['description'] = 'La description ne peut pas dépasser 500 caractères.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $actorId = $ownerId ?? (int) ($_SESSION['user_id'] ?? 0);

        if ($facilityId === 0) {
            $stmt = $this->db->prepare(
                'INSERT INTO facilities
                    (owner_id, type, name, governorate, address, phone,
                     latitude, longitude, opening_hours, accepts_cnam,
                     open_24_7, has_emergency, description)
                 VALUES
                    (:owner_id, :type, :name, :gov, :address, :phone,
                     :lat, :lng, :hours, :cnam,
                     :h24, :emergency, :desc)'
            );
            $stmt->execute([
                ':owner_id'  => $ownerId,
                ':type'      => $type,
                ':name'      => $name,
                ':gov'       => $governorate,
                ':address'   => $address,
                ':phone'     => $phone,
                ':lat'       => $latitude,
                ':lng'       => $longitude,
                ':hours'     => $openingHours,
                ':cnam'      => $acceptsCnam,
                ':h24'       => $open247,
                ':emergency' => $hasEmergency,
                ':desc'      => $description,
            ]);

            if ($actorId > 0) {
                $this->auth->logHistory($actorId, 'FACILITY_CREATE', "Établissement créé : {$name}");
            }

            return ['success' => true, 'message' => "L'établissement « {$name} » a été créé."];
        }

        // Vérification d'existence et de propriété
        if ($ownerId !== null) {
            $check = $this->db->prepare('SELECT id FROM facilities WHERE id = :id AND owner_id = :owner_id');
            $check->execute([':id' => $facilityId, ':owner_id' => $ownerId]);
        } else {
            $check = $this->db->prepare('SELECT id FROM facilities WHERE id = :id');
            $check->execute([':id' => $facilityId]);
        }

        if ($check->fetchColumn() === false) {
            return ['success' => false, 'errors' => ['global' => 'Établissement introuvable ou accès refusé.']];
        }

        $stmt = $this->db->prepare(
            'UPDATE facilities
             SET type = :type,
                 name = :name,
                 governorate = :gov,
                 address = :address,
                 phone = :phone,
                 latitude = :lat,
                 longitude = :lng,
                 opening_hours = :hours,
                 accepts_cnam = :cnam,
                 open_24_7 = :h24,
                 has_emergency = :emergency,
                 description = :desc
             WHERE id = :id'
        );
        $stmt->execute([
            ':type'      => $type,
            ':name'      => $name,
            ':gov'       => $governorate,
            ':address'   => $address,
            ':phone'     => $phone,
            ':lat'       => $latitude,
            ':lng'       => $longitude,
            ':hours'     => $openingHours,
            ':cnam'      => $acceptsCnam,
            ':h24'       => $open247,
            ':emergency' => $hasEmergency,
            ':desc'      => $description,
            ':id'        => $facilityId,
        ]);

        if ($actorId > 0) {
            $this->auth->logHistory($actorId, 'FACILITY_UPDATE', "Établissement modifié : {$name}");
        }

        return ['success' => true, 'message' => "L'établissement « {$name} » a été mis à jour."];
    }

    /**
     * Supprime un établissement (et ses gardes en cascade).
     * $ownerId = null : admin.
     */
    public function deleteFacility(int $id, ?int $ownerId): array
    {
        if ($id <= 0) {
            return ['success' => false, 'errors' => ['global' => 'Identifiant invalide.']];
        }

        if ($ownerId !== null) {
            $stmt = $this->db->prepare('SELECT name FROM facilities WHERE id = :id AND owner_id = :owner_id');
            $stmt->execute([':id' => $id, ':owner_id' => $ownerId]);
        } else {
            $stmt = $this->db->prepare('SELECT name FROM facilities WHERE id = :id');
            $stmt->execute([':id' => $id]);
        }

        $name = $stmt->fetchColumn();
        if ($name === false) {
            return ['success' => false, 'errors' => ['global' => 'Établissement introuvable ou suppression non autorisée.']];
        }

        $this->db->prepare('DELETE FROM facilities WHERE id = :id')->execute([':id' => $id]);

        $actorId = $ownerId ?? (int) ($_SESSION['user_id'] ?? 0);
        if ($actorId > 0) {
            $this->auth->logHistory($actorId, 'FACILITY_DELETE', "Établissement supprimé : {$name} (#{$id})");
        }

        return ['success' => true, 'message' => "L'établissement « {$name} » a été supprimé."];
    }

    // -------------------------------------------------------------------------
    // ÉCRITURE : GARDES DE PHARMACIE
    // -------------------------------------------------------------------------

    /**
     * Crée ou modifie (duty_id > 0) une garde de pharmacie.
     * $ownerId = null : admin.
     */
    public function saveDuty(array $post, ?int $ownerId): array
    {
        $errors = [];

        $dutyId     = (int) ($post['duty_id'] ?? 0);
        $facilityId = (int) ($post['facility_id'] ?? 0);
        $dutyDate   = trim((string) ($post['duty_date'] ?? ''));
        $dutyType   = trim((string) ($post['duty_type'] ?? ''));
        $startTime  = trim((string) ($post['start_time'] ?? ''));
        $endTime    = trim((string) ($post['end_time'] ?? ''));
        $notes      = trim((string) ($post['notes'] ?? ''));

        // Vérification de la pharmacie sélectionnée (et propriété si compte clinique)
        if ($facilityId <= 0) {
            $errors['facility_id'] = 'Choisissez une pharmacie.';
        } else {
            if ($ownerId !== null) {
                $facStmt = $this->db->prepare(
                    "SELECT id FROM facilities WHERE id = :id AND type = 'pharmacy' AND owner_id = :owner_id"
                );
                $facStmt->execute([':id' => $facilityId, ':owner_id' => $ownerId]);
            } else {
                $facStmt = $this->db->prepare(
                    "SELECT id FROM facilities WHERE id = :id AND type = 'pharmacy'"
                );
                $facStmt->execute([':id' => $facilityId]);
            }
            if ($facStmt->fetchColumn() === false) {
                $errors['facility_id'] = 'Pharmacie introuvable ou non autorisée.';
            }
        }

        // Validation de la date (AAAA-MM-JJ) : pas de date passée en création
        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $dutyDate);
        if ($dutyDate === '' || $parsedDate === false || $parsedDate->format('Y-m-d') !== $dutyDate) {
            $errors['duty_date'] = 'Date de garde invalide (format AAAA-MM-JJ requis).';
        } elseif ($dutyId === 0 && $dutyDate < date('Y-m-d')) {
            $errors['duty_date'] = 'La date d\'une nouvelle garde ne peut pas être dans le passé.';
        }

        if (!array_key_exists($dutyType, self::DUTY_TYPES)) {
            $errors['duty_type'] = 'Choisissez un type de garde valide.';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $startTime)) {
            $errors['start_time'] = 'Heure de début invalide (format HH:MM).';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $endTime)) {
            $errors['end_time'] = 'Heure de fin invalide (format HH:MM).';
        }

        if (!isset($errors['start_time'], $errors['end_time'])) {
            $sCmp = substr($startTime, 0, 5);
            $eCmp = substr($endTime, 0, 5);
            if ($sCmp === $eCmp) {
                $errors['end_time'] = 'L\'heure de fin doit être différente de l\'heure de début.';
            } elseif ($dutyType !== 'nuit' && $eCmp < $sCmp) {
                $errors['end_time'] = 'Pour une garde de jour, l\'heure de fin doit être postérieure à l\'heure de début.';
            }
        }

        if (mb_strlen($notes) > 200) {
            $errors['notes'] = 'Les notes ne peuvent pas dépasser 200 caractères.';
        }
        array_push($errors, ...self::checkFormat([
            'Notes' => ['text', $notes, 200],
        ]));

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        $startSql = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $endSql   = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        // Unicité (facility_id, duty_date, duty_type)
        $dupSql = 'SELECT id FROM pharmacy_duties
                   WHERE facility_id = :fid AND duty_date = :d AND duty_type = :t';
        $dupParams = [':fid' => $facilityId, ':d' => $dutyDate, ':t' => $dutyType];
        if ($dutyId > 0) {
            $dupSql .= ' AND id != :excl';
            $dupParams[':excl'] = $dutyId;
        }
        $dupStmt = $this->db->prepare($dupSql);
        $dupStmt->execute($dupParams);
        if ($dupStmt->fetchColumn() !== false) {
            return ['success' => false, 'errors' => [
                'duty_date' => 'Cette pharmacie a déjà une garde de ce type à cette date.',
            ]];
        }

        $actorId = $ownerId ?? (int) ($_SESSION['user_id'] ?? 0);

        if ($dutyId === 0) {
            $stmt = $this->db->prepare(
                'INSERT INTO pharmacy_duties (facility_id, duty_date, duty_type, start_time, end_time, notes)
                 VALUES (:fid, :d, :t, :start, :end, :notes)'
            );
            $stmt->execute([
                ':fid'   => $facilityId,
                ':d'     => $dutyDate,
                ':t'     => $dutyType,
                ':start' => $startSql,
                ':end'   => $endSql,
                ':notes' => $notes,
            ]);

            if ($actorId > 0) {
                $this->auth->logHistory($actorId, 'DUTY_CREATE', "Garde planifiée le {$dutyDate} ({$dutyType})");
            }

            return ['success' => true, 'message' => 'La garde a été ajoutée au planning.'];
        }

        // Vérification d'appartenance de la garde existante
        if ($ownerId !== null) {
            $ownStmt = $this->db->prepare(
                'SELECT pd.id
                 FROM pharmacy_duties pd
                 JOIN facilities f ON f.id = pd.facility_id
                 WHERE pd.id = :id AND f.owner_id = :owner_id'
            );
            $ownStmt->execute([':id' => $dutyId, ':owner_id' => $ownerId]);
        } else {
            $ownStmt = $this->db->prepare('SELECT id FROM pharmacy_duties WHERE id = :id');
            $ownStmt->execute([':id' => $dutyId]);
        }

        if ($ownStmt->fetchColumn() === false) {
            return ['success' => false, 'errors' => ['global' => 'Garde introuvable ou accès refusé.']];
        }

        $stmt = $this->db->prepare(
            'UPDATE pharmacy_duties
             SET facility_id = :fid,
                 duty_date = :d,
                 duty_type = :t,
                 start_time = :start,
                 end_time = :end,
                 notes = :notes
             WHERE id = :id'
        );
        $stmt->execute([
            ':fid'   => $facilityId,
            ':d'     => $dutyDate,
            ':t'     => $dutyType,
            ':start' => $startSql,
            ':end'   => $endSql,
            ':notes' => $notes,
            ':id'    => $dutyId,
        ]);

        if ($actorId > 0) {
            $this->auth->logHistory($actorId, 'DUTY_UPDATE', "Garde #{$dutyId} modifiée ({$dutyDate})");
        }

        return ['success' => true, 'message' => 'La garde a été mise à jour.'];
    }

    /**
     * Supprime une garde. $ownerId = null : admin.
     */
    public function deleteDuty(int $id, ?int $ownerId): array
    {
        if ($id <= 0) {
            return ['success' => false, 'errors' => ['global' => 'Identifiant invalide.']];
        }

        if ($ownerId !== null) {
            $stmt = $this->db->prepare(
                'SELECT pd.id
                 FROM pharmacy_duties pd
                 JOIN facilities f ON f.id = pd.facility_id
                 WHERE pd.id = :id AND f.owner_id = :owner_id'
            );
            $stmt->execute([':id' => $id, ':owner_id' => $ownerId]);
        } else {
            $stmt = $this->db->prepare('SELECT id FROM pharmacy_duties WHERE id = :id');
            $stmt->execute([':id' => $id]);
        }

        if ($stmt->fetchColumn() === false) {
            return ['success' => false, 'errors' => ['global' => 'Garde introuvable ou suppression non autorisée.']];
        }

        $this->db->prepare('DELETE FROM pharmacy_duties WHERE id = :id')->execute([':id' => $id]);

        $actorId = $ownerId ?? (int) ($_SESSION['user_id'] ?? 0);
        if ($actorId > 0) {
            $this->auth->logHistory($actorId, 'DUTY_DELETE', "Garde #{$id} supprimée");
        }

        return ['success' => true, 'message' => 'La garde a été supprimée du planning.'];
    }
}
