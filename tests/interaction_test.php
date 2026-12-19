<?php

declare(strict_types=1);

/**
 * Tests sans base de données de la matrice d'interactions.
 * Lancer : php tests/interaction_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/MedicationController.php';

$check = static function (string $a, string $b, string $expected): void {
    $forward = MedicationController::findInteraction($a, $b);
    $reverse = MedicationController::findInteraction($b, $a);
    $ok = $forward['level'] === $expected && $forward === $reverse;
    echo ($ok ? 'OK    ' : 'ECHEC ') . "{$a} + {$b} : {$forward['level']} ({$forward['title']})\n";
    if (!$ok) {
        exit(1);
    }
};

$check('Ibuprofène', 'Acétylsalicylate de lysine', 'major');
$check('Ibuprofène', 'Acénocoumarol', 'major');
$check('Diclofénac', 'Clopidogrel', 'major');
$check('Diclofénac', 'Ibuprofène', 'major');
$check('Paracétamol', 'Paracétamol', 'caution');
$check('Amoxicilline + acide clavulanique', 'Diosmectite', 'caution');
$check('Azithromycine', 'Alcool', 'caution');
$check('Cétirizine', 'Desloratadine', 'caution');
$check('Paracétamol', 'Amoxicilline', 'none');
$check('Metformine', 'Amlodipine', 'none');
// Médicament combiné : la règle la plus grave l'emporte
$check('Paracétamol + ibuprofène', 'Acénocoumarol', 'major');
// Molécule inconnue : jamais « aucune interaction »
$check('Molécule X', 'Paracétamol', 'unknown');
$check('Paracétamol + codéine', 'Amoxicilline', 'unknown');
