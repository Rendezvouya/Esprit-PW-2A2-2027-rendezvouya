<?php

declare(strict_types=1);

require_once __DIR__ . '/BloodDriveModel.php';

/**
 * BloodRegistrationModel — Entité « Inscription d'un donneur » (table blood_registrations)
 */
class BloodRegistrationModel
{
    public function __construct(
        private int $id = 0,
        private int $driveId = 0,
        private string $code = '',
        private string $fullName = '',
        private string $phone = '',
        private string $birthDate = '',
        private string $bloodGroup = 'Inconnu',
        // Collecte lue par jointure (JOIN blood_drives)
        private ?BloodDriveModel $drive = null,
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getDriveId(): int { return $this->driveId; }
    public function setDriveId(int $driveId): void { $this->driveId = $driveId; }

    public function getCode(): string { return $this->code; }
    public function setCode(string $code): void { $this->code = $code; }

    public function getFullName(): string { return $this->fullName; }
    public function setFullName(string $fullName): void { $this->fullName = $fullName; }

    public function getPhone(): string { return $this->phone; }
    public function setPhone(string $phone): void { $this->phone = $phone; }

    public function getBirthDate(): string { return $this->birthDate; }
    public function setBirthDate(string $birthDate): void { $this->birthDate = $birthDate; }

    public function getBloodGroup(): string { return $this->bloodGroup; }
    public function setBloodGroup(string $bloodGroup): void { $this->bloodGroup = $bloodGroup; }

    public function getDrive(): BloodDriveModel { return $this->drive ?? new BloodDriveModel(); }

    /** Ligne de blood_registrations JOIN blood_drives. */
    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['id'] ?? 0),
            (int) ($row['drive_id'] ?? 0),
            (string) ($row['code'] ?? ''),
            (string) ($row['full_name'] ?? ''),
            (string) ($row['phone'] ?? ''),
            (string) ($row['birth_date'] ?? ''),
            (string) ($row['blood_group'] ?? 'Inconnu'),
            BloodDriveModel::fromArray(['id' => $row['drive_id'] ?? 0] + $row),
        );
    }
}
