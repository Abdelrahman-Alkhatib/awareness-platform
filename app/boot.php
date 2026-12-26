<?php
// Loaded by every page: settings, session, security headers, database and small helpers.
declare(strict_types=1);

date_default_timezone_set(getenv('AWARE_TIMEZONE') ?: 'Asia/Dubai');
ini_set('display_errors', '0');
const PASS_MARK = 70;
const EXAM_SECONDS = 30 * 60;
const GRACE_SECONDS = 5;
const QUESTIONS_PER_TOPIC = 3;
const MAX_FAILURES = 5;
const LOCK_SECONDS = 15 * 60;

require __DIR__ . '/database.php';

function secure_connection(): bool
{
    return ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
}

function start_page(): void
{
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; font-src 'self'; img-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: no-store');
    header_remove('X-Powered-By');
    session_name('aware');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => secure_connection(), 'path' => '/']);
    session_start(['use_strict_mode' => 1]);
    $_SESSION['token'] ??= bin2hex(random_bytes(32));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !hash_equals($_SESSION['token'], field('token'))) {
        stop(403, 'This form is no longer valid', 'Go back, reload the page and try again.');
    }
}

/** One posted text value. Lists and missing values become an empty text. */
function field(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function token_field(): string
{
    return '<input type="hidden" name="token" value="' . e($_SESSION['token']) . '">';
}

function go(string $page): never
{
    header('Location: ' . $page, true, 303);
    exit;
}

function user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user']) ? row('SELECT id, name, email, role FROM people WHERE id = ?', [$_SESSION['user']]) : null;
    }
    return $user;
}

function need_user(): array
{
    return user() ?? go('login.php');
}

function sign_in(int $id): void
{
    session_regenerate_id(true);
    $_SESSION = ['user' => $id, 'token' => bin2hex(random_bytes(32))];
}

function top(string $title, string $script = ''): void
{
    $user = user();
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>', e($title), ' | Aware</title><link rel="icon" href="icon.svg"><link rel="stylesheet" href="style.css">';
    if ($script !== '') {
        echo '<script src="', e($script), '" defer></script>';
    }
    echo '</head><body><a class="skip" href="#main">Skip to content</a><header class="bar"><a class="name" href="index.php">Aware</a><nav aria-label="Pages">';
    $links = $user ? ['dashboard.php' => 'Home', 'exam.php' => 'Exam', 'inbox.php' => 'Phishing inbox', 'reports.php' => 'My results'] + ($user['role'] === 'manager' ? ['manage.php' => 'Overview for managers'] : []) : ['login.php' => 'Sign in', 'register.php' => 'Create account'];
    $here = basename($_SERVER['SCRIPT_NAME'] ?? '');
    foreach ($links as $page => $label) {
        echo '<a href="', $page, '"', $page === $here ? ' aria-current="page"' : '', '>', e($label), '</a>';
    }
    echo '</nav>';
    if ($user) {
        echo '<form method="post" action="logout.php">', token_field(), '<button class="plain">Sign out</button></form>';
    }
    echo '</header><main id="main"><h1>', e($title), '</h1>';
}

function bottom(): void
{
    echo '</main></body></html>';
}

function stop(int $status, string $title, string $text): never
{
    http_response_code($status);
    top($title);
    echo '<p>', e($text), '</p><p><a class="button" href="index.php">Back to the start</a></p>';
    bottom();
    exit;
}

set_exception_handler(function (Throwable $error): void {
    // Visitors get no details. The person running the site finds them in the log.
    error_log((string) $error);
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo '<!DOCTYPE html><html lang="en"><title>Something went wrong</title><h1>Something went wrong</h1><p>The problem was written to the server log. Try again later.</p></html>';
});
