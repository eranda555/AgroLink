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
// Destroy the signed-in session and carry only a one-time notice in a fresh one.
session_regenerate_id(true);
$_SESSION['logged_out'] = true;
header('Location: login.php', true, 303);
exit;
