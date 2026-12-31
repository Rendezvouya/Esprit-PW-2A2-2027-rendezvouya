<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/BloodCenterModel.php';
require_once __DIR__ . '/../models/BloodDriveModel.php';
require_once __DIR__ . '/../models/BloodRegistrationModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * BloodDriveController — Don du sang : blood_registrations JOIN blood_drives
 * Un donneur n'a pas de compte : il retrouve son inscription avec son code et son téléphone.
 */
class BloodDriveController extends Controller
{
    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Inconnu'];
    public const MIN_AGE = 18;
    public const MAX_AGE = 65;
    public const MAX_CAPACITY = 500;

    /**
     * Centres permanents réels. Adresses : cnts.tn et liste des centres (tounsidon.tn), positions : OpenStreetMap,
     * relevées le 30/12/2026. Téléphone vide si les deux sources ne donnent pas le même numéro.
     */
    public const CENTERS = [
        ['name' => 'Centre national de transfusion sanguine', 'gov' => 'Tunis', 'address' => 'Rue Djebel Lakhdar, 1006 Tunis', 'phone' => '71 573 884', 'lat' => 36.8052, 'lng' => 10.1578,
         'url' => 'http://www.cnts.tn/index.php/contactez-nous'],
        ['name' => 'Centre régional de Sousse', 'gov' => 'Sousse', 'address' => 'Hôpital Farhat Hached, 4000 Sousse', 'phone' => '73 214 200', 'lat' => 35.8293, 'lng' => 10.6275,
         'url' => 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-sousse'],
        ['name' => 'Centre régional de Sfax', 'gov' => 'Sfax', 'address' => 'Angle Majida Boulila et route El Aïn, 3003 Sfax', 'phone' => '74 245 462', 'lat' => 34.7417, 'lng' => 10.7520,
         'url' => 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-sfax'],
        ['name' => 'Centre régional de Jendouba', 'gov' => 'Jendouba', 'address' => 'Hôpital régional, 8100 Jendouba', 'phone' => '78 604 558', 'lat' => 36.5139, 'lng' => 8.7579,
         'url' => 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-jendouba'],
        ['name' => 'Centre régional de Gabès', 'gov' => 'Gabès', 'address' => 'À côté de l\'hôpital régional, Gabès', 'phone' => '', 'lat' => 33.8633, 'lng' => 10.1149,
         'url' => 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-gabes'],
        ['name' => 'Centre régional de Gafsa', 'gov' => 'Gafsa', 'address' => 'Eddouali, à côté de l\'hôpital régional Houcine Bouzaiene, Gafsa', 'phone' => '', 'lat' => 34.4198, 'lng' => 8.7960,
         'url' => 'http://www.cnts.tn/index.php/le-cnts/les-centres-regionaux/crts-gafsa'],
    ];

    private const SELECT_DRIVES =
        'SELECT d.*, c.name AS center_name, c.phone AS center_phone, COUNT(r.id) AS registered_count
         FROM blood_drives d
         LEFT JOIN blood_centers c ON c.id = d.center_id
         LEFT JOIN blood_registrations r ON r.drive_id = d.id';

    private const SELECT_REGISTRATIONS =
        'SELECT r.*, d.center_id, d.title, d.governorate, d.address, d.drive_date, d.start_time, d.end_time, d.capacity,
                c.name AS center_name, c.phone AS center_phone
         FROM blood_registrations r
         JOIN blood_drives d ON r.drive_id = d.id
         LEFT JOIN blood_centers c ON c.id = d.center_id';

    private const SELECT_CENTERS =
        'SELECT c.*, COUNT(d.id) AS drive_count
         FROM blood_centers c
         LEFT JOIN blood_drives d ON d.center_id = c.id';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // -------------------------------------------------------------------------
    // COLLECTES
    // -------------------------------------------------------------------------

    /**
     * @param bool $onlyUpcoming true pour le Front Office : les collectes terminées sont cachées
     * @return BloodDriveModel[]
     */
    public function getDrives(string $governorate = '', bool $onlyUpcoming = false): array
    {
        $where = [];
        $params = [];
        if ($governorate !== '') {
            $where[] = 'd.governorate = :gov';
            $params[':gov'] = $governorate;
        }
        if ($onlyUpcoming) {
            $where[] = 'TIMESTAMP(d.drive_date, d.end_time) > :now';
            $params[':now'] = date('Y-m-d H:i:s');
        }

        $stmt = $this->db->prepare(
            self::SELECT_DRIVES . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' GROUP BY d.id ORDER BY d.drive_date ' . ($onlyUpcoming ? 'ASC' : 'DESC') . ', d.start_time ASC'
        );
        $stmt->execute($params);
        return array_map(
            static fn (array $row): BloodDriveModel => BloodDriveModel::fromArray($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findDrive(int $id): ?BloodDriveModel
    {
        $stmt = $this->db->prepare(self::SELECT_DRIVES . ' WHERE d.id = :id GROUP BY d.id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? BloodDriveModel::fromArray($row) : null;
    }

    /** @return BloodCenterModel[] */
    public function getCenters(): array
    {
        $stmt = $this->db->query(self::SELECT_CENTERS . ' GROUP BY c.id ORDER BY c.governorate ASC, c.name ASC');
        return array_map(
            static fn (array $row): BloodCenterModel => BloodCenterModel::fromArray($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findCenter(int $id): ?BloodCenterModel
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(self::SELECT_CENTERS . ' WHERE c.id = :id GROUP BY c.id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? BloodCenterModel::fromArray($row) : null;
    }

    public function saveCenter(array $post): array
    {
        $id = (int) ($post['center_id'] ?? 0);
        $existing = $id > 0 ? $this->findCenter($id) : null;
        if ($id > 0 && $existing === null) {
            return ['success' => false, 'errors' => ['Centre introuvable.']];
        }

        $name = trim((string) ($post['name'] ?? ''));
        $gov  = trim((string) ($post['governorate'] ?? ''));
        $addr = trim((string) ($post['address'] ?? ''));
        $phone = trim((string) ($post['phone'] ?? ''));
        $url  = trim((string) ($post['url'] ?? ''));
        $lat  = trim((string) ($post['latitude'] ?? ''));
        $lng  = trim((string) ($post['longitude'] ?? ''));

        $errors = [];
        if (mb_strlen($name) < 4 || mb_strlen($name) > 150) {
            $errors['name'] = 'Le nom du centre doit contenir entre 4 et 150 caractères.';
        }
        if (!in_array($gov, AuthController::ALLOWED_GOVERNORATES, true)) {
            $errors['governorate'] = 'Choisissez un gouvernorat de la liste.';
        }
        if (mb_strlen($addr) < 5 || mb_strlen($addr) > 200) {
            $errors['address'] = 'L\'adresse doit contenir entre 5 et 200 caractères.';
        }
        if ($phone !== '' && preg_match('/\A[0-9 ]{8,15}\z/', $phone) !== 1) {
            $errors['phone'] = 'Téléphone invalide.';
        }
        if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) {
            $errors['url'] = 'URL invalide.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $params = [
            ':name'  => $name,
            ':gov'   => $gov,
            ':addr'  => $addr,
            ':phone' => $phone,
            ':lat'   => $lat !== '' && is_numeric($lat) ? (float) $lat : null,
            ':lng'   => $lng !== '' && is_numeric($lng) ? (float) $lng : null,
            ':url'   => $url,
        ];
        if ($existing === null) {
            $this->db->prepare(
                'INSERT INTO blood_centers (name, governorate, address, phone, latitude, longitude, url)
                 VALUES (:name, :gov, :addr, :phone, :lat, :lng, :url)'
            )->execute($params);
            return ['success' => true, 'message' => "Centre « {$name} » ajouté."];
        }

        $this->db->prepare(
            'UPDATE blood_centers
             SET name = :name, governorate = :gov, address = :addr, phone = :phone, latitude = :lat, longitude = :lng, url = :url
             WHERE id = :id'
        )->execute($params + [':id' => $id]);
        return ['success' => true, 'message' => "Centre « {$name} » modifié."];
    }

    public function deleteCenter(int $id): array
    {
        $center = $this->findCenter($id);
        if ($center === null) {
            return ['success' => false, 'errors' => ['Centre introuvable.']];
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM blood_drives WHERE center_id = :id AND TIMESTAMP(drive_date, end_time) > :now'
        );
        $stmt->execute([':id' => $id, ':now' => date('Y-m-d H:i:s')]);
        $upcoming = (int) $stmt->fetchColumn();
        if ($upcoming > 0) {
            return ['success' => false, 'errors' => ["Impossible de supprimer ce centre : {$upcoming} collecte(s) à venir y sont rattachées."]];
        }
        $this->db->prepare('DELETE FROM blood_centers WHERE id = :id')->execute([':id' => $id]);
        return ['success' => true, 'message' => "Centre « {$center->getName()} » supprimé."];
    }

    /** Crée ou modifie (drive_id > 0) une collecte. */
    public function saveDrive(array $post): array
    {
        $id = (int) ($post['drive_id'] ?? 0);
        $centerId = (int) ($post['center_id'] ?? 0);
        $values = [
            ':center_id' => $centerId > 0 ? $centerId : null,
            ':title'     => trim((string) ($post['title'] ?? '')),
            ':gov'       => trim((string) ($post['governorate'] ?? '')),
            ':address'   => trim((string) ($post['address'] ?? '')),
            ':date'      => trim((string) ($post['drive_date'] ?? '')),
            ':start'     => trim((string) ($post['start_time'] ?? '')),
            ':end'       => trim((string) ($post['end_time'] ?? '')),
            ':capacity'  => (int) ($post['capacity'] ?? 0),
            ':desc'      => trim((string) ($post['description'] ?? '')),
        ];

        $existing = $id > 0 ? $this->findDrive($id) : null;
        if ($id > 0 && $existing === null) {
            return ['success' => false, 'errors' => ['Collecte introuvable.']];
        }

        $errors = [];
        $isTime = static fn (string $time): bool => preg_match('/\A([01][0-9]|2[0-3]):[0-5][0-9]\z/', $time) === 1;
        if (mb_strlen($values[':title']) < 4 || mb_strlen($values[':title']) > 150) {
            $errors['title'] = 'Le titre doit contenir entre 4 et 150 caractères.';
        } elseif ($format = self::checkFormat(['Titre' => ['label', $values[':title']]])) {
            $errors['title'] = reset($format);
        }
        if (!in_array($values[':gov'], AuthController::ALLOWED_GOVERNORATES, true)) {
            $errors['governorate'] = 'Choisissez un gouvernorat de la liste.';
        }
        if (mb_strlen($values[':address']) < 5 || mb_strlen($values[':address']) > 200) {
            $errors['address'] = 'L\'adresse doit contenir entre 5 et 200 caractères.';
        } elseif ($format = self::checkFormat(['Adresse' => ['label', $values[':address']]])) {
            $errors['address'] = reset($format);
        }
        if (!self::isDate($values[':date'])) {
            $errors['drive_date'] = 'Date invalide.';
        } elseif ($values[':date'] < date('Y-m-d') && $values[':date'] !== $existing?->getDriveDate()) {
            $errors['drive_date'] = 'La date ne peut pas être dans le passé.';
        }
        if (!$isTime($values[':start']) || !$isTime($values[':end'])) {
            $errors['end_time'] = 'Horaires invalides (format HH:MM).';
        } elseif ($values[':end'] <= $values[':start']) {
            $errors['end_time'] = 'L\'heure de fin doit être après l\'heure de début.';
        }
        if ($centerId > 0 && $this->findCenter($centerId) === null) {
            $errors['center_id'] = 'Centre CNTS invalide.';
        }
        if ($values[':capacity'] < 1 || $values[':capacity'] > self::MAX_CAPACITY) {
            $errors['capacity'] = 'Le nombre de places doit être compris entre 1 et ' . self::MAX_CAPACITY . '.';
        }
        if ($format = self::checkFormat(['Description' => ['text', $values[':desc'], 500]])) {
            $errors['description'] = reset($format);
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($existing === null) {
            $this->db->prepare(
                'INSERT INTO blood_drives (center_id, title, governorate, address, drive_date, start_time, end_time, capacity, description)
                 VALUES (:center_id, :title, :gov, :address, :date, :start, :end, :capacity, :desc)'
            )->execute($values);
            return ['success' => true, 'message' => "Collecte « {$values[':title']} » créée."];
        }

        $this->db->beginTransaction();
        try {
            // Règle métier : jamais moins de places que de donneurs déjà inscrits
            $registered = $this->lockDrive($id)?->getRegisteredCount() ?? 0;
            if ($values[':capacity'] < $registered) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['capacity' => "Il y a déjà {$registered} inscrit(s) : impossible de descendre en dessous."]];
            }
            $this->db->prepare(
                'UPDATE blood_drives
                 SET center_id = :center_id, title = :title, governorate = :gov, address = :address, drive_date = :date,
                     start_time = :start, end_time = :end, capacity = :capacity, description = :desc
                 WHERE id = :id'
            )->execute($values + [':id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['success' => true, 'message' => "Collecte « {$values[':title']} » modifiée."];
    }

    /** Supprime la collecte et, par la clé étrangère, ses inscriptions. */
    public function deleteDrive(int $id): array
    {
        $drive = $this->findDrive($id);
        if ($drive === null) {
            return ['success' => false, 'errors' => ['Collecte introuvable.']];
        }
        $this->db->prepare('DELETE FROM blood_drives WHERE id = :id')->execute([':id' => $id]);
        return ['success' => true, 'message' => "Collecte « {$drive->getTitle()} » supprimée, avec {$drive->getRegisteredCount()} inscription(s)."];
    }

    // -------------------------------------------------------------------------
    // INSCRIPTIONS
    // -------------------------------------------------------------------------

    /** @return BloodRegistrationModel[] */
    public function getRegistrations(int $driveId = 0): array
    {
        $stmt = $this->db->prepare(
            self::SELECT_REGISTRATIONS . ($driveId > 0 ? ' WHERE r.drive_id = :drive' : '')
            . ' ORDER BY d.drive_date DESC, r.full_name ASC'
        );
        $stmt->execute($driveId > 0 ? [':drive' => $driveId] : []);
        return array_map(
            static fn (array $row): BloodRegistrationModel => BloodRegistrationModel::fromArray($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function findRegistration(int $id): ?BloodRegistrationModel
    {
        $stmt = $this->db->prepare(self::SELECT_REGISTRATIONS . ' WHERE r.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? BloodRegistrationModel::fromArray($row) : null;
    }

    /** Accès du donneur : le code ET le téléphone doivent correspondre. */
    public function findRegistrationByCode(string $code, string $phone): ?BloodRegistrationModel
    {
        $stmt = $this->db->prepare(self::SELECT_REGISTRATIONS . ' WHERE r.code = :code AND r.phone = :phone');
        $stmt->execute([':code' => strtoupper(trim($code)), ':phone' => (string) preg_replace('/\s+/', '', $phone)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? BloodRegistrationModel::fromArray($row) : null;
    }

    /**
     * Crée ($id = 0) ou modifie une inscription. Seul l'admin peut la déplacer vers une autre collecte.
     * Règles métier : collecte non terminée, places limitées, un téléphone par collecte, donneur de 18 à 65 ans.
     */
    public function saveRegistration(array $post, int $id = 0, bool $isAdmin = false): array
    {
        $existing = $id > 0 ? $this->findRegistration($id) : null;
        if ($id > 0 && $existing === null) {
            return ['success' => false, 'errors' => ['Inscription introuvable.']];
        }
        if ($existing !== null && !$isAdmin && $existing->getDrive()->isOver()) {
            return ['success' => false, 'errors' => ['Cette collecte est terminée : l\'inscription ne peut plus être modifiée.']];
        }

        $driveId = $existing !== null && !$isAdmin ? $existing->getDriveId() : (int) ($post['drive_id'] ?? 0);
        $isNewPlace = $driveId !== $existing?->getDriveId();
        $values = [
            ':name'  => trim((string) ($post['full_name'] ?? '')),
            ':phone' => (string) preg_replace('/\s+/', '', (string) ($post['phone'] ?? '')),
            ':birth' => trim((string) ($post['birth_date'] ?? '')),
            ':group' => (string) ($post['blood_group'] ?? ''),
        ];

        $this->db->beginTransaction();
        try {
            // Collecte verrouillée : deux donneurs ne prennent pas la dernière place en même temps
            $drive = $this->lockDrive($driveId);
            $errors = $drive === null
                ? ['drive_id' => 'Choisissez une collecte de la liste.']
                : self::checkDonor($values[':name'], $values[':phone'], $values[':birth'], $values[':group'], $drive->getDriveDate());
            if ($drive !== null && $isNewPlace && $drive->isOver()) {
                $errors['drive_id'] = 'Cette collecte est terminée : les inscriptions sont fermées.';
            } elseif ($drive !== null && $isNewPlace && $drive->getPlacesLeft() === 0) {
                $errors['drive_id'] = 'Cette collecte est complète.';
            }

            $twin = $this->db->prepare('SELECT id FROM blood_registrations WHERE drive_id = :drive AND phone = :phone AND id <> :id');
            $twin->execute([':drive' => $driveId, ':phone' => $values[':phone'], ':id' => $id]);
            if ($twin->fetchColumn() !== false) {
                $errors['phone'] = 'Ce numéro est déjà inscrit à cette collecte.';
            }
            if (!empty($errors)) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => $errors];
            }

            if ($existing === null) {
                $code = self::generateCode();
                $this->db->prepare(
                    'INSERT INTO blood_registrations (drive_id, code, full_name, phone, birth_date, blood_group)
                     VALUES (:drive, :code, :name, :phone, :birth, :group)'
                )->execute($values + [':drive' => $driveId, ':code' => $code]);
                $id = (int) $this->db->lastInsertId();
            } else {
                $code = $existing->getCode();
                $this->db->prepare(
                    'UPDATE blood_registrations
                     SET drive_id = :drive, full_name = :name, phone = :phone, birth_date = :birth, blood_group = :group
                     WHERE id = :id'
                )->execute($values + [':drive' => $driveId, ':id' => $id]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return [
            'success' => true,
            'id'      => $id,
            'message' => $existing === null ? "Inscription enregistrée. Code : {$code}." : "Inscription {$code} modifiée.",
        ];
    }

    public function deleteRegistration(int $id, bool $isAdmin = false): array
    {
        $registration = $this->findRegistration($id);
        if ($registration === null) {
            return ['success' => false, 'errors' => ['Inscription introuvable.']];
        }
        if (!$isAdmin && $registration->getDrive()->isOver()) {
            return ['success' => false, 'errors' => ['Cette collecte est terminée : l\'inscription ne peut plus être annulée.']];
        }
        $this->db->prepare('DELETE FROM blood_registrations WHERE id = :id')->execute([':id' => $id]);
        return ['success' => true, 'message' => "Inscription {$registration->getCode()} annulée."];
    }

    // -------------------------------------------------------------------------
    // RÈGLES
    // -------------------------------------------------------------------------

    /**
     * Contrôle de saisie d'un donneur ; son âge compte le jour de la collecte.
     * @return array<string, string> champ => message
     */
    public static function checkDonor(string $name, string $phone, string $birthDate, string $bloodGroup, string $driveDate): array
    {
        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['full_name'] = 'Le nom complet doit contenir entre 3 et 120 caractères.';
        } elseif ($format = self::checkFormat(['Nom complet' => ['name', $name]])) {
            $errors['full_name'] = reset($format);
        }
        if (preg_match('/\A[2-9][0-9]{7}\z/', $phone) !== 1) {
            $errors['phone'] = 'Téléphone invalide (8 chiffres, commençant par 2 à 9).';
        }
        if (!self::isDate($birthDate) || $birthDate > $driveDate || $birthDate > date('Y-m-d')) {
            $errors['birth_date'] = 'Date de naissance invalide.';
        } else {
            $diff = (new DateTimeImmutable($birthDate))->diff(new DateTimeImmutable($driveDate));
            if ($diff->invert !== 0 || $diff->y < self::MIN_AGE || $diff->y > self::MAX_AGE) {
                $errors['birth_date'] = 'Le donneur doit avoir entre ' . self::MIN_AGE . ' et ' . self::MAX_AGE . ' ans le jour de la collecte.';
            }
        }
        if (!in_array($bloodGroup, self::BLOOD_GROUPS, true)) {
            $errors['blood_group'] = 'Choisissez un groupe sanguin de la liste.';
        }
        return $errors;
    }

    private static function isDate(string $date): bool
    {
        return preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $m) === 1
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** 8 caractères sans 0/O ni 1/I, faciles à recopier. */
    private static function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $code;
    }

    /** Verrouille la collecte jusqu'à la fin de la transaction, puis la relit avec son nombre d'inscrits. */
    private function lockDrive(int $id): ?BloodDriveModel
    {
        $lock = $this->db->prepare('SELECT id FROM blood_drives WHERE id = :id FOR UPDATE');
        $lock->execute([':id' => $id]);
        return $lock->fetchColumn() === false ? null : $this->findDrive($id);
    }
}
