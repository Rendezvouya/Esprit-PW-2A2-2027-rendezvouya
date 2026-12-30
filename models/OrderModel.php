<?php

declare(strict_types=1);

/**
 * OrderModel — Entité pure MVC pour Commandes & Paiement Carte (Module 5)
 */
class OrderModel
{
    private int $id = 0;
    private int $userId = 0;
    private string $customerName = '';
    private string $customerPhone = '';
    private string $governorate = '';
    private string $deliveryAddress = '';
    private string $paymentMethod = 'card';
    private string $cardHolder = '';
    private string $cardLast4 = '';
    private float $totalTnd = 0.0;
    private string $status = 'paid';
    private string $itemsSummary = '';
    private string $createdAt = '';
    private ?int $pickupFacilityId = null;
    private string $pickupCode = '';
    private string $paymentId = '';
    private string $paymentUrl = '';
    private string $expiresAt = '';
    private string $paidAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getCustomerName(): string { return $this->customerName; }
    public function setCustomerName(string $customerName): void { $this->customerName = $customerName; }

    public function getCustomerPhone(): string { return $this->customerPhone; }
    public function setCustomerPhone(string $customerPhone): void { $this->customerPhone = $customerPhone; }

    public function getGovernorate(): string { return $this->governorate; }
    public function setGovernorate(string $governorate): void { $this->governorate = $governorate; }

    public function getDeliveryAddress(): string { return $this->deliveryAddress; }
    public function setDeliveryAddress(string $deliveryAddress): void { $this->deliveryAddress = $deliveryAddress; }

    public function getPaymentMethod(): string { return $this->paymentMethod; }
    public function setPaymentMethod(string $paymentMethod): void { $this->paymentMethod = $paymentMethod; }

    public function getCardHolder(): string { return $this->cardHolder; }
    public function setCardHolder(string $cardHolder): void { $this->cardHolder = $cardHolder; }

    public function getCardLast4(): string { return $this->cardLast4; }
    public function setCardLast4(string $cardLast4): void { $this->cardLast4 = $cardLast4; }

    public function getTotalTnd(): float { return $this->totalTnd; }
    public function setTotalTnd(float $totalTnd): void { $this->totalTnd = $totalTnd; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getItemsSummary(): string { return $this->itemsSummary; }
    public function setItemsSummary(string $itemsSummary): void { $this->itemsSummary = $itemsSummary; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    /** Référence lisible dérivée de l'id : 42 => CMD-000042. */
    public static function formatReference(int $id): string { return sprintf('CMD-%06d', $id); }
    public function getReference(): string { return self::formatReference($this->id); }

    /** Pharmacie choisie pour le retrait (table facilities), null pour une livraison. */
    public function getPickupFacilityId(): ?int { return $this->pickupFacilityId; }
    public function setPickupFacilityId(?int $pickupFacilityId): void { $this->pickupFacilityId = $pickupFacilityId; }

    public function getPickupCode(): string { return $this->pickupCode; }
    public function setPickupCode(string $pickupCode): void { $this->pickupCode = $pickupCode; }

    public function getPaymentId(): string { return $this->paymentId; }
    public function setPaymentId(string $paymentId): void { $this->paymentId = $paymentId; }

    public function getPaymentUrl(): string { return $this->paymentUrl; }
    public function setPaymentUrl(string $paymentUrl): void { $this->paymentUrl = $paymentUrl; }

    /** Date limite d'une commande en attente, vide si elle n'expire pas. */
    public function getExpiresAt(): string { return $this->expiresAt; }
    public function setExpiresAt(string $expiresAt): void { $this->expiresAt = $expiresAt; }

    /** Date du paiement, vide si la commande n'est pas payée. */
    public function getPaidAt(): string { return $this->paidAt; }
    public function setPaidAt(string $paidAt): void { $this->paidAt = $paidAt; }

    /**
     * Règle métier : statuts que l'admin peut choisir ensuite. Une commande terminée ou annulée ne change plus.
     * Un retrait se termine avec le code du client, un paiement Flouci avec la réponse de Flouci.
     * @return string[]
     */
    public function nextStatuses(): array
    {
        return match ($this->status) {
            'pending' => $this->paymentMethod === 'cash_on_delivery' ? ['shipped', 'cancelled'] : ['cancelled'],
            'paid'    => $this->paymentMethod === 'pickup' ? ['completed', 'cancelled'] : ['shipped', 'cancelled'],
            'shipped' => ['completed', 'cancelled'],
            default   => [],
        };
    }

    /** Paiement Flouci dont la réponse finale n'est pas encore connue. Une commande annulée a pu être payée juste après. */
    public function awaitsPaymentCheck(): bool
    {
        return $this->paymentId !== '' && $this->paidAt === '' && in_array($this->status, ['pending', 'cancelled'], true);
    }

    /** Nom, téléphone et adresse modifiables par l'admin avant l'expédition. */
    public function isRecipientEditable(): bool { return in_array($this->status, ['pending', 'paid'], true); }

    /** Le client annule avant l'expédition. Un vrai paiement Flouci demande un remboursement : c'est l'admin qui annule. */
    public function canCustomerCancel(): bool
    {
        return $this->status === 'pending' || ($this->status === 'paid' && $this->paymentMethod === 'card');
    }

    public function isSimulatedPayment(): bool { return in_array($this->paymentMethod, ['card', 'edinar'], true); }

    /** Annulée parce que le délai de retrait ou de paiement est dépassé. */
    public function isExpired(): bool { return $this->status === 'cancelled' && $this->expiresAt !== ''; }

    /** Argent reçu pour une commande annulée ensuite (la carte simulée n'a rien débité). */
    public function needsRefund(): bool { return $this->status === 'cancelled' && $this->paidAt !== '' && !$this->isSimulatedPayment(); }

    /** Texte devant le total du reçu. */
    public function getTotalLabel(): string
    {
        if ($this->status === 'cancelled') {
            return $this->needsRefund() ? 'Total payé, à rembourser' : ($this->paidAt !== '' ? 'Total remboursé (simulation)' : 'Commande annulée, rien à payer');
        }
        if ($this->paidAt !== '') {
            return $this->isSimulatedPayment() ? 'Total payé (simulation)' : 'Total payé';
        }
        return match ($this->paymentMethod) {
            'pickup'           => 'Total à régler au retrait',
            'cash_on_delivery' => 'Total à régler à la livraison',
            default            => 'Total à payer',
        };
    }

    public static function fromArray(array $row): self
    {
        $order = new self();
        $order->setId((int) ($row['id'] ?? 0));
        $order->setUserId((int) ($row['user_id'] ?? 0));
        $order->setCustomerName((string) ($row['customer_name'] ?? ''));
        $order->setCustomerPhone((string) ($row['customer_phone'] ?? ''));
        $order->setGovernorate((string) ($row['governorate'] ?? ''));
        $order->setDeliveryAddress((string) ($row['delivery_address'] ?? ''));
        $order->setPaymentMethod((string) ($row['payment_method'] ?? 'card'));
        $order->setCardHolder((string) ($row['card_holder'] ?? ''));
        $order->setCardLast4((string) ($row['card_last4'] ?? ''));
        $order->setTotalTnd((float) ($row['total_tnd'] ?? 0.0));
        $order->setStatus((string) ($row['status'] ?? 'paid'));
        $order->setItemsSummary((string) ($row['items_summary'] ?? ''));
        $order->setCreatedAt((string) ($row['created_at'] ?? ''));
        $order->setPickupFacilityId(isset($row['pickup_facility_id']) ? (int) $row['pickup_facility_id'] : null);
        $order->setPickupCode((string) ($row['pickup_code'] ?? ''));
        $order->setPaymentId((string) ($row['payment_id'] ?? ''));
        $order->setPaymentUrl((string) ($row['payment_url'] ?? ''));
        $order->setExpiresAt((string) ($row['expires_at'] ?? ''));
        $order->setPaidAt((string) ($row['paid_at'] ?? ''));
        return $order;
    }
}
