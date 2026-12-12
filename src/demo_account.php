<?php
declare(strict_types=1);

/**
 * Demo account handling, shared by seed_demo.php (CLI) and
 * public/api/demo.php (the one-click "Try Demo Account" button).
 *
 * ensure_demo_account() is idempotent and only ever touches the demo
 * user: it creates the account + sample tasks when missing, resets the
 * demo password back to the public demo password if it was changed,
 * and re-adds sample tasks only when the demo user has none. Real user
 * accounts are never read or modified here.
 */
const DEMO_NAME     = 'Demo User';
const DEMO_EMAIL    = 'demo@taskmanager.test';
const DEMO_PASSWORD = 'demo1234';

/** Sample tasks for the demo account (dates relative to today). */
function demo_sample_tasks(): array
{
    $today = new DateTimeImmutable('today');
    return [
        ['Prepare LogicFast task submission', 'Push the Mini Task Manager code to GitHub with README and screenshots.', 'In Progress', $today->modify('+1 day')->format('Y-m-d')],
        ['Revise PHP and MySQL basics', 'Go through CRUD, PDO prepared statements and sessions once more.', 'Pending', $today->modify('+3 days')->format('Y-m-d')],
        ['Design dashboard layout', 'Clean responsive layout for mobile and desktop.', 'Completed', $today->modify('-1 day')->format('Y-m-d')],
        ['Test login and registration', 'Check validation, wrong password error and duplicate email handling.', 'Completed', $today->format('Y-m-d')],
        ['Plan next week study topics', 'Laravel routes, controllers and Blade templates.', 'Pending', $today->modify('+6 days')->format('Y-m-d')],
    ];
}

/**
 * Make sure the demo account exists and is usable.
 * Returns ['id' => int, 'name' => string, 'email' => string, 'created' => bool, 'samples_added' => int]
 */
function ensure_demo_account(PDO $pdo): array
{
    $stmt = $pdo->prepare('SELECT id, name, password_hash FROM users WHERE email = ?');
    $stmt->execute([DEMO_EMAIL]);
    $user    = $stmt->fetch();
    $created = false;

    if (!$user) {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([DEMO_NAME, DEMO_EMAIL, password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT)]);
        $userId  = (int) $pdo->lastInsertId();
        $created = true;
    } else {
        $userId = (int) $user['id'];
        // The demo password is public, so keep it working even if a
        // visitor changed it while playing with the demo account.
        if (!password_verify(DEMO_PASSWORD, $user['password_hash'])) {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT), $userId]);
        }
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM tasks WHERE user_id = ?');
    $stmt->execute([$userId]);
    $samplesAdded = 0;
    if ((int) $stmt->fetch()['c'] === 0) {
        $insert = $pdo->prepare(
            'INSERT INTO tasks (user_id, title, description, status, due_date) VALUES (?, ?, ?, ?, ?)'
        );
        foreach (demo_sample_tasks() as $s) {
            $insert->execute([$userId, $s[0], $s[1], $s[2], $s[3]]);
            $samplesAdded++;
        }
    }

    return [
        'id'            => $userId,
        'name'          => DEMO_NAME,
        'email'         => DEMO_EMAIL,
        'created'       => $created,
        'samples_added' => $samplesAdded,
    ];
}
