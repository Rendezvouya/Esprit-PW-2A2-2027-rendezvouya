<?php

declare(strict_types=1);

/**
 * Auto-seeder exécuté au démarrage du conteneur Railway/Docker
 * (utilisable aussi en local : php config/auto_seed.php).
 *
 * 1. Base vide                      -> importe database.sql puis database_doctors_seed.sql
 * 2. Base existante sans `reviews`  -> importe seulement la partie [MODULES MED.TN] de database.sql
 * 3. Base sans `patient_passports`  -> importe seulement la partie MODULES PRO
 * 4. Base sans `order_items`        -> importe seulement la partie MODULE PANIER
 * 5. Base sans `owner_id`           -> importe à partir de la partie MODULE OFFRES
 * 6. Base sans `login_attempts`     -> importe à partir de la partie MODULE COMPLEMENTS
 * 7. Base sans `products.image`     -> importe à partir de la partie MODULE PHOTOS PRODUITS
 * 8. Base sans `blood_registrations` -> importe à partir de la partie MODULE DON DU SANG
 * 9. Base sans `orders.paid_at`     -> importe seulement la partie MODULE COMMANDES
 * 10. Base à jour                   -> ne fait rien
 */
require_once __DIR__ . '/database.php';

const MODULES_MARKER = '-- [MODULES MED.TN]';
const PRO_MARKER = '-- [MODULES PRO]';
const CART_MARKER = '-- [MODULE PANIER]';
const OFFERS_MARKER = '-- [MODULE OFFRES]';
const EXTRAS_MARKER = '-- [MODULE COMPLEMENTS]';
const PHOTOS_MARKER = '-- [MODULE PHOTOS PRODUITS]';
const BLOOD_MARKER = '-- [MODULE DON DU SANG]';
const ORDERS_MARKER = '-- [MODULE COMMANDES]';
const BLOOD_CENTERS_MARKER = '-- [MODULE CENTRES SANG]';

try {
    $pdo = Database::getConnexion();
    $hasTable = static fn (string $table): bool => (bool) $pdo->query("SHOW TABLES LIKE '{$table}'")->fetchColumn();
    $schema = (string) file_get_contents(__DIR__ . '/../database.sql');

    // Apostrophes oubliées dans les textes de démonstration ; un texte modifié par l'admin n'est pas touché
    $fixDemoTexts = static function () use ($pdo): void {
        foreach (['product_categories' => ['chambres d inhalation', 'Trousses d urgence'], 'products' => ['taux d oxygène']] as $table => $texts) {
            $fix = $pdo->prepare("UPDATE {$table} SET description = REPLACE(description, :old, :new) WHERE description LIKE :like");
            foreach ($texts as $text) {
                $fix->execute([':old' => $text, ':new' => str_replace(' d ', " d'", $text), ':like' => "%{$text}%"]);
            }
        }
    };

    if (!$hasTable('users')) {
        echo "[auto_seed] Base vide : import du schéma complet et des médecins...\n";
        $scripts = [$schema, (string) file_get_contents(__DIR__ . '/../database_doctors_seed.sql')];
    } elseif (!$hasTable('reviews')) {
        echo "[auto_seed] Base existante : ajout des modules Med.tn...\n";
        $scripts = [(string) strstr($schema, MODULES_MARKER)];
    } elseif (!$hasTable('patient_passports')) {
        echo "[auto_seed] Base existante : ajout du passeport médical...\n";
        $scripts = [(string) strstr($schema, PRO_MARKER)];
    } elseif (!$hasTable('order_items')) {
        echo "[auto_seed] Base existante : ajout des lignes de commande et du retrait en pharmacie...\n";
        $scripts = [(string) strstr($schema, CART_MARKER)];
    } elseif (!$pdo->query("SHOW COLUMNS FROM clinic_offers LIKE 'owner_id'")->fetchColumn()) {
        echo "[auto_seed] Base existante : ajout du propriétaire des offres...\n";
        $scripts = [(string) strstr($schema, OFFERS_MARKER)];
    } elseif (!$hasTable('login_attempts')) {
        echo "[auto_seed] Base existante : ajout des spécialités et de la limite de connexion...\n";
        $scripts = [(string) strstr($schema, EXTRAS_MARKER)];
    } elseif (!$pdo->query("SHOW COLUMNS FROM products LIKE 'image'")->fetchColumn()) {
        echo "[auto_seed] Base existante : ajout des photos de produits...\n";
        $scripts = [(string) strstr($schema, PHOTOS_MARKER)];
    } elseif (!$hasTable('blood_registrations')) {
        echo "[auto_seed] Base existante : ajout du module don du sang...\n";
        $scripts = [(string) strstr($schema, BLOOD_MARKER)];
    } elseif (!$pdo->query("SHOW COLUMNS FROM orders LIKE 'paid_at'")->fetchColumn()) {
        echo "[auto_seed] Base existante : ajout du code de retrait et du paiement Flouci...\n";
        $scripts = [(string) strstr($schema, ORDERS_MARKER)];
    } elseif (!$hasTable('blood_centers')) {
        echo "[auto_seed] Base existante : ajout des centres de transfusion sanguine...\n";
        $scripts = [(string) strstr($schema, BLOOD_CENTERS_MARKER)];
    } else {
        $fixDemoTexts();
        echo "[auto_seed] Base déjà à jour.\n";
        exit(0);
    }

    // Autorise plusieurs requêtes SQL dans un seul exec()
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
    foreach ($scripts as $sql) {
        // Supprimer CREATE DATABASE / USE pour importer dans la base Railway (ex: `railway`)
        $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;/ims', '', $sql) ?? $sql;
        $sql = preg_replace('/^\s*USE\s+`?[^`;\s]+`?\s*;/im', '', $sql) ?? $sql;
        $pdo->exec($sql);
    }

    if (!$hasTable('blood_centers')) { // dernière partie de database.sql
        throw new RuntimeException('import incomplet, vérifiez database.sql');
    }
    $fixDemoTexts();
    echo "[auto_seed] Import terminé.\n";
} catch (Throwable $e) {
    fwrite(STDERR, '[auto_seed] Erreur : ' . $e->getMessage() . "\n");
}
