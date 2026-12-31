<?php

declare(strict_types=1);

/**
 * Tests sans base de données du contrôle de saisie commun (Controller::checkFormat).
 * Lancer : php tests/validation_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/Controller.php';

// [type, valeur, accepté ?]
$cases = [
    ['name', 'Amira Ben Salah', true], ['name', "Zoé D'Angelo-Trabelsi", true], ['name', 'محمد العربي', true], ['name', '', true],
    ['name', 'Ali123', false], ['name', 'Ali @#', false], ['name', '<b>Ali</b>', false], ['name', '---', false], ['name', 'Aaaaaaa', false],
    ['name', 'Amira!', false], ['name', 'Jean/Paul', false], ['name', 'Ahmed_Ben', false], ['name', 'Sami.K', false],
    ['contact_name', 'Sami Ben Ali (Frère)', true], ['contact_name', "Lina D'Angelo-Trabelsi", true], ['contact_name', 'أميرة بن صالح', true],
    ['contact_name', 'Sami 22111222', false], ['contact_name', 'Ali @#', false], ['contact_name', '<b>Sami</b>', false],
    ['label', 'Infirmier(ère) Bloc Opératoire', true], ['label', '14 Avenue Habib Bourguiba, Tunis', true], ['label', 'Soins & Santé', true],
    ['label', 'Poste $$$', false], ['label', 'Titre <script>', false], ['label', 'a\\b', false], ['label', '12345', false],
    ['chars', '4 500 - 6 000 TND', true], ['chars', '1000 mg', true], ['chars', '1200', true], ['chars', '100 $', false],
    ['text', 'TA < 140, douleur (7/10) ?', true], ['text', '!!!!!!!!!!!!', false], ['text', '1234567890', false], ['text', 'aaaaaaaaaaaaaaa', false],
];

$failures = 0;
foreach ($cases as [$type, $value, $accepted]) {
    if ((Controller::checkFormat(['Champ' => [$type, $value]]) === []) !== $accepted) {
        $failures++;
        echo "ECHEC {$type} « {$value} »\n";
    }
}
if (Controller::checkFormat(['Champ' => ['label', 'abcdef', 5]]) === []) {
    $failures++;
    echo "ECHEC longueur maximale\n";
}
foreach (['Password1' => true, 'Éàbcdef1' => true, 'password1' => false, 'PASSWORD1' => false, 'Password' => false, 'Pass1' => false, str_repeat('Aa1', 45) => false] as $password => $accepted) {
    if (Controller::isStrongPassword($password) !== $accepted) {
        $failures++;
        echo "ECHEC mot de passe {$password}\n";
    }
}
echo $failures === 0 ? "OK\n" : "{$failures} échec(s)\n";
exit($failures === 0 ? 0 : 1);
