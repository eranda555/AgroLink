<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    if (isset($_COOKIE['AGROLINKSESSION'])) {
        require_once __DIR__ . '/../includes/orders.php';
        $user = currentUser();
        session_write_close();
    }
    if (($user['role'] ?? '') !== 'buyer') {
        http_response_code(403);
        echo json_encode(['error'=>'Sign in as a buyer to view orders.']);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        echo json_encode(['error'=>'Only reading orders is supported.']);
        exit;
    }
    $db = database();
    [$status, $page] = orderFilters($_GET, orderStatuses($db));
    echo json_encode(buyerOrders($db, (int)$user['user_id'], $status, $page), JSON_THROW_ON_ERROR);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['error'=>'Choose a valid status and page.']);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['error'=>'Orders are temporarily unavailable.']);
}
