<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';

function ordersBuyer(): array
{
    $buyer = currentUser();
    if (($buyer['role'] ?? '') !== 'buyer') {
        header('Location: ' . ($buyer ? 'dashboard.php' : 'login.php?next=orders.php'));
        exit;
    }
    return $buyer;
}

// Read the enum so even statuses with no orders can be selected.
function orderStatuses(PDO $db): array
{
    $query = $db->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'order_status'");
    $query->execute();
    preg_match_all("/'([a-z_]+)'/", (string)$query->fetchColumn(), $matches);
    return $matches[1];
}

function orderFilters(array $params, array $statuses): array
{
    $status = $params['status'] ?? '';
    $page = filter_var($params['page'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>1000000]]);
    if ($page === false || ($status !== '' && !in_array($status, $statuses, true))) {
        throw new InvalidArgumentException('Invalid filter.');
    }
    return [$status, $page];
}

// Page the orders first so an order with several items never spans pages.
function buyerOrders(PDO $db, int $buyer, string $status, int $page): array
{
    $limit = 10;
    $counts = $db->prepare('SELECT order_status, COUNT(*) FROM orders WHERE buyer_id = :buyer_id GROUP BY order_status');
    $counts->execute(['buyer_id'=>$buyer]);
    $totals = $counts->fetchAll(PDO::FETCH_KEY_PAIR);
    $totalAll = (int)array_sum($totals);
    $total = $status === '' ? $totalAll : (int)($totals[$status] ?? 0);
    $pages = max(1, (int)ceil($total / $limit));
    $page = min($page, $pages);
    $filter = $status === '' ? '' : ' AND order_status = :status';
    $query = $db->prepare("SELECT o.order_id, o.order_number, o.created_at, o.order_status, o.total_amount,
        f.farm_name, f.district, i.product_name_snapshot, i.quantity, i.unit
        FROM (SELECT order_id, order_number, farmer_id, created_at, order_status, total_amount
            FROM orders WHERE buyer_id = :buyer_id $filter
            ORDER BY created_at DESC, order_id DESC LIMIT :limit OFFSET :offset) o
        LEFT JOIN order_items i ON i.order_id = o.order_id
        LEFT JOIN products p ON p.product_id = i.product_id AND p.farmer_id = o.farmer_id
        LEFT JOIN farms f ON f.farm_id = p.farm_id AND f.farmer_id = o.farmer_id
        ORDER BY o.created_at DESC, o.order_id DESC, i.order_item_id");
    $query->bindValue(':buyer_id', $buyer, PDO::PARAM_INT);
    if ($status !== '') $query->bindValue(':status', $status);
    $query->bindValue(':limit', $limit, PDO::PARAM_INT);
    $query->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
    $query->execute();
    $orders = [];
    foreach ($query as $row) {
        $id = $row['order_id'];
        if (!isset($orders[$id])) {
            $orders[$id] = $row + ['item_count'=>0];
        }
        if ($row['product_name_snapshot'] !== null) $orders[$id]['item_count']++;
    }
    return ['orders'=>array_values($orders)] + compact('page','pages','limit','status','total','totalAll');
}
