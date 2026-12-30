<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/products.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['error' => 'Use GET to request products.']);
    exit;
}

try {
    $home = ($_GET['view'] ?? '') === 'home';
    $result = catalogue($_GET, null, !$home);
    if (!$home) {
        $result = [
            'items' => $result['products'], 'total' => $result['total'],
            'page' => $result['page'], 'totalPages' => $result['pages'],
            'pageSize' => $result['pageSize'],
        ];
    }
    echo json_encode($result, JSON_THROW_ON_ERROR);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    echo json_encode(['error' => $error->getMessage()]);
} catch (Throwable $error) {
    error_log('AgroLink catalogue failure, code ' . $error->getCode());
    http_response_code(503);
    echo json_encode(['error' => 'Products are temporarily unavailable. Please try again.']);
}
