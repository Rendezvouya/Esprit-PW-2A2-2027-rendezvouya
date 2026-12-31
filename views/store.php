<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var ProductModel[] $products */
/** @var ProductCategoryModel[] $categories */
/** @var array $orderPager Page de commandes, voir OrderController::getOrderPage() */
/** @var FacilityModel[] $pharmacies */
/** @var UserModel|null $user */
$categories = $categories ?? [];
$pager = $pager ?? ['products' => [], 'total' => 0, 'page' => 1, 'pages' => 1];
$products = $pager['products'];
$selectedCategory = (int) ($selectedCategory ?? 0);
$search = $search ?? '';
$sort = $sort ?? '';
$pagerUrl = static fn (int $page): string => 'index.php?' . http_build_query(
    ['action' => 'store'] + array_filter(['category' => $selectedCategory, 'q' => $search, 'sort' => $sort]) + ['page' => $page]
) . '#catalog-title';
// Changer de catégorie garde la recherche et le tri
$categoryUrl = static fn (int $id): string => $e('index.php?' . http_build_query(
    ['action' => 'store'] + array_filter(['category' => $id, 'q' => $search, 'sort' => $sort])
));
$cart = $cart ?? ['items' => [], 'total' => 0.0, 'count' => 0];
$cartNotices = $cartNotices ?? [];
$cartQty = array_column($cart['items'], 'qty', 'id'); // produit => quantité déjà dans le panier
$ordersUrl = 'index.php?action=store';
$pharmacies = $pharmacies ?? [];
$govs = $governorates ?? [];
$errors = $errors ?? [];
$flashSuccess = $flashSuccess ?? '';
$old = $old ?? [];
$tnd = static fn (float $amount): string => FrontController::formatTnd($amount);
// Champs cachés des formulaires du panier : après l'envoi, on revient aux mêmes produits
$filterFields = '';
foreach (array_filter(['category' => $selectedCategory, 'q' => $search, 'sort' => $sort, 'page' => $pager['page'] > 1 ? $pager['page'] : 0]) as $key => $value) {
    $filterFields .= '<input type="hidden" name="' . $key . '" value="' . $e((string) $value) . '">';
}

// Après une erreur : la saisie revient. Sinon : coordonnées du compte.
$field = static fn (string $key, ?string $default): string => $e($old[$key] ?? $default);
$payMethods = FrontController::availablePaymentMethods();
$payMethod = isset($payMethods[$old['payment_method'] ?? '']) ? $old['payment_method'] : 'cash_on_delivery';
$subtotal = (float) $cart['total'];
$deliveryFee = FrontController::getDeliveryFee($subtotal, 'cash_on_delivery');
$currentFee = FrontController::getDeliveryFee($subtotal, $payMethod);
$missing = FrontController::FREE_DELIVERY_FROM_TND - $subtotal;
// Une erreur de formulaire a un nom de champ : on rouvre l'étape 2
$startStep = array_filter(array_keys($errors), 'is_string') !== [] ? 2 : 1;
?>
<link rel="stylesheet" href="assets/css/checkout.css?v=3">

<div class="page-header">
    <div>
        <h1>Parapharmacie</h1>
        <p>Choisissez vos produits, puis la livraison ou le retrait en pharmacie. Le paiement par carte est simulé.</p>
    </div>
    <?php if (!empty($cart['items'])): ?>
        <a href="#panier" class="btn btn-outline"><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i> Mon panier (<?= (int) $cart['count'] ?>)</a>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<nav class="badge-row mb-24" aria-label="Catégories">
    <a href="<?= $categoryUrl(0) ?>" class="chip <?= $selectedCategory === 0 ? 'chip--active' : '' ?>">Toutes les catégories</a>
    <?php foreach ($categories as $cat): ?>
        <a href="<?= $categoryUrl($cat->getId()) ?>" class="chip <?= $selectedCategory === $cat->getId() ? 'chip--active' : '' ?>">
            <?= $e($cat->getName()) ?>
        </a>
    <?php endforeach; ?>
</nav>

<form method="GET" action="index.php" class="filter-bar" role="search" aria-label="Rechercher un produit">
    <input type="hidden" name="action" value="store">
    <?php if ($selectedCategory > 0): ?><input type="hidden" name="category" value="<?= $selectedCategory ?>"><?php endif; ?>
    <div class="search-row">
        <div class="form-group">
            <label for="st_q">Rechercher un produit</label>
            <input type="search" id="st_q" name="q" value="<?= $e($search) ?>" maxlength="100" placeholder="Nom, catégorie ou référence">
        </div>
        <div class="form-group">
            <label for="st_sort">Trier par</label>
            <select id="st_sort" name="sort">
                <?php foreach (FrontController::PRODUCT_SORTS as $key => [$label]): ?>
                    <option value="<?= $e($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary">Rechercher</button>
        </div>
        <?php if ($search !== '' || $sort !== ''): ?>
            <div class="form-group">
                <a href="index.php?action=store<?= $selectedCategory > 0 ? '&amp;category=' . $selectedCategory : '' ?>" class="btn btn-outline">Effacer</a>
            </div>
        <?php endif; ?>
    </div>
</form>

<div class="grid-2 mb-24">
    <section aria-labelledby="catalog-title">
        <h2 id="catalog-title" class="co-title">Catalogue</h2>
        <?php if (empty($products)): ?>
            <div class="card"><p class="muted"><?= $search !== '' ? 'Aucun produit ne correspond à « ' . $e($search) . ' ».' : 'Aucun produit dans cette catégorie.' ?></p></div>
        <?php else: ?>
            <div class="form-stack">
                <?php foreach ($products as $prod): ?>
                    <article class="card">
                        <div class="co-product">
                            <div class="co-photo">
                                <?php if ($prod->getImage() !== ''): ?>
                                    <img src="<?= $e($prod->getImage()) ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <i class="fa-solid fa-box-open" aria-hidden="true"></i>
                                <?php endif; ?>
                            </div>
                            <div class="co-product-text">
                                <h3><?= $e($prod->getName()) ?></h3>
                                <div class="badge-row">
                                    <span class="badge"><?= $e($prod->getCategoryName()) ?></span>
                                    <span class="badge <?= $prod->getStock() > 0 ? 'badge-success' : 'badge-danger' ?>"><?= $prod->getStock() > 0 ? 'Stock : ' . $prod->getStock() : 'Épuisé' ?></span>
                                    <?php if ($prod->isCnamReimbursable()): ?>
                                        <span class="badge badge-info">CNAM</span>
                                    <?php endif; ?>
                                </div>
                                <p class="muted"><?= $e($prod->getDescription()) ?></p>
                            </div>
                            <div class="price-tag"><?= $tnd($prod->getPriceTnd()) ?></div>
                        </div>

                        <?php
                        $inCart = $cartQty[$prod->getId()] ?? 0;
                        $canAdd = min(FrontController::MAX_PER_PRODUCT, $prod->getStock()) - $inCart;
                        ?>
                        <?php if ($prod->getStock() > 0 && $canAdd <= 0): ?>
                            <p class="muted mt-16"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <?= $inCart ?> dans votre panier : maximum atteint.</p>
                        <?php elseif ($prod->getStock() > 0): ?>
                            <form method="POST" action="index.php?action=cart_add" class="inline-form mt-16" data-validate="true" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="product_id" value="<?= $prod->getId() ?>">
                                <?= $filterFields ?>
                                <div class="form-group" style="margin:0;">
                                    <input type="number" name="qty" value="1" min="1" max="<?= $canAdd ?>" step="1" required data-validate-type="integer" data-validate-range="1,<?= $canAdd ?>" aria-label="Quantité, <?= $e($prod->getName()) ?>" class="co-qty-input">
                                    <small class="field-error" aria-live="polite"></small>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Ajouter au panier</button>
                                <small class="form-hint"><?= $inCart > 0 ? $inCart . ' dans le panier, ' : '' ?><?= FrontController::MAX_PER_PRODUCT ?> maximum</small>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php require __DIR__ . '/includes/pager.php'; ?>
        <?php endif; ?>
    </section>

    <section class="card co" id="panier" aria-label="Commande en 3 étapes" data-start-step="<?= $startStep ?>">
        <ol class="co-steps">
            <li data-step-mark="1" aria-current="step"><span>1</span> Panier</li>
            <li data-step-mark="2"><span>2</span> Livraison et paiement</li>
            <li><span>3</span> Reçu</li>
        </ol>

        <?php if ($cartNotices !== []): ?>
            <div class="alert alert-warning" role="status">
                <strong>Votre panier a changé</strong>
                <?php foreach ($cartNotices as $notice): ?><div><?= $e($notice) ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart['items'])): ?>
            <div class="empty-state">
                <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
                <p>Votre panier est vide. Ajoutez un produit du catalogue.</p>
            </div>
        <?php else: ?>
            <!-- ETAPE 1 : PANIER -->
            <div data-step="1">
                <h2 class="co-title" tabindex="-1">Votre panier</h2>
                <ul class="co-items">
                    <?php foreach ($cart['items'] as $item): ?>
                        <li>
                            <div class="co-item-name">
                                <strong><?= $e($item['name']) ?></strong>
                                <span><?= $tnd($item['price_tnd']) ?> l'unité</span>
                            </div>
                            <strong class="co-item-total"><?= $tnd($item['line_total']) ?></strong>
                            <form method="POST" action="index.php?action=cart_update" class="co-qty" data-validate="true" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <?= $filterFields ?>
                                <button type="submit" name="qty" value="<?= $item['qty'] - 1 ?>" <?= $item['qty'] <= 1 ? 'disabled' : '' ?> aria-label="Diminuer la quantité, <?= $e($item['name']) ?>">&minus;</button>
                                <span aria-label="Quantité"><?= $item['qty'] ?></span>
                                <button type="submit" name="qty" value="<?= $item['qty'] + 1 ?>" <?= $item['qty'] >= min(FrontController::MAX_PER_PRODUCT, $item['stock']) ? 'disabled' : '' ?> aria-label="Augmenter la quantité, <?= $e($item['name']) ?>">+</button>
                            </form>
                            <form method="POST" action="index.php?action=cart_remove" data-validate="true" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
                                <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                <?= $filterFields ?>
                                <button type="submit" class="co-remove" aria-label="Retirer <?= $e($item['name']) ?>"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Retirer</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <div class="co-free">
                    <label for="co-free-bar">
                        <?= $missing > 0 ? 'Plus que <strong>' . $tnd($missing) . '</strong> pour la livraison offerte' : '<strong>Livraison offerte</strong>' ?>
                    </label>
                    <progress id="co-free-bar" max="<?= FrontController::FREE_DELIVERY_FROM_TND ?>" value="<?= min($subtotal, FrontController::FREE_DELIVERY_FROM_TND) ?>"></progress>
                    <small>Livraison offerte dès <?= (int) FrontController::FREE_DELIVERY_FROM_TND ?> TND, sinon <?= $tnd(FrontController::DELIVERY_FEE_TND) ?>.</small>
                </div>

                <dl class="co-sums">
                    <dt>Sous-total</dt>
                    <dd><?= $tnd($subtotal) ?></dd>
                </dl>
                <button type="button" class="btn btn-primary btn-block" data-go-step="2" hidden>Continuer vers la livraison</button>
            </div>

            <!-- ETAPE 2 : LIVRAISON & PAIEMENT -->
            <form method="POST" action="index.php?action=checkout" id="checkout-form" class="form-stack" data-step="2" data-validate="true" novalidate>
                <h2 class="co-title" tabindex="-1">Livraison et paiement</h2>
                <input type="hidden" name="checkout_token" value="<?= bin2hex(random_bytes(8)) ?>">
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">

                <fieldset class="co-pay">
                    <legend>Mode de paiement</legend>
                    <?php foreach ($payMethods as $value => [$label, $icon, $hint]): ?>
                        <?php if ($value === 'pickup' && empty($pharmacies)) { continue; } ?>
                        <label class="co-pay-card">
                            <input type="radio" name="payment_method" value="<?= $value ?>" <?= $payMethod === $value ? 'checked' : '' ?>>
                            <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                            <span><strong><?= $e($label) ?></strong><small><?= $e($hint) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                    <small class="field-error"><?= $e($errors['payment_method'] ?? '') ?></small>
                </fieldset>

                <div class="form-row-2">
                    <div class="form-group">
                        <label for="chk_name">Nom complet *</label>
                        <input type="text" id="chk_name" name="customer_name" autocomplete="name" maxlength="120" required data-validate-type="name" data-validate-minlen="3" data-validate-maxlen="120" value="<?= $field('customer_name', $user?->getFullName()) ?>">
                        <small class="field-error" aria-live="polite"><?= $e($errors['customer_name'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="chk_phone">Téléphone *</label>
                        <input type="tel" id="chk_phone" name="customer_phone" placeholder="22345678" inputmode="numeric" maxlength="12" autocomplete="tel-national" required data-validate-type="phone" value="<?= $field('customer_phone', $user?->getPhone()) ?>">
                        <small class="field-error" aria-live="polite"><?= $e($errors['customer_phone'] ?? '') ?></small>
                    </div>
                </div>

                <fieldset class="co-fields" data-pay-for="cash_on_delivery card flouci">
                    <legend>Adresse de livraison</legend>
                    <div class="form-group">
                        <label for="chk_addr">Adresse *</label>
                        <input type="text" id="chk_addr" name="delivery_address" autocomplete="street-address" maxlength="255" required data-validate-minlen="8" data-validate-maxlen="255" value="<?= $field('delivery_address', $user?->getAddress()) ?>">
                        <small class="field-error" aria-live="polite"><?= $e($errors['delivery_address'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="chk_gov">Gouvernorat *</label>
                        <?php $selGov = $old['governorate'] ?? $user?->getGovernorate(); ?>
                        <select id="chk_gov" name="governorate" required>
                            <?php foreach ($govs as $gov): ?>
                                <option value="<?= $e($gov) ?>" <?= $selGov === $gov ? 'selected' : '' ?>><?= $e($gov) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error" aria-live="polite"><?= $e($errors['governorate'] ?? '') ?></small>
                    </div>
                </fieldset>

                <?php if (!empty($pharmacies)): ?>
                    <fieldset class="co-fields" data-pay-for="pickup">
                        <legend>Lieu de retrait</legend>
                        <div class="form-group">
                            <label for="chk_pharmacy">Pharmacie *</label>
                            <select id="chk_pharmacy" name="pickup_pharmacy_id" required>
                                <option value="">Choisissez une pharmacie</option>
                                <?php foreach ($pharmacies as $pharmacy): ?>
                                    <option value="<?= $pharmacy->getId() ?>" <?= ($old['pickup_pharmacy_id'] ?? '') === (string) $pharmacy->getId() ? 'selected' : '' ?>><?= $e($pharmacy->getGovernorate() . ' : ' . $pharmacy->getName()) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="field-error" aria-live="polite"><?= $e($errors['pickup_pharmacy_id'] ?? '') ?></small>
                        </div>
                        <p class="muted">Vous recevez un code à 6 chiffres à donner en réglant. Les articles vous attendent <?= OrderController::PICKUP_HOLD_HOURS ?> h, puis la commande est annulée. <?= OrderController::MAX_WAITING_PICKUPS ?> retraits en attente au maximum.</p>
                    </fieldset>
                <?php endif; ?>

                <?php if (isset($payMethods['flouci'])): ?>
                    <p class="muted" data-pay-for="flouci">Après « Valider », vous payez sur la page sécurisée de Flouci. Votre carte n'est jamais saisie sur ce site.</p>
                <?php endif; ?>
                <?php if (isset($payMethods['card'])): ?>
                <fieldset class="co-fields" data-pay-for="card">
                    <legend>Carte de test</legend>
                    <p class="co-warning"><strong>Simulation : ne saisissez pas une vraie carte.</strong> Utilisez 4242 4242 4242 4242, une date future et 123. Rien n'est enregistré.</p>
                    <div class="form-group">
                        <label for="chk_holder">Titulaire *</label>
                        <input type="text" id="chk_holder" name="card_holder" placeholder="Ex : Youssef Ben Ali" autocomplete="off" maxlength="120" required data-validate-type="name" data-validate-minlen="3" data-validate-maxlen="120" value="<?= $e($old['card_holder'] ?? '') ?>">
                        <small class="field-error" aria-live="polite"><?= $e($errors['card_holder'] ?? '') ?></small>
                    </div>
                    <div class="form-group">
                        <label for="chk_number">Numéro de carte *</label>
                        <input type="text" id="chk_number" name="card_number" class="mono" placeholder="4242 4242 4242 4242" inputmode="numeric" autocomplete="off" maxlength="23" required data-validate-type="card_number">
                        <small class="field-error" aria-live="polite"><?= $e($errors['card_number'] ?? '') ?></small>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="chk_exp">Expiration (MM/AA) *</label>
                            <input type="text" id="chk_exp" name="card_expiry" class="mono" placeholder="12/28" inputmode="numeric" autocomplete="off" maxlength="5" required data-validate-type="card_expiry">
                            <small class="field-error" aria-live="polite"><?= $e($errors['card_expiry'] ?? '') ?></small>
                        </div>
                        <div class="form-group">
                            <label for="chk_cvv">CVV *</label>
                            <input type="text" id="chk_cvv" name="card_cvv" class="mono" placeholder="123" inputmode="numeric" autocomplete="off" maxlength="4" required data-validate-type="card_cvv">
                            <small class="field-error" aria-live="polite"><?= $e($errors['card_cvv'] ?? '') ?></small>
                        </div>
                    </div>
                </fieldset>

                <?php endif; ?>

                <dl class="co-sums" id="co-sums" data-subtotal="<?= $subtotal ?>" data-fee="<?= $deliveryFee ?>" aria-live="polite">
                    <dt>Sous-total</dt>
                    <dd><?= $tnd($subtotal) ?></dd>
                    <dt>Livraison</dt>
                    <dd id="co-fee"><?= $currentFee > 0 ? $tnd($currentFee) : 'Offerte' ?></dd>
                    <dt class="co-sums-total">Total</dt>
                    <dd class="co-sums-total" id="co-total"><?= $tnd($subtotal + $currentFee) ?></dd>
                </dl>

                <div class="co-foot">
                    <button type="button" class="btn btn-outline" data-go-step="1" hidden>&larr; Panier</button>
                    <button type="submit" class="btn btn-primary">Valider la commande</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>

<section class="card" id="mes-commandes">
    <h2>Mes commandes</h2>
    <?php require __DIR__ . '/includes/orders_table.php'; ?>
</section>
<script src="assets/js/store-checkout.js?v=2" defer></script>
