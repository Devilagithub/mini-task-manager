<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';

const STATUSES = ['Pending', 'In Progress', 'Completed'];

$userId = require_login();
$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];

/** Validate task fields from the request body. Returns [cleanData, errors]. */
function validate_task(array $data): array
{
    $title       = trim((string) preg_replace('/\s+/', ' ', (string) ($data['title'] ?? ''))); // tidy extra spaces
    $description = trim((string) ($data['description'] ?? ''));
    $status      = trim((string) ($data['status'] ?? 'Pending'));
    $dueDate     = trim((string) ($data['due_date'] ?? ''));

    $errors = [];
    if ($title === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($title) > 150) {
        $errors['title'] = 'Title must be 150 characters or less.';
    }
    if (mb_strlen($description) > 1000) {
        $errors['description'] = 'Description must be 1000 characters or less.';
    }
    if (!in_array($status, STATUSES, true)) {
        $errors['status'] = 'Status must be Pending, In Progress, or Completed.';
    }
    if ($dueDate !== '') {
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $dueDate);
        if ($d === false || $d->format('Y-m-d') !== $dueDate) {
            $errors['due_date'] = 'Due date must be a valid date (YYYY-MM-DD).';
        }
    }

    return [[
        'title'       => $title,
        'description' => $description,
        'status'      => $status,
        'due_date'    => $dueDate === '' ? null : $dueDate,
    ], $errors];
}

/** Fetch one of the current user's tasks, or send 404. */
function find_own_task(PDO $pdo, int $userId, int $taskId): array
{
    $stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$taskId, $userId]);
    $task = $stmt->fetch();
    if (!$task) {
        json_error('Task not found.', 404);
    }
    return $task;
}

switch ($method) {
    case 'GET':
        // List my tasks, optionally filtered: /api/tasks.php?status=Pending
        $status = trim((string) ($_GET['status'] ?? ''));
        if ($status !== '' && $status !== 'All' && !in_array($status, STATUSES, true)) {
            json_error('Invalid status filter.', 422, ['status' => 'Use Pending, In Progress, Completed, or All.']);
        }

        // Optional search text and sort order.
        $search = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($search) > 100) {
            json_error('Search text is too long.', 422, ['q' => 'Use 100 characters or less.']);
        }
        $sorts = [
            'due'    => '(due_date IS NULL), due_date ASC, id DESC',
            'newest' => 'id DESC',
            'oldest' => 'id ASC',
            'title'  => 'title COLLATE NOCASE ASC, id DESC',
        ];
        $sort = trim((string) ($_GET['sort'] ?? 'due'));
        if (!isset($sorts[$sort])) {
            json_error('Invalid sort order.', 422, ['sort' => 'Use due, newest, oldest, or title.']);
        }

        $where  = ['user_id = ?'];
        $params = [$userId];
        if ($status !== '' && $status !== 'All') {
            $where[]  = 'status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            // Escape LIKE wildcards so % and _ in the search are literal.
            $like     = '%' . strtr($search, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
            $where[]  = "(title LIKE ? ESCAPE '\\' OR description LIKE ? ESCAPE '\\')";
            $params[] = $like;
            $params[] = $like;
        }
        $stmt = $pdo->prepare(
            'SELECT * FROM tasks WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $sorts[$sort]
        );
        $stmt->execute($params);
        $tasks = array_map('present_task', $stmt->fetchAll());

        // Counts per status (for the dashboard summary cards).
        $stmt = $pdo->prepare('SELECT status, COUNT(*) AS c FROM tasks WHERE user_id = ? GROUP BY status');
        $stmt->execute([$userId]);
        $counts = ['Pending' => 0, 'In Progress' => 0, 'Completed' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }

        // Overdue = past due date and not completed.
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) AS c FROM tasks
             WHERE user_id = ? AND status != 'Completed'
               AND due_date IS NOT NULL AND due_date < date('now', 'localtime')"
        );
        $stmt->execute([$userId]);
        $counts['Overdue'] = (int) $stmt->fetch()['c'];

        json_response(['success' => true, 'tasks' => $tasks, 'counts' => $counts]);
        break;

    case 'POST':
        [$clean, $errors] = validate_task(request_body());
        if ($errors !== []) {
            json_error('Please fix the highlighted fields.', 422, $errors);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO tasks (user_id, title, description, status, due_date) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $clean['title'], $clean['description'], $clean['status'], $clean['due_date']]);
        $task = find_own_task($pdo, $userId, (int) $pdo->lastInsertId());
        json_response(['success' => true, 'message' => 'Task created.', 'task' => present_task($task)], 201);
        break;

    case 'PUT':
    case 'PATCH':
        $data   = request_body();
        $taskId = (int) ($data['id'] ?? ($_GET['id'] ?? 0));
        if ($taskId <= 0) {
            json_error('Task id is required.', 422, ['id' => 'Task id is required.']);
        }
        find_own_task($pdo, $userId, $taskId); // 404 if not mine / not found

        [$clean, $errors] = validate_task($data);
        if ($errors !== []) {
            json_error('Please fix the highlighted fields.', 422, $errors);
        }
        $stmt = $pdo->prepare(
            'UPDATE tasks SET title = ?, description = ?, status = ?, due_date = ?,
             updated_at = datetime(\'now\') WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$clean['title'], $clean['description'], $clean['status'], $clean['due_date'], $taskId, $userId]);
        $task = find_own_task($pdo, $userId, $taskId);
        json_response(['success' => true, 'message' => 'Task updated.', 'task' => present_task($task)]);
        break;

    case 'DELETE':
        $data   = request_body();
        $taskId = (int) ($data['id'] ?? ($_GET['id'] ?? 0));
        if ($taskId <= 0) {
            json_error('Task id is required.', 422, ['id' => 'Task id is required.']);
        }
        find_own_task($pdo, $userId, $taskId);
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $stmt->execute([$taskId, $userId]);
        json_response(['success' => true, 'message' => 'Task deleted.']);
        break;

    default:
        json_error('Method not allowed.', 405);
}
