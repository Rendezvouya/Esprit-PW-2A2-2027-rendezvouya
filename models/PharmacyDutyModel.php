<?php

declare(strict_types=1);

/**
 * PharmacyDutyModel — Entité « Garde de pharmacie » (table pharmacy_duties)
 */
class PharmacyDutyModel
{
    public function __construct(
        private int $id = 0,
        private int $facilityId = 0,
        private string $dutyDate = '',
        private string $dutyType = '',
        private string $startTime = '',
        private string $endTime = '',
        private string $notes = '',
        // Colonnes lues par jointure (JOIN)
        private string $facilityName = '',
        private string $governorate = '',
        private string $address = '',
        private string $phone = '',
        private ?float $latitude = null,
        private ?float $longitude = null,
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getFacilityId(): int { return $this->facilityId; }
    public function setFacilityId(int $facilityId): void { $this->facilityId = $facilityId; }

    public function getDutyDate(): string { return $this->dutyDate; }
    public function setDutyDate(string $dutyDate): void { $this->dutyDate = $dutyDate; }

    public function getDutyType(): string { return $this->dutyType; }
    public function setDutyType(string $dutyType): void { $this->dutyType = $dutyType; }

    public function getStartTime(): string { return $this->startTime; }
    public function setStartTime(string $startTime): void { $this->startTime = $startTime; }

    public function getEndTime(): string { return $this->endTime; }
    public function setEndTime(string $endTime): void { $this->endTime = $endTime; }

    public function getNotes(): string { return $this->notes; }
    public function setNotes(string $notes): void { $this->notes = $notes; }

    public function getFacilityName(): string { return $this->facilityName; }
    public function setFacilityName(string $facilityName): void { $this->facilityName = $facilityName; }

    public function getGovernorate(): string { return $this->governorate; }
    public function setGovernorate(string $governorate): void { $this->governorate = $governorate; }

    public function getAddress(): string { return $this->address; }
    public function setAddress(string $address): void { $this->address = $address; }

    public function getPhone(): string { return $this->phone; }
    public function setPhone(string $phone): void { $this->phone = $phone; }

    public function getLatitude(): ?float { return $this->latitude; }
    public function setLatitude(?float $latitude): void { $this->latitude = $latitude; }

    public function getLongitude(): ?float { return $this->longitude; }
    public function setLongitude(?float $longitude): void { $this->longitude = $longitude; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            facilityId: (int) ($row['facility_id'] ?? 0),
            dutyDate: (string) ($row['duty_date'] ?? ''),
            dutyType: (string) ($row['duty_type'] ?? ''),
            startTime: substr((string) ($row['start_time'] ?? ''), 0, 5),
            endTime: substr((string) ($row['end_time'] ?? ''), 0, 5),
            notes: (string) ($row['notes'] ?? ''),
            facilityName: (string) ($row['facility_name'] ?? ''),
            governorate: (string) ($row['governorate'] ?? ''),
            address: (string) ($row['address'] ?? ''),
            phone: (string) ($row['phone'] ?? ''),
            latitude: isset($row['latitude']) ? (float) $row['latitude'] : null,
            longitude: isset($row['longitude']) ? (float) $row['longitude'] : null,
        );
    }
}
