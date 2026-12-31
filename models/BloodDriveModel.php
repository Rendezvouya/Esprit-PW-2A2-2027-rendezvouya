<?php

declare(strict_types=1);

/**
 * BloodDriveModel — Entité « Collecte de sang » (table blood_drives)
 */
class BloodDriveModel
{
    public function __construct(
        private int $id = 0,
        private string $title = '',
        private string $governorate = '',
        private string $address = '',
        private string $driveDate = '',
        private string $startTime = '',
        private string $endTime = '',
        private int $capacity = 0,
        private string $description = '',
        private int $registeredCount = 0,
        private ?int $centerId = null,
        private string $centerName = '',
        private string $centerPhone = '',
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getGovernorate(): string { return $this->governorate; }
    public function setGovernorate(string $governorate): void { $this->governorate = $governorate; }

    public function getAddress(): string { return $this->address; }
    public function setAddress(string $address): void { $this->address = $address; }

    public function getDriveDate(): string { return $this->driveDate; }
    public function setDriveDate(string $driveDate): void { $this->driveDate = $driveDate; }

    public function getStartTime(): string { return $this->startTime; }
    public function setStartTime(string $startTime): void { $this->startTime = $startTime; }

    public function getEndTime(): string { return $this->endTime; }
    public function setEndTime(string $endTime): void { $this->endTime = $endTime; }

    public function getCapacity(): int { return $this->capacity; }
    public function setCapacity(int $capacity): void { $this->capacity = $capacity; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getRegisteredCount(): int { return $this->registeredCount; }

    public function getCenterId(): ?int { return $this->centerId; }
    public function setCenterId(?int $centerId): void { $this->centerId = $centerId; }

    public function getCenterName(): string { return $this->centerName; }
    public function getCenterPhone(): string { return $this->centerPhone; }

    public function getPlacesLeft(): int { return max(0, $this->capacity - $this->registeredCount); }

    /** « 14/01/2027 de 09:00 à 15:00 » */
    public function getSchedule(): string
    {
        return date('d/m/Y', (int) strtotime($this->driveDate)) . " de {$this->startTime} à {$this->endTime}";
    }

    /** Une collecte est terminée dès que son heure de fin est passée. */
    public function isOver(?string $now = null): bool
    {
        return "{$this->driveDate} {$this->endTime}" <= ($now ?? date('Y-m-d H:i'));
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['id'] ?? 0),
            (string) ($row['title'] ?? ''),
            (string) ($row['governorate'] ?? ''),
            (string) ($row['address'] ?? ''),
            (string) ($row['drive_date'] ?? ''),
            substr((string) ($row['start_time'] ?? ''), 0, 5),
            substr((string) ($row['end_time'] ?? ''), 0, 5),
            (int) ($row['capacity'] ?? 0),
            (string) ($row['description'] ?? ''),
            (int) ($row['registered_count'] ?? 0),
            isset($row['center_id']) && $row['center_id'] !== '' ? (int) $row['center_id'] : null,
            (string) ($row['center_name'] ?? ''),
            (string) ($row['center_phone'] ?? ''),
        );
    }
}
