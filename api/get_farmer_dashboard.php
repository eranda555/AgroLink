<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    if (isset($_COOKIE['AGROLINKSESSION'])) {
        require_once __DIR__.'/../includes/session.php';
        $user = currentUser();
        session_write_close();
    }
    if (($user['role'] ?? '') !== 'farmer') {
        http_response_code(isset($user) ? 403 : 401);
        exit('{"error":"Please sign in with a farmer account."}');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        exit('{"error":"Only viewing is supported."}');
    }
    require __DIR__.'/../includes/farmer_data.php';
    $db = database();
    $db->beginTransaction();
    $data = farmerDashboard($db,(int)$user['user_id']);
    $db->commit();
    echo json_encode($data,JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log($error->getMessage());
    http_response_code(500);
    echo '{"error":"Could not refresh your dashboard."}';
}
