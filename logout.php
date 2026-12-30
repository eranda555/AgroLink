<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
verifyForm();
$_SESSION = [];
setcookie(session_name(), '', ['expires' => 1, 'path' => session_get_cookie_params()['path']]);
session_destroy();
header('Location: index.php', true, 303);
