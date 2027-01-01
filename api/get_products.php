<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/products.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    echo json_encode(['error' => 'Use GET to request products.']);
    exit;
}

try {
    $home = ($_GET['view'] ?? '') === 'home';
    $viewer = null;
    $cartRequest = $_SERVER['REQUEST_METHOD'] === 'POST' || ($_GET['view'] ?? '') === 'cart';
    if (($cartRequest || !$home) && isset($_COOKIE['AGROLINKSESSION'])) {
        require_once __DIR__ . '/../includes/session.php';
        $viewer = currentUser();
    }
    if ($cartRequest) {
        require_once __DIR__ . '/../includes/cart.php';
        echo json_encode(buyerCart($viewer), JSON_THROW_ON_ERROR);
        exit;
    }
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $result = catalogue($_GET, null, !$home, $viewer);
    if (!$home) {
        $result = [
            'items' => $result['products'], 'total' => $result['total'],
            'page' => $result['page'], 'totalPages' => $result['pages'],
            'pageSize' => $result['pageSize'],
        ];
    }
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (InvalidArgumentException $error) {
    http_response_code(!empty($cartRequest) ? 422 : 400);
    echo json_encode(['error' => $error->getMessage()]);
} catch (Throwable $error) {
    error_log('AgroLink catalogue failure, code ' . $error->getCode());
    http_response_code(503);
    echo json_encode(['error' => 'Products are temporarily unavailable. Please try again.']);
}
