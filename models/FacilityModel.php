<?php

declare(strict_types=1);

/**
 * FacilityModel — Entité « Établissement » : clinique, pharmacie ou laboratoire (table facilities)
 */
class FacilityModel
{
    public function __construct(
        private int $id = 0,
        private ?int $ownerId = null,
        private string $type = '',
        private string $name = '',
        private string $governorate = '',
        private string $address = '',
        private string $phone = '',
        private ?float $latitude = null,
        private ?float $longitude = null,
        private string $openingHours = '',
        private bool $acceptsCnam = false,
        private bool $open247 = false,
        private bool $hasEmergency = false,
        private string $description = '',
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getOwnerId(): ?int { return $this->ownerId; }
    public function setOwnerId(?int $ownerId): void { $this->ownerId = $ownerId; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): void { $this->type = $type; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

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

    public function getOpeningHours(): string { return $this->openingHours; }
    public function setOpeningHours(string $openingHours): void { $this->openingHours = $openingHours; }

    public function acceptsCnam(): bool { return $this->acceptsCnam; }
    public function setAcceptsCnam(bool $acceptsCnam): void { $this->acceptsCnam = $acceptsCnam; }

    public function isOpen247(): bool { return $this->open247; }
    public function setOpen247(bool $open247): void { $this->open247 = $open247; }

    public function hasEmergency(): bool { return $this->hasEmergency; }
    public function setHasEmergency(bool $hasEmergency): void { $this->hasEmergency = $hasEmergency; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            ownerId: isset($row['owner_id']) ? (int) $row['owner_id'] : null,
            type: (string) ($row['type'] ?? ''),
            name: (string) ($row['name'] ?? ''),
            governorate: (string) ($row['governorate'] ?? ''),
            address: (string) ($row['address'] ?? ''),
            phone: (string) ($row['phone'] ?? ''),
            latitude: isset($row['latitude']) ? (float) $row['latitude'] : null,
            longitude: isset($row['longitude']) ? (float) $row['longitude'] : null,
            openingHours: (string) ($row['opening_hours'] ?? ''),
            acceptsCnam: (bool) ($row['accepts_cnam'] ?? false),
            open247: (bool) ($row['open_24_7'] ?? false),
            hasEmergency: (bool) ($row['has_emergency'] ?? false),
            description: (string) ($row['description'] ?? ''),
        );
    }
}
