<?php

declare(strict_types=1);

/**
 * Tests sans base de données de la protection contre l'injection de formule (export CSV).
 * Lancer : php tests/csv_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/AdminController.php';

$cases = [
    '=1+1'             => "'=1+1",
    '+21622345678'     => "'+21622345678",
    '-2'               => "'-2",
    '@SUM(A1)'         => "'@SUM(A1)",
    "\t=cmd"           => "'\t=cmd",
    ' =HYPERLINK("x")' => "' =HYPERLINK(\"x\")",
    'Youssef Ben Ali'  => 'Youssef Ben Ali',
    'a=b'              => 'a=b',
    '2026-12-29'       => '2026-12-29',
    ''                 => '',
];
foreach ($cases as $input => $expected) {
    $ok = AdminController::csvCell($input) === $expected;
    echo ($ok ? 'OK    ' : 'ECHEC ') . json_encode((string) $input) . "\n";
    if (!$ok) {
        exit(1);
    }
}
