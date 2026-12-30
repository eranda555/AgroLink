<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

ini_set('session.use_strict_mode', '1');
session_name('AGROLINKSESSION');
session_set_cookie_params([
    'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/',
]);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function verifyForm(): void
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('This form expired. Reload the page and try again.');
    }
}

function currentUser(): ?array
{
    if (!isset($_SESSION['user_id']) || time() - ($_SESSION['last_seen'] ?? 0) > 1800) {
        unset($_SESSION['user_id']);
        return null;
    }
    $query = database()->prepare("SELECT user_id, full_name, role FROM users
        WHERE user_id = ? AND account_status = 'active'");
    $query->execute([$_SESSION['user_id']]);
    $user = $query->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    $_SESSION['last_seen'] = time();
    return $user;
}
