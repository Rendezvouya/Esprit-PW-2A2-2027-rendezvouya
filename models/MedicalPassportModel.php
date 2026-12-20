<?php

declare(strict_types=1);

/**
 * MedicalPassportModel — Entité « Passeport médical » (table patient_passports)
 */
class MedicalPassportModel
{
    public function __construct(
        private int $id = 0,
        private int $userId = 0,
        private string $bloodGroup = 'Inconnu',
        private string $allergies = '',
        private string $chronicConditions = '',
        private string $currentMedications = '',
        private string $emergencyContactName = '',
        private string $emergencyContactPhone = '',
        private string $updatedAt = '',
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getBloodGroup(): string { return $this->bloodGroup; }
    public function setBloodGroup(string $bloodGroup): void { $this->bloodGroup = $bloodGroup; }

    public function getAllergies(): string { return $this->allergies; }
    public function setAllergies(string $allergies): void { $this->allergies = $allergies; }

    public function getChronicConditions(): string { return $this->chronicConditions; }
    public function setChronicConditions(string $chronicConditions): void { $this->chronicConditions = $chronicConditions; }

    public function getCurrentMedications(): string { return $this->currentMedications; }
    public function setCurrentMedications(string $currentMedications): void { $this->currentMedications = $currentMedications; }

    public function getEmergencyContactName(): string { return $this->emergencyContactName; }
    public function setEmergencyContactName(string $emergencyContactName): void { $this->emergencyContactName = $emergencyContactName; }

    public function getEmergencyContactPhone(): string { return $this->emergencyContactPhone; }
    public function setEmergencyContactPhone(string $emergencyContactPhone): void { $this->emergencyContactPhone = $emergencyContactPhone; }

    public function getUpdatedAt(): string { return $this->updatedAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            userId: (int) ($row['user_id'] ?? 0),
            bloodGroup: (string) ($row['blood_group'] ?? 'Inconnu'),
            allergies: (string) ($row['allergies'] ?? ''),
            chronicConditions: (string) ($row['chronic_conditions'] ?? ''),
            currentMedications: (string) ($row['current_medications'] ?? ''),
            emergencyContactName: (string) ($row['emergency_contact_name'] ?? ''),
            emergencyContactPhone: (string) ($row['emergency_contact_phone'] ?? ''),
            updatedAt: (string) ($row['updated_at'] ?? ''),
        );
    }
}
