<?php

declare(strict_types=1);

/**
 * ProductCategoryModel — Entité « Catégorie de produits » (table product_categories, Module 4)
 */
class ProductCategoryModel
{
    public function __construct(
        private int $id = 0,
        private string $name = '',
        private string $slug = '',
        private string $description = '',
        // Colonne calculée par le Back Office
        private int $productCount = 0,
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }

    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): void { $this->slug = $slug; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }

    public function getProductCount(): int { return $this->productCount; }
    public function setProductCount(int $productCount): void { $this->productCount = $productCount; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            name: (string) ($row['name'] ?? ''),
            slug: (string) ($row['slug'] ?? ''),
            description: (string) ($row['description'] ?? ''),
            productCount: (int) ($row['product_count'] ?? 0),
        );
    }
}
