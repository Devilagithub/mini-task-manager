<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$data  = request_body();
$name  = trim((string) preg_replace('/\s+/', ' ', (string) ($data['name'] ?? ''))); // tidy extra spaces
$email = trim(strtolower((string) ($data['email'] ?? '')));
$pass  = (string) ($data['password'] ?? '');

$errors = [];
if ($name === '') {
    $errors['name'] = 'Name is required.';
} elseif (mb_strlen($name) < 2) {
    $errors['name'] = 'Name must be at least 2 characters.';
}
if ($email === '') {
    $errors['email'] = 'Email is required.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}
if ($pass === '') {
    $errors['password'] = 'Password is required.';
} elseif (strlen($pass) < 6) {
    $errors['password'] = 'Password must be at least 6 characters.';
}
if ($errors !== []) {
    json_error('Please fix the highlighted fields.', 422, $errors);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    json_error('An account with this email already exists. Please log in.', 409, [
        'email' => 'This email is already registered.',
    ]);
}

$stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
$stmt->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
$userId = (int) $pdo->lastInsertId();

login_user($userId);

json_response([
    'success' => true,
    'message' => 'Account created. Welcome!',
    'user'    => ['id' => $userId, 'name' => $name, 'email' => $email],
], 201);
