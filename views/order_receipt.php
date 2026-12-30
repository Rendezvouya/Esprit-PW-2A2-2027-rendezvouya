<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var OrderModel $order */
/** @var OrderLineModel[] $lines Vide pour une ancienne commande */
/** @var string $verifyUrl */
$isPickup = $order->getPaymentMethod() === 'pickup';
$isOwner  = $order->getUserId() === (int) ($currentUserId ?? 0);
[$statusLabel, $statusClass] = FrontController::ORDER_STATUSES[$order->getStatus()];

$subtotal = 0.0;
foreach ($lines as $line) {
    $subtotal += $line->getTotal();
}
$delivery = round($order->getTotalTnd() - $subtotal, 2); // Montant figé à la commande, pas recalculé avec le tarif actuel
?>
<link rel="stylesheet" href="assets/css/consultation.css?v=2">
<link rel="stylesheet" href="assets/css/checkout.css?v=3">

<div class="page-header">
    <div>
        <h1>Reçu de commande</h1>
        <p>Une page A4 à imprimer, ou à enregistrer en PDF depuis la fenêtre d'impression.</p>
    </div>
    <div class="action-row">
        <a href="index.php?action=store" class="btn btn-outline">&larr; Retour à la parapharmacie</a>
        <?php if ($isOwner && $order->getStatus() === 'pending' && $order->getPaymentUrl() !== ''): ?>
            <a href="<?= $e($order->getPaymentUrl()) ?>" class="btn btn-primary">Payer avec Flouci</a>
            <a href="index.php?action=flouci_return&id=<?= $order->getId() ?>" class="btn btn-outline">J'ai déjà payé</a>
        <?php endif; ?>
        <?php if ($isOwner && $order->canCustomerCancel()): ?>
            <form method="POST" action="index.php?action=order_cancel" class="inline-form" data-confirm="Annuler cette commande ?">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                <input type="hidden" name="order_id" value="<?= $order->getId() ?>">
                <button type="submit" class="btn btn-outline-danger">Annuler la commande</button>
            </form>
        <?php endif; ?>
        <button type="button" id="cs-print" class="btn btn-primary">
            <i class="fa-solid fa-print" aria-hidden="true"></i> Imprimer / Enregistrer en PDF
        </button>
    </div>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<article class="cs-sheet" aria-label="Reçu <?= $order->getReference() ?>">
    <header class="cs-head">
        <div class="cs-brand">
            <img src="assets/img/brand-icon.png" alt="" width="44" height="44">
            <div>
                <strong>Rendezvouya</strong>
                <span>Parapharmacie en ligne, Tunisie</span>
            </div>
        </div>
        <div class="cs-ref">
            <span><?= $order->getPaidAt() !== '' && $order->getStatus() !== 'cancelled' ? 'Facture' : 'Commande' ?></span>
            <strong class="mono"><?= $order->getReference() ?></strong>
            <span class="badge <?= $statusClass ?>"><?= $e($statusLabel) ?></span>
        </div>
    </header>

    <div class="cs-parties">
        <section aria-labelledby="or-customer">
            <h2 id="or-customer">Client</h2>
            <p class="cs-name"><bdi><?= $e($order->getCustomerName()) ?></bdi></p>
            <p class="mono"><?= $e($order->getCustomerPhone()) ?></p>
            <p>Commande du <?= $e(FrontController::formatDateFr($order->getCreatedAt())) ?></p>
        </section>
        <section aria-labelledby="or-delivery">
            <h2 id="or-delivery"><?= $isPickup ? 'Pharmacie de retrait' : 'Livraison' ?></h2>
            <p><bdi><?= $e($order->getDeliveryAddress()) ?></bdi></p>
            <p><?= $e($order->getGovernorate()) ?></p>
        </section>
    </div>

    <?php if ($isPickup && $order->getStatus() === 'pending' && $order->getPickupCode() !== ''): ?>
        <section class="cs-block or-code" aria-labelledby="or-code">
            <h2 id="or-code">Code de retrait</h2>
            <?php if ($isOwner): ?>
                <p class="or-code-value mono"><?= $e(chunk_split($order->getPickupCode(), 3, ' ')) ?></p>
                <p>Donnez ce code à la pharmacie en réglant. Ne le partagez avec personne d'autre.</p>
            <?php else: ?>
                <p>Le code est visible par le client seulement. Demandez-le-lui au moment du retrait.</p>
            <?php endif; ?>
            <p>À récupérer avant le <strong><?= date('d/m/Y à H:i', strtotime($order->getExpiresAt())) ?></strong>. Ensuite, la commande est annulée.</p>
        </section>
    <?php elseif ($order->getStatus() === 'pending' && $order->getPaymentUrl() !== ''): ?>
        <section class="cs-block">
            <p><strong>Paiement en attente.</strong> Sans paiement, la commande est annulée automatiquement.</p>
        </section>
    <?php elseif ($order->isExpired()): ?>
        <section class="cs-block">
            <p>Commande annulée automatiquement : le délai était dépassé.</p>
        </section>
    <?php endif; ?>

    <section class="cs-block" aria-labelledby="or-items">
        <h2 id="or-items">Articles</h2>
        <?php if (empty($lines)): ?>
            <ul>
                <?php foreach (explode(' | ', $order->getItemsSummary()) as $item): ?>
                    <li><?= $e($item) ?></li>
                <?php endforeach; ?>
            </ul>
            <p class="cs-notes">Le détail des prix n'était pas enregistré à la date de cette commande.</p>
        <?php else: ?>
            <table class="cs-table or-lines">
                <thead>
                    <tr>
                        <th scope="col">Article</th>
                        <th scope="col">Quantité</th>
                        <th scope="col">Prix unitaire</th>
                        <th scope="col">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <th scope="row">
                                <?= $e($line->getProductName()) ?>
                                <?php if ($line->getSku() !== ''): ?><small class="mono"><?= $e($line->getSku()) ?></small><?php endif; ?>
                            </th>
                            <td><?= $line->getQuantity() ?></td>
                            <td><?= FrontController::formatTnd($line->getUnitPrice()) ?></td>
                            <td><?= FrontController::formatTnd($line->getTotal()) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="cs-block cs-money" aria-labelledby="or-payment">
        <div>
            <h2 id="or-payment">Paiement</h2>
            <p class="or-method"><?= $e(FrontController::getPaymentLabel($order->getPaymentMethod())) ?></p>
            <table class="cs-table">
                <tbody>
                    <?php if (!empty($lines)): ?>
                        <tr><th scope="row">Sous-total</th><td><?= FrontController::formatTnd($subtotal) ?></td></tr>
                        <tr><th scope="row"><?= $isPickup ? 'Retrait en pharmacie' : 'Livraison' ?></th><td><?= $delivery > 0 ? FrontController::formatTnd($delivery) : 'Offerte' ?></td></tr>
                    <?php endif; ?>
                    <tr class="cs-total"><th scope="row"><?= $e($order->getTotalLabel()) ?></th><td><?= FrontController::formatTnd($order->getTotalTnd()) ?></td></tr>
                </tbody>
            </table>
        </div>
        <figure class="cs-qr" id="cs-qr" data-url="<?= $e($verifyUrl) ?>" hidden>
            <svg role="img" aria-label="QR code de vérification de la commande <?= $order->getReference() ?>"><path></path></svg>
            <figcaption>Scannez pour comparer avec l'original (connexion requise)</figcaption>
        </figure>
    </section>

    <footer class="cs-foot">
        <p>Document de démonstration, projet étudiant ESPRIT, sans valeur fiscale. Aucun numéro de carte n'est enregistré.</p>
        <p>Édité le <span class="mono"><?= date('d/m/Y à H:i') ?></span></p>
    </footer>
</article>

<script src="assets/js/qr-svg.js?v=1" defer></script>
<script src="assets/js/consultation.js?v=1" defer></script>
