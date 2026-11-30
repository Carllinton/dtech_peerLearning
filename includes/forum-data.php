<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/evolution.php';

function log_xp(int $learner, string $event, int $amount): void
{
    db_exec('INSERT INTO xp_logs (learner_id,action_type,xp_awarded) VALUES (?,?,?)', 'isi', [$learner, $event, $amount]);
}

function transaction(callable $operation): mixed
{
    static $depth = 0;
    $savepoint = 'dtech_nested_' . $depth;
    if ($depth === 0) {
        db()->begin_transaction();
    } else {
        db_exec("SAVEPOINT $savepoint");
    }
    $depth++;
    try {
        $result = $operation();
        if ($depth === 1) {
            db()->commit();
        } else {
            db_exec("RELEASE SAVEPOINT $savepoint");
        }
        return $result;
    } catch (Throwable $failure) {
        if ($depth === 1) {
            db()->rollback();
        } else {
            db_exec("ROLLBACK TO SAVEPOINT $savepoint");
        }
        throw $failure;
    } finally {
        $depth--;
    }
}

function author_badge(array $row): string
{
    $name = $row['full_name'];
    $parts = preg_split('/\s+/u', trim($name));
    $initials = mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '');
    return '<span data-author-id="' . e($row['learner_id']) . '" data-theme="' . e($row['css_theme']) . '" class="global-author-group ' . e($row['css_theme']) . '"><span class="global-avatar-frame" aria-hidden="true">'
        . e($initials) . '</span><span><strong>' . e($name) . '</strong><small class="global-rank-badge">'
        . e($row['title_rank']) . '</small></span></span>';
}

function post_ticket(string $scope): string
{
    $_SESSION['post_tickets'][$scope] ??= bin2hex(random_bytes(16));
    return $_SESSION['post_tickets'][$scope];
}

function check_ticket(string $scope): bool
{
    $value = $_POST['ticket'] ?? '';
    return isset($_SESSION['post_tickets'][$scope]) && is_string($value)
        && hash_equals($_SESSION['post_tickets'][$scope], $value);
}

function text_input(string $key, int $limit): string
{
    return post_str($key, $limit+1);
}

function valid_text(string $text, int $limit): bool
{
    return $text !== '' && mb_strlen($text) <= $limit;
}

function not_found(): never
{
    http_response_code(404);
    exit('This post is unavailable.');
}
