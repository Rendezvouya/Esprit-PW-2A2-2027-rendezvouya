<?php
/** Produit : création, ou modification avec &edit_product=ID. Inclus par admin_space.php. */
$editProduct = $findEdited($products, 'edit_product');
$pv = ($old['form'] ?? '') === 'admin_product' ? $old + ['cnam_reimbursable' => ''] : [
    'name'              => $editProduct?->getName() ?? '',
    'category_id'       => $editProduct?->getCategoryId() ?? 0,
    'sku'               => $editProduct?->getSku() ?? '',
    'price_tnd'         => $editProduct?->getPriceTnd() ?? '',
    'stock'             => $editProduct?->getStock() ?? 10,
    'stock_seen'        => $editProduct?->getStock() ?? 0,
    'description'       => $editProduct?->getDescription() ?? '',
    'cnam_reimbursable' => $editProduct?->isCnamReimbursable() ? '1' : '',
];
if ($editProduct !== null && isset($errors['stock_changed'])) {
    $pv['stock'] = $pv['stock_seen'] = $editProduct->getStock(); // vendu entre-temps : on repart du stock réel
}
?>
<section class="admin-card"<?= $editProduct !== null ? ' id="edit"' : '' ?>>
    <div class="admin-card-header"><h2><?= $editProduct === null ? 'Nouveau produit' : 'Modifier le produit #' . $editProduct->getId() ?></h2></div>
    <form method="POST" action="index.php?action=<?= $editProduct === null ? 'admin_product_create' : 'admin_product_update' ?>" class="form-stack" enctype="multipart/form-data" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
        <input type="hidden" name="form" value="admin_product">
        <?php if ($editProduct !== null): ?><input type="hidden" name="product_id" value="<?= $editProduct->getId() ?>"><input type="hidden" name="stock_seen" value="<?= (int) ($pv['stock_seen'] ?? -1) ?>"><?php endif; ?>
        <div class="form-row-2">
        <div class="form-group">
            <label for="ap_name">Nom *</label>
            <input type="text" id="ap_name" name="name" data-validate-type="label" value="<?= $e((string) $pv['name']) ?>" required data-validate-minlen="3" data-validate-maxlen="150">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ap_cat">Catégorie *</label>
            <select id="ap_cat" name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat->getId() ?>" <?= (int) $pv['category_id'] === $cat->getId() ? 'selected' : '' ?>><?= $e($cat->getName()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        </div>
        <div class="form-row-2">
        <div class="form-group">
            <label for="ap_sku">SKU *</label>
            <input type="text" id="ap_sku" name="sku" data-validate-type="sku" value="<?= $e((string) $pv['sku']) ?>" placeholder="RDV-001" required data-validate-minlen="3" data-validate-maxlen="40">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ap_price">Prix (TND) *</label>
            <input type="number" id="ap_price" name="price_tnd" value="<?= $e((string) $pv['price_tnd']) ?>" step="0.01" min="0.01" required data-validate-range="0.01,99999">
            <small class="field-error"></small>
        </div>
        </div>
        <div class="form-row-2">
        <div class="form-group">
            <label for="ap_stock">Stock *</label>
            <input type="number" id="ap_stock" name="stock" data-validate-type="integer" value="<?= $e((string) $pv['stock']) ?>" min="0" step="1" required data-validate-range="0,100000">
            <small class="field-error"></small>
        </div>
        <div class="form-group">
            <label for="ap_desc">Description *</label>
            <input type="text" id="ap_desc" name="description" data-validate-type="text" value="<?= $e((string) $pv['description']) ?>" required data-validate-minlen="5" data-validate-maxlen="1000">
            <small class="field-error"></small>
        </div>
        </div>
        <div class="form-group">
            <label for="ap_image">Photo (facultative)</label>
            <?php if ($editProduct !== null && $editProduct->getImage() !== ''): ?>
                <img src="<?= $e($editProduct->getImage()) ?>" alt="Photo actuelle" width="96" height="96" style="object-fit:contain;background:#fff;">
                <label><input type="checkbox" name="remove_image" value="1"> Retirer la photo actuelle</label>
            <?php endif; ?>
            <input type="file" id="ap_image" name="image" accept="image/jpeg,image/png,image/webp" data-validate-type="image">
            <small class="field-error"></small>
            <small class="form-hint">JPG, PNG ou WEBP, 2 Mo maximum.<?= $editProduct !== null ? ' Laissez vide pour garder la photo actuelle.' : '' ?></small>
        </div>
        <label><input type="checkbox" name="cnam_reimbursable" value="1" <?= $pv['cnam_reimbursable'] !== '' ? 'checked' : '' ?>> Remboursable par la CNAM</label>
        <button type="submit" class="btn btn-primary"><?= $editProduct === null ? 'Ajouter le produit' : 'Enregistrer' ?></button>
        <?php if ($editProduct !== null): ?><a href="index.php?action=admin_space&tab=store" class="btn btn-outline">Annuler</a><?php endif; ?>
    </form>
</section>
