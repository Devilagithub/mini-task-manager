<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_error('Method not allowed.', 405);
}

$userId = require_login();

$stmt = db()->prepare('SELECT id, name, email FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) {
    json_error('Please log in first.', 401);
}

json_response([
    'success' => true,
    'user'    => ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email']],
]);
