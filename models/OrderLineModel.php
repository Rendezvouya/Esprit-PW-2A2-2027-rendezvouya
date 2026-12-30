<?php

declare(strict_types=1);

/**
 * OrderLineModel — Entité « Ligne de commande » (table order_items, Module 5) : un produit au prix payé
 */
class OrderLineModel
{
    public function __construct(
        private int $id = 0,
        private int $orderId = 0,
        private ?int $productId = null, // null si le produit a été supprimé depuis
        private string $productName = '',
        private float $unitPrice = 0.0,
        private int $quantity = 0,
        // Colonne lue par jointure (JOIN products)
        private string $sku = '',
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getOrderId(): int { return $this->orderId; }
    public function setOrderId(int $orderId): void { $this->orderId = $orderId; }

    public function getProductId(): ?int { return $this->productId; }
    public function setProductId(?int $productId): void { $this->productId = $productId; }

    public function getProductName(): string { return $this->productName; }
    public function setProductName(string $productName): void { $this->productName = $productName; }

    public function getUnitPrice(): float { return $this->unitPrice; }
    public function setUnitPrice(float $unitPrice): void { $this->unitPrice = $unitPrice; }

    public function getQuantity(): int { return $this->quantity; }
    public function setQuantity(int $quantity): void { $this->quantity = $quantity; }

    public function getSku(): string { return $this->sku; }
    public function setSku(string $sku): void { $this->sku = $sku; }

    public function getTotal(): float { return round($this->unitPrice * $this->quantity, 2); }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            orderId: (int) ($row['order_id'] ?? 0),
            productId: isset($row['product_id']) ? (int) $row['product_id'] : null,
            productName: (string) ($row['product_name'] ?? ''),
            unitPrice: (float) ($row['unit_price'] ?? 0.0),
            quantity: (int) ($row['quantity'] ?? 0),
            sku: (string) ($row['sku'] ?? ''),
        );
    }
}
