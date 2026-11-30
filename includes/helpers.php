<?php
/**
 * Small shared helpers: escaping, URLs, redirects, flash toasts.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/content.php';
require_once __DIR__ . '/icons.php';

/** Escape for HTML output. Use on every value echoed into a page. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** App-relative URL: url('forum.php') → /dtech/forum.php */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL for a file in /assets with a cache-busting version. */
function asset(string $path): string
{
    $file = __DIR__ . '/../assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

// --- Flash messages (shown as toasts on the next page) ---------------------

/** $type: success | error | info */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

// --- Request input --------------------------------------------------------

/** Trimmed string from $_POST (or '' if missing / not a string). */
function post_str(string $key, int $maxLen = 255): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    return mb_substr(trim($v), 0, $maxLen);
}

function post_int(string $key, int $default = 0): int
{
    $v = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    return $v === false || $v === null ? $default : $v;
}

function get_str(string $key, int $maxLen = 100): string
{
    $v = $_GET[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $maxLen) : '';
}

function get_int(string $key, int $default = 0): int
{
    $v = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT);
    return $v === false || $v === null ? $default : $v;
}

/** Empty string → null, for optional DB columns. */
function nullable(string $v): ?string
{
    return $v === '' ? null : $v;
}

/** Reusable brand markup for navigation, login and print layouts. */
function school_brand(): string
{
    if (!is_file(__DIR__ . '/../assets/' . SCHOOL_LOGO)) {
        return '<span class="global-brand-wordmark">' . e(SCHOOL_WORDMARK) . '</span>';
    }
    return '<img class="global-brand-logo" src="' . e(asset(SCHOOL_LOGO))
        . '" alt="' . e(SCHOOL_WORDMARK) . '">';
}
