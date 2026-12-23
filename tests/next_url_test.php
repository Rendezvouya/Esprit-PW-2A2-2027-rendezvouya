<?php

declare(strict_types=1);

/**
 * Test sans base de données de l'adresse de retour après connexion (redirections ouvertes).
 * Lancer : php tests/next_url_test.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require_once __DIR__ . '/../controllers/AuthController.php';

$allowed = [
    'index.php?action=directory',
    'index.php?action=doctor_profile&id=4&prefill_reason=Douleur+%C3%A0+l%27%C3%A9paule#reserver',
];
$refused = [
    '',
    'index.php',
    'https://pirate.tn',
    '//pirate.tn/index.php?action=login',
    '/\\pirate.tn',
    'index.php.pirate.tn?x=1',
    'javascript:alert(1)//index.php?',
    ' index.php?action=home',
    "index.php?action=home\r\nSet-Cookie: x=1",
    "index.php?action=home\n",
    'index.php?x="><script>',
    ['index.php?action=home'],
    null,
];

$check = static function (mixed $url, string $expected): void {
    $ok = AuthController::safeNextUrl($url) === $expected;
    echo ($ok ? 'OK    ' : 'ECHEC ') . ($expected === '' ? 'refusé  ' : 'accepté ') . json_encode($url, JSON_UNESCAPED_SLASHES) . "\n";
    if (!$ok) {
        exit(1);
    }
};
foreach ($allowed as $url) {
    $check($url, $url);
}
foreach ($refused as $url) {
    $check($url, '');
}
