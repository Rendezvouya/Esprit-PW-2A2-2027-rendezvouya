<?php

declare(strict_types=1);

/**
 * Tests sans base de données des règles des produits et des catégories (Module 4).
 * Lancer : php tests/product_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/AdminController.php';

$check = static function (string $name, bool $ok): void {
    echo ($ok ? 'OK    ' : 'ECHEC ') . $name . "\n";
    if (!$ok) {
        exit(1);
    }
};
$valid = ['category_id' => '1', 'name' => 'Oxymètre', 'sku' => 'rdv-oxy-02', 'price_tnd' => '68', 'stock' => '10', 'description' => 'Mesure rapide'];
/** Champs refusés quand on remplace une partie d'un formulaire correct. */
$refused = static fn (array $changes): array => array_keys(AdminController::readProduct($changes + $valid)[1]);

[$values, $errors] = AdminController::readProduct(['price_tnd' => '12,5'] + $valid);
$check('produit correct accepté', $errors === []);
$check('référence mise en majuscules', $values[':sku'] === 'RDV-OXY-02');
$check('prix avec une virgule', $values[':price'] === 12.5);
$check('prix nul après arrondi refusé', $refused(['price_tnd' => '0.001']) === ['price_tnd']);
$check('prix négatif ou en lettres refusé', $refused(['price_tnd' => '-5']) === ['price_tnd'] && $refused(['price_tnd' => 'abc']) === ['price_tnd']);
$check('stock décimal, négatif ou vide refusé', $refused(['stock' => '2.5']) === ['stock'] && $refused(['stock' => '-1']) === ['stock'] && $refused(['stock' => '']) === ['stock']);
$check('stock 0 accepté', $refused(['stock' => '0']) === []);
$check('référence avec espace ou symbole refusée', $refused(['sku' => 'a b!']) === ['sku']);
$check('nom trop court refusé', in_array('name', $refused(['name' => 'ab']), true));

$check('catégorie correcte, même en arabe', AdminController::checkCategory('Soins', '') === [] && AdminController::checkCategory('أدوية', '') === []);
$check('catégorie trop courte ou avec symboles refusée', AdminController::checkCategory('ab', '') !== [] && AdminController::checkCategory('Soins <b>', '') !== []);

$check('recherche : un mot par élément, sans le pluriel', FrontController::searchWords('  Tensiomètres   omron ') === ['Tensiomètre', 'omron']);
$check('recherche : les mots courts restent entiers', FrontController::searchWords('gaz bas') === ['gaz', 'bas']);
$check('recherche vide', FrontController::searchWords('   ') === []);
$check('recherche : 10 mots au maximum', count(FrontController::searchWords(str_repeat('mot ', 25))) === 10);

$check('stock faible à 5, pas à 6', ProductModel::fromArray(['stock' => 5])->isLowStock() && !ProductModel::fromArray(['stock' => 6])->isLowStock());
$category = ProductCategoryModel::fromArray(['id' => '3', 'name' => 'Soins', 'slug' => 'soins', 'description' => 'Texte', 'product_count' => '2']);
$check('catégorie lue depuis la base', [$category->getId(), $category->getName(), $category->getSlug(), $category->getDescription(), $category->getProductCount()] === [3, 'Soins', 'soins', 'Texte', 2]);
