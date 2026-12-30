<?php
/**
 * Tableau « Mes commandes » (parapharmacie et espace patient).
 * Variables attendues : array $orderPager (orders, total, page, pages), Closure $e, string $csrfToken,
 * string $ordersUrl : adresse de la page, sans le numéro de page
 */
$orders = $orderPager['orders'];
?>
<?php if (empty($orders)): ?>
    <p class="muted">Aucune commande passée pour le moment.</p>
<?php else: ?>
    <div tabindex="0" role="region" aria-label="Historique de mes commandes" class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th scope="col">Référence</th>
                    <th scope="col">Articles</th>
                    <th scope="col">Paiement</th>
                    <th scope="col">Total</th>
                    <th scope="col">Statut</th>
                    <th scope="col">Date</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $ord): ?>
                    <?php [$orderLabel, $orderClass] = FrontController::ORDER_STATUSES[$ord->getStatus()]; ?>
                    <tr>
                        <th scope="row" class="mono"><?= $ord->getReference() ?></th>
                        <td data-label="Articles"><?= $e($ord->getItemsSummary()) ?></td>
                        <td data-label="Paiement"><?= $e(FrontController::getPaymentLabel($ord->getPaymentMethod())) ?></td>
                        <td data-label="Total"><strong><?= FrontController::formatTnd($ord->getTotalTnd()) ?></strong></td>
                        <td data-label="Statut">
                            <span class="badge <?= $orderClass ?>"><?= $e($orderLabel) ?></span>
                            <?php if ($ord->getStatus() === 'pending' && $ord->getPaymentMethod() === 'pickup'): ?>
                                <br><small class="muted">à retirer avant le <?= date('d/m à H:i', strtotime($ord->getExpiresAt())) ?></small>
                            <?php elseif ($ord->isExpired()): ?>
                                <br><small class="muted">délai dépassé</small>
                            <?php endif; ?>
                        </td>
                        <td data-label="Date"><?= date('d/m/Y', strtotime($ord->getCreatedAt())) ?></td>
                        <td data-label="Actions">
                            <a href="index.php?action=order_receipt&id=<?= $ord->getId() ?>" class="btn btn-outline btn-sm" aria-label="Reçu de la commande <?= $ord->getReference() ?>">Voir le reçu</a>
                            <?php if ($ord->canCustomerCancel()): ?>
                                <form method="POST" action="index.php?action=order_cancel" class="inline-form" data-confirm="Annuler la commande <?= $ord->getReference() ?> ?">
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                    <input type="hidden" name="order_id" value="<?= $ord->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Annuler la commande <?= $ord->getReference() ?>">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    $pager = $orderPager;
    $pagerNoun = 'commandes';
    $pagerUrl = static fn (int $page): string => $ordersUrl . '&orders_page=' . $page . '#mes-commandes';
    require __DIR__ . '/pager.php';
    ?>
<?php endif; ?>
