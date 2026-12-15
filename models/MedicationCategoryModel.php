<?php

declare(strict_types=1);

/**
 * MedicationCategoryModel — Entité « Classe thérapeutique » (table medication_categories)
 */
class MedicationCategoryModel
{
    public function __construct(
        private int $id = 0,
        private string $name = '',
        private string $description = '',
        // Colonnes lues par jointure (JOIN)
        private int $medicationCount = 0,
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getMedicationCount(): int { return $this->medicationCount; }
    public function setMedicationCount(int $medicationCount): void { $this->medicationCount = $medicationCount; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            name: (string) ($row['name'] ?? ''),
            description: (string) ($row['description'] ?? ''),
            medicationCount: (int) ($row['medication_count'] ?? 0),
        );
    }
}
