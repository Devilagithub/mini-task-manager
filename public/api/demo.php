<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/demo_account.php';

/**
 * POST /api/demo.php — one-click demo login.
 *
 * Creates the demo account + sample tasks if they do not exist yet
 * (for example on a fresh live deployment where seed_demo.php was
 * never run), then logs the visitor in as the demo user.
 * Only the demo account is touched; no other user is affected.
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

// Basic rate limit: at most 10 demo logins per minute per IP, kept in
// the session so no extra table is needed.
start_session();
$now   = time();
$hits  = array_filter($_SESSION['demo_hits'] ?? [], fn ($t) => $t > $now - 60);
if (count($hits) >= 10) {
    json_error('Too many demo logins. Please wait a minute and try again.', 429);
}
$hits[]               = $now;
$_SESSION['demo_hits'] = array_values($hits);

$demo = ensure_demo_account(db());

login_user($demo['id']);

json_response([
    'success' => true,
    'message' => 'Logged in to the demo account.',
    'user'    => ['id' => $demo['id'], 'name' => $demo['name'], 'email' => $demo['email']],
]);
