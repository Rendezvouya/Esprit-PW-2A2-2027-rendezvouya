<?php

declare(strict_types=1);

/**
 * Tests sans base de données des règles de commande.
 * Lancer : php tests/checkout_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/FrontController.php';

$check = static function (string $name, bool $ok): void {
    echo ($ok ? 'OK    ' : 'ECHEC ') . $name . "\n";
    if (!$ok) {
        exit(1);
    }
};

$check('livraison payante sous 80 TND', FrontController::getDeliveryFee(79.99, 'cash_on_delivery') === 7.0);
$check('livraison offerte dès 80 TND', FrontController::getDeliveryFee(80.0, 'card') === 0.0);
$check('retrait en pharmacie : toujours gratuit', FrontController::getDeliveryFee(10.0, 'pickup') === 0.0);
$check('carte valable jusqu\'à la fin du mois', FrontController::isCardExpiryValid('12/26', '2026-12'));
$check('carte expirée refusée', !FrontController::isCardExpiryValid('11/26', '2026-12') && !FrontController::isCardExpiryValid('12/25', '2026-01'));
$check('carte au-delà de +15 ans refusée', FrontController::isCardExpiryValid('12/41', '2026-12') && !FrontController::isCardExpiryValid('01/42', '2026-12'));
$check('format MM/AA exigé', !FrontController::isCardExpiryValid('13/30', '2026-12') && !FrontController::isCardExpiryValid('1/30', '2026-12') && !FrontController::isCardExpiryValid("12/30\n", '2026-12'));
$check('titulaire de carte : nom valide accepté', Controller::checkFormat(['Titulaire de la carte' => ['name', "Amira Ben-Salah D'Angelo", 120]]) === []);
$check('titulaire de carte : chiffres et caractères spéciaux refusés',
    Controller::checkFormat(['Titulaire de la carte' => ['name', 'Amira 123', 120]]) !== []
    && Controller::checkFormat(['Titulaire de la carte' => ['name', 'Amira@#!', 120]]) !== []
    && Controller::checkFormat(['Titulaire de la carte' => ['name', 'Amira_Ben', 120]]) !== []
);
$check('3 unités au maximum par produit', FrontController::MAX_PER_PRODUCT === 3);
$check('message de limite', FrontController::maxPerProductMessage('Oxymètre', 2) === 'Maximum 3 « Oxymètre » par panier (vous en avez déjà 2).');
$check('référence', OrderModel::fromArray(['id' => 42])->getReference() === 'CMD-000042');
$check('ancien mode e-Dinar encore lisible', FrontController::getPaymentLabel('edinar') === 'Carte e-Dinar — Simulation');
