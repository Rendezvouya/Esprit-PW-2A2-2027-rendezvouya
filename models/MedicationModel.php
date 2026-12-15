<?php

declare(strict_types=1);

/**
 * MedicationModel — Entité « Médicament » (table medications)
 */
class MedicationModel
{
    public function __construct(
        private int $id = 0,
        private int $categoryId = 0,
        private ?int $createdBy = null,
        private string $name = '',
        private string $activeIngredient = '',
        private string $dosage = '',
        private string $form = '',
        private string $laboratory = '',
        private bool $cnamCovered = false,
        private bool $needsPrescription = false,
        private string $indications = '',
        private string $contraindications = '',
        private string $sideEffects = '',
        // Colonnes lues par jointure (JOIN)
        private string $categoryName = '',
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getCategoryId(): int { return $this->categoryId; }
    public function setCategoryId(int $categoryId): void { $this->categoryId = $categoryId; }

    public function getCreatedBy(): ?int { return $this->createdBy; }
    public function setCreatedBy(?int $createdBy): void { $this->createdBy = $createdBy; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getActiveIngredient(): string { return $this->activeIngredient; }
    public function setActiveIngredient(string $activeIngredient): void { $this->activeIngredient = $activeIngredient; }

    public function getDosage(): string { return $this->dosage; }
    public function setDosage(string $dosage): void { $this->dosage = $dosage; }

    public function getForm(): string { return $this->form; }
    public function setForm(string $form): void { $this->form = $form; }

    public function getLaboratory(): string { return $this->laboratory; }
    public function setLaboratory(string $laboratory): void { $this->laboratory = $laboratory; }

    public function isCnamCovered(): bool { return $this->cnamCovered; }
    public function setCnamCovered(bool $cnamCovered): void { $this->cnamCovered = $cnamCovered; }

    public function needsPrescription(): bool { return $this->needsPrescription; }
    public function setNeedsPrescription(bool $needsPrescription): void { $this->needsPrescription = $needsPrescription; }

    public function getIndications(): string { return $this->indications; }
    public function setIndications(string $indications): void { $this->indications = $indications; }

    public function getContraindications(): string { return $this->contraindications; }
    public function setContraindications(string $contraindications): void { $this->contraindications = $contraindications; }

    public function getSideEffects(): string { return $this->sideEffects; }
    public function setSideEffects(string $sideEffects): void { $this->sideEffects = $sideEffects; }

    public function getCategoryName(): string { return $this->categoryName; }
    public function setCategoryName(string $categoryName): void { $this->categoryName = $categoryName; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            categoryId: (int) ($row['category_id'] ?? 0),
            createdBy: isset($row['created_by']) ? (int) $row['created_by'] : null,
            name: (string) ($row['name'] ?? ''),
            activeIngredient: (string) ($row['active_ingredient'] ?? ''),
            dosage: (string) ($row['dosage'] ?? ''),
            form: (string) ($row['form'] ?? ''),
            laboratory: (string) ($row['laboratory'] ?? ''),
            cnamCovered: (bool) ($row['cnam_covered'] ?? false),
            needsPrescription: (bool) ($row['needs_prescription'] ?? false),
            indications: (string) ($row['indications'] ?? ''),
            contraindications: (string) ($row['contraindications'] ?? ''),
            sideEffects: (string) ($row['side_effects'] ?? ''),
            categoryName: (string) ($row['category_name'] ?? ''),
        );
    }
}
