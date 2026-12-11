<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$data  = request_body();
$email = trim(strtolower((string) ($data['email'] ?? '')));
$pass  = (string) ($data['password'] ?? '');

$errors = [];
if ($email === '') {
    $errors['email'] = 'Email is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if ($pass === '') {
    $errors['password'] = 'Password is required.';
}
if ($errors !== []) {
    json_error('Please fix the highlighted fields.', 422, $errors);
}

$stmt = db()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

// Same message for unknown email and wrong password (do not reveal which).
if (!$user || !password_verify($pass, $user['password_hash'])) {
    json_error('Invalid email or password.', 401);
}

start_session();
session_regenerate_id(true);
$_SESSION['user_id'] = (int) $user['id'];

json_response([
    'success' => true,
    'message' => 'Logged in successfully.',
    'user'    => ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email']],
]);
