<?php
declare(strict_types=1);

/** Send a JSON response and stop. */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/** Send a JSON error response and stop. */
function json_error(string $message, int $status = 422, array $fields = []): void
{
    $body = ['success' => false, 'message' => $message];
    if ($fields !== []) {
        $body['errors'] = $fields;
    }
    json_response($body, $status);
}

/** Read the JSON request body as an array (empty array if none/invalid). */
function request_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Start the session once, with safe cookie settings. */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https, // Secure flag only when actually on HTTPS
    ]);
    session_start();
}

/** The logged-in user's id, or null. */
function current_user_id(): ?int
{
    start_session();
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

/** Require login; returns the user id or sends a 401 JSON error. */
function require_login(): int
{
    $id = current_user_id();
    if ($id === null) {
        json_error('Please log in first.', 401);
    }
    return $id;
}

/**
 * Log a user in: fresh session id (prevents session fixation),
 * then remember the user id. Used by login, register and demo login.
 */
function login_user(int $userId): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

/** Shape a task row for the API (stable types for the frontend). */
function present_task(array $row): array
{
    return [
        'id'          => (int) $row['id'],
        'title'       => $row['title'],
        'description' => $row['description'],
        'status'      => $row['status'],
        'due_date'    => $row['due_date'],
        'created_at'  => $row['created_at'],
        'updated_at'  => $row['updated_at'],
    ];
}
