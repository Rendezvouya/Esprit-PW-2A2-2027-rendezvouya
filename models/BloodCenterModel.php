<?php

declare(strict_types=1);

class BloodCenterModel
{
    public function __construct(
        private int $id = 0,
        private string $name = '',
        private string $governorate = '',
        private string $address = '',
        private string $phone = '',
        private ?float $latitude = null,
        private ?float $longitude = null,
        private string $url = '',
        private int $driveCount = 0,
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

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

    public function getUrl(): string { return $this->url; }
    public function setUrl(string $url): void { $this->url = $url; }

    public function getDriveCount(): int { return $this->driveCount; }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) ($row['id'] ?? 0),
            (string) ($row['name'] ?? ''),
            (string) ($row['governorate'] ?? ''),
            (string) ($row['address'] ?? ''),
            (string) ($row['phone'] ?? ''),
            isset($row['latitude']) && $row['latitude'] !== '' ? (float) $row['latitude'] : null,
            isset($row['longitude']) && $row['longitude'] !== '' ? (float) $row['longitude'] : null,
            (string) ($row['url'] ?? ''),
            (int) ($row['drive_count'] ?? 0),
        );
    }
}
