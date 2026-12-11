<?php
declare(strict_types=1);
/**
 * Optional: creates a demo account with sample tasks.
 * Run from the project root:  php seed_demo.php
 * Demo login: demo@taskmanager.test / demo1234
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/src/db.php';

$pdo   = db();
$email = 'demo@taskmanager.test';

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    $userId = (int) $user['id'];
    echo "Demo user already exists (id {$userId}).\n";
} else {
    $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    $stmt->execute(['Demo User', $email, password_hash('demo1234', PASSWORD_DEFAULT)]);
    $userId = (int) $pdo->lastInsertId();
    echo "Demo user created (id {$userId}).\n";
}

$stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM tasks WHERE user_id = ?');
$stmt->execute([$userId]);
if ((int) $stmt->fetch()['c'] === 0) {
    $today = new DateTimeImmutable('today');
    $samples = [
        ['Prepare LogicFast task submission', 'Push the Mini Task Manager code to GitHub with README and screenshots.', 'In Progress', $today->modify('+1 day')->format('Y-m-d')],
        ['Revise PHP and MySQL basics', 'Go through CRUD, PDO prepared statements and sessions once more.', 'Pending', $today->modify('+3 days')->format('Y-m-d')],
        ['Design dashboard layout', 'Clean responsive layout for mobile and desktop.', 'Completed', $today->modify('-1 day')->format('Y-m-d')],
        ['Test login and registration', 'Check validation, wrong password error and duplicate email handling.', 'Completed', $today->format('Y-m-d')],
        ['Plan next week study topics', 'Laravel routes, controllers and Blade templates.', 'Pending', $today->modify('+6 days')->format('Y-m-d')],
    ];
    $insert = $pdo->prepare(
        'INSERT INTO tasks (user_id, title, description, status, due_date) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($samples as $s) {
        $insert->execute([$userId, $s[0], $s[1], $s[2], $s[3]]);
    }
    echo 'Sample tasks added: ' . count($samples) . "\n";
} else {
    echo "Demo user already has tasks, skipping samples.\n";
}

echo "Demo login: {$email} / demo1234\n";
