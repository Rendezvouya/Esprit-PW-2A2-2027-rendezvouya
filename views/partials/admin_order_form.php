<?php
/** Commande : création (réglée à la livraison), ou modification du destinataire avec &edit_order=ID. */
/** @var OrderModel|null $editOrder */
$isPickupEdit = $editOrder?->getPaymentMethod() === 'pickup'; // l'adresse reste celle de la pharmacie
$ov = (($old['form'] ?? '') === 'admin_order' ? $old : []) + [
    'user_id'          => '',
    'customer_name'    => $editOrder?->getCustomerName() ?? '',
    'customer_phone'   => $editOrder?->getCustomerPhone() ?? '',
    'governorate'      => $editOrder?->getGovernorate() ?? 'Tunis',
    'delivery_address' => $editOrder?->getDeliveryAddress() ?? '',
];
?>
<section class="admin-card mb-20"<?= $editOrder !== null ? ' id="edit"' : '' ?>>
    <div class="admin-card-header"><h2><?= $editOrder === null ? 'Créer une commande' : 'Modifier la commande ' . $editOrder->getReference() ?></h2></div>
    <form method="POST" action="index.php?action=<?= $editOrder === null ? 'admin_order_create' : 'admin_order_update' ?>" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <input type="hidden" name="form" value="admin_order">
        <?php if ($editOrder !== null): ?>
            <input type="hidden" name="order_id" value="<?= $editOrder->getId() ?>">
        <?php else: ?>
        <div class="form-group">
            <label for="ao_user">Compte client *</label>
            <select id="ao_user" name="user_id" required>
                <option value="">— Choisir un client —</option>
                <?php foreach ($users as $u): ?>
                    <?php if ($u->getRole() !== 'user') continue; ?>
                    <option value="<?= $u->getId() ?>" <?= (int) $ov['user_id'] === $u->getId() ? 'selected' : '' ?>><?= $e($u->getDisplayName()) ?> (<?= $e($u->getEmail()) ?>)</option>
                <?php endforeach; ?>
            </select>
            <small class="field-error"></small>
        </div>
        <?php endif; ?>
        <div class="form-group">
            <label for="ao_name">Destinataire *</label>
            <input type="text" id="ao_name" name="customer_name" value="<?= $e((string) $ov['customer_name']) ?>" required data-validate-minlen="3" data-validate-maxlen="120">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ao_phone">Téléphone *</label>
            <input type="tel" id="ao_phone" name="customer_phone" value="<?= $e((string) $ov['customer_phone']) ?>" required placeholder="22345678" data-validate-type="phone">
            <small class="field-error"></small>
        </div>
        <?php if (!$isPickupEdit): ?>
        <div class="form-group">
            <label for="ao_gov">Gouvernorat *</label>
            <select id="ao_gov" name="governorate" required>
                <?php foreach ($govs as $gov): ?>
                    <option value="<?= $e($gov) ?>" <?= $ov['governorate'] === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="grid-column: 1 / -1;">
            <label for="ao_addr">Adresse de livraison *</label>
            <input type="text" id="ao_addr" name="delivery_address" value="<?= $e((string) $ov['delivery_address']) ?>" required data-validate-minlen="8" data-validate-maxlen="255">
            <small class="field-error"></small>
        </div>
        <?php endif; ?>
        <?php if ($editOrder === null): ?>
            <?php for ($i = 1; $i <= 3; $i++): ?>
                <div class="form-group">
                    <label for="ao_p<?= $i ?>">Produit <?= $i ?><?= $i === 1 ? ' *' : ' (facultatif)' ?></label>
                    <span style="display:flex;gap:0.5rem;">
                        <select id="ao_p<?= $i ?>" name="product_<?= $i ?>" <?= $i === 1 ? 'required' : '' ?> style="flex:1;min-width:0;">
                            <option value="">— Choisir —</option>
                            <?php foreach ($products as $prod): ?>
                                <option value="<?= $prod->getId() ?>" <?= (int) ($ov["product_{$i}"] ?? 0) === $prod->getId() ? 'selected' : '' ?> <?= $prod->getStock() < 1 ? 'disabled' : '' ?>><?= $e($prod->getName()) ?> (<?= number_format($prod->getPriceTnd(), 2) ?> TND, stock <?= $prod->getStock() ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="qty_<?= $i ?>" value="<?= (int) ($ov["qty_{$i}"] ?? 1) ?>" min="1" max="99" step="1" data-validate-type="integer" data-validate-range="1,99" aria-label="Quantité du produit <?= $i ?>" style="width:75px;">
                    </span>
                    <small class="field-error"></small>
                </div>
            <?php endfor; ?>
        <?php endif; ?>
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><?= $editOrder === null ? 'Créer la commande' : 'Enregistrer' ?></button>
            <?php if ($editOrder !== null): ?><a href="index.php?action=admin_space&tab=store" class="btn btn-outline">Annuler</a><?php endif; ?>
        </div>
    </form>
    <p class="muted" style="margin:0.75rem 0 0;font-size:0.85rem;"><?= $editOrder === null
        ? 'Paiement à la livraison. Les articles sont retirés du stock et les frais de livraison ajoutés comme sur la boutique.'
        : 'Articles (non modifiables, ils figurent sur le reçu) : ' . $e($editOrder->getItemsSummary()) ?></p>
</section>
