<?php
declare(strict_types=1);
/**
 * Optional: creates a demo account with sample tasks.
 * Run from the project root:  php seed_demo.php
 * Demo login: demo@taskmanager.test / demo1234
 *
 * Note: the "Try Demo Account" button on the login page does the same
 * thing automatically, so running this script is no longer required.
 * Both paths share ensure_demo_account() in src/demo_account.php.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/demo_account.php';

$demo = ensure_demo_account(db());

echo $demo['created']
    ? "Demo user created (id {$demo['id']}).\n"
    : "Demo user already exists (id {$demo['id']}).\n";
echo $demo['samples_added'] > 0
    ? 'Sample tasks added: ' . $demo['samples_added'] . "\n"
    : "Demo user already has tasks, skipping samples.\n";
echo 'Demo login: ' . DEMO_EMAIL . ' / ' . DEMO_PASSWORD . "\n";
