<?php

declare(strict_types=1);

/**
 * Tests sans base de données des règles du module don du sang.
 * Lancer : php tests/blood_drive_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/BloodDriveController.php';

$day = '2027-06-15';
$check = static fn (string $birth, string $name = 'Salma Jaziri', string $phone = '22111222', string $group = 'O+'): array
    => array_keys(BloodDriveController::checkDonor($name, $phone, $birth, $group, $day));

$drive = BloodDriveModel::fromArray(['drive_date' => $day, 'start_time' => '09:00:00', 'end_time' => '15:00:00', 'capacity' => 3, 'registered_count' => 2]);

$cases = [
    '18 ans le jour même'      => $check('2009-06-15') === [],
    '18 ans le lendemain'      => $check('2009-06-16') === ['birth_date'],
    '65 ans'                   => $check('1961-06-16') === [],
    '66 ans le jour même'      => $check('1961-06-15') === ['birth_date'],
    'date inexistante'         => $check('2000-02-30') === ['birth_date'],
    'né après la collecte'     => $check('2030-01-01') === ['birth_date'],
    'né dans le futur'         => array_keys(BloodDriveController::checkDonor('Salma Jaziri', '22111222', date('Y-m-d', strtotime('+1 year')), 'O+', date('Y-m-d', strtotime('+25 years')))) === ['birth_date'],
    'nom avec chiffres'        => $check('2000-01-01', 'Salma123') === ['full_name'],
    'téléphone invalide'       => $check('2000-01-01', 'Salma Jaziri', '12345678') === ['phone'],
    'groupe sanguin inexistant' => $check('2000-01-01', 'Salma Jaziri', '22111222', 'Z+') === ['blood_group'],
    'ouverte avant la fin'     => !$drive->isOver("{$day} 14:59"),
    'terminée à la fin'        => $drive->isOver("{$day} 15:00"),
    'une place restante'       => $drive->getPlacesLeft() === 1,
];

$failures = array_keys(array_filter($cases, static fn (bool $passed): bool => !$passed));
foreach ($failures as $name) {
    echo "ECHEC {$name}\n";
}
echo $failures === [] ? "OK\n" : count($failures) . " échec(s)\n";
exit($failures === [] ? 0 : 1);
