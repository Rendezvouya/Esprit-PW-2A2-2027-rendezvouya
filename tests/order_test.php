<?php

declare(strict_types=1);

/**
 * Tests sans base de données de la vie d'une commande : statuts, annulation, reçu, retrait et paiement Flouci.
 * Lancer : php tests/order_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/OrderController.php';

$check = static function (string $name, bool $ok): void {
    echo ($ok ? 'OK    ' : 'ECHEC ') . $name . "\n";
    if (!$ok) {
        exit(1);
    }
};
$order = static fn (string $method, string $status, string $paidAt = '', array $more = []): OrderModel
    => OrderModel::fromArray(['id' => 7, 'payment_method' => $method, 'status' => $status, 'paid_at' => $paidAt] + $more);
$paid = '2026-12-30 10:00:00';

// Statuts
$check('livraison : à régler, expédiée, terminée', $order('cash_on_delivery', 'pending')->nextStatuses() === ['shipped', 'cancelled']
    && $order('cash_on_delivery', 'shipped')->nextStatuses() === ['completed', 'cancelled']);
$check('retrait : ne se termine pas sans le code', !in_array('completed', $order('pickup', 'pending')->nextStatuses(), true));
$check('Flouci : l\'admin ne marque pas « payée » lui-même', $order('flouci', 'pending')->nextStatuses() === ['cancelled']);
$check('terminée ou annulée : plus aucun changement', $order('card', 'completed')->nextStatuses() === [] && $order('card', 'cancelled')->nextStatuses() === []);
$labels = true;
foreach (['pending', 'paid', 'shipped'] as $status) {
    foreach (array_keys(FrontController::PAYMENT_METHODS) as $method) {
        foreach ($order($method, $status)->nextStatuses() as $next) {
            $labels = $labels && isset(FrontController::ORDER_STATUSES[$next]);
        }
    }
}
$check('chaque statut suivant a un libellé', $labels);

// Annulation par le client
$check('le client annule avant l\'expédition', $order('pickup', 'pending')->canCustomerCancel() && $order('card', 'paid', $paid)->canCustomerCancel());
$check('le client n\'annule pas une commande expédiée ou payée avec Flouci', !$order('card', 'shipped', $paid)->canCustomerCancel() && !$order('flouci', 'paid', $paid)->canCustomerCancel());
$check('remboursement seulement si de l\'argent a été reçu', $order('flouci', 'cancelled', $paid)->needsRefund()
    && !$order('flouci', 'cancelled')->needsRefund() && !$order('card', 'cancelled', $paid)->needsRefund());
$check('commande annulée car le délai est dépassé', $order('pickup', 'cancelled', '', ['expires_at' => $paid])->isExpired()
    && !$order('pickup', 'cancelled')->isExpired() && !$order('pickup', 'pending', '', ['expires_at' => $paid])->isExpired());

// Texte du reçu
$check('reçu : à régler', $order('cash_on_delivery', 'shipped')->getTotalLabel() === 'Total à régler à la livraison' && $order('pickup', 'pending')->getTotalLabel() === 'Total à régler au retrait');
$check('reçu : payé reste payé après l\'expédition', $order('card', 'shipped', $paid)->getTotalLabel() === 'Total payé (simulation)' && $order('cash_on_delivery', 'completed', $paid)->getTotalLabel() === 'Total payé');
$check('reçu : une commande annulée n\'est plus « payée »', $order('card', 'cancelled', $paid)->getTotalLabel() === 'Total remboursé (simulation)'
    && $order('pickup', 'cancelled')->getTotalLabel() === 'Commande annulée, rien à payer');

// Retrait
$codes = array_map(static fn (): string => OrderController::newPickupCode(), range(1, 200));
$check('code de retrait : 6 chiffres, zéros gardés', count(preg_grep('/\A[0-9]{6}\z/', $codes)) === 200 && count(array_unique($codes)) > 190);
$check('48 h et 2 retraits en attente', OrderController::PICKUP_HOLD_HOURS === 48 && OrderController::MAX_WAITING_PICKUPS === 2);

// Lignes
$line = OrderLineModel::fromArray(['product_id' => null, 'product_name' => 'Tensiomètre', 'unit_price' => '49.90', 'quantity' => '3', 'sku' => null]);
$check('ligne : total, et produit supprimé depuis', $line->getTotal() === 149.7 && $line->getProductId() === null && $line->getSku() === '');

// Carte simulée
$check('carte : numéro de test accepté', FrontController::isCardNumberValid('4242 4242 4242 4242'));
$check('carte : faute de frappe refusée', !FrontController::isCardNumberValid('4242 4242 4242 4241'));
$check('carte : chiffre répété refusé', !FrontController::isCardNumberValid('0000 0000 0000 0000') && !FrontController::isCardNumberValid('111111111111'));
$check('carte : longueur et lettres', !FrontController::isCardNumberValid('4242') && !FrontController::isCardNumberValid('4242abcd42424242'));

// Flouci
$answer = static fn (string $status, int $amount = 27000, string $reference = 'CMD-000007', bool $success = true): array
    => ['success' => $success, 'result' => ['status' => $status, 'amount' => $amount, 'developer_tracking_id' => $reference]];
$state = static fn (?array $response): string => Flouci::readState($response, 'CMD-000007', 27.0);
$check('Flouci : montant en millimes', Flouci::toMillimes(27.0) === 27000 && Flouci::toMillimes(19.99) === 19990);
$check('Flouci : payé', $state($answer('SUCCESS')) === 'paid');
$check('Flouci : mauvais montant, mauvaise commande ou success faux', $state($answer('SUCCESS', 1000)) === 'unknown'
    && $state($answer('SUCCESS', 27000, 'CMD-000008')) === 'unknown' && $state($answer('SUCCESS', 27000, 'CMD-000007', false)) === 'unknown');
$check('Flouci : refusé, expiré, en attente', $state($answer('FAILURE')) === 'failed' && $state($answer('EXPIRED')) === 'failed' && $state($answer('PENDING')) === 'pending');
$check('Flouci : pas de réponse', $state(null) === 'unknown' && $state(['result' => ['status' => 401]]) === 'unknown');
