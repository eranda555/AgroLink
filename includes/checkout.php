<?php
declare(strict_types=1);

require_once __DIR__ . '/products.php';

function checkoutJson(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

// Use the same decimal calculation for display and placement. Only session quantities enter the query.
function checkoutLots(PDO $db, array $cart, bool $lock): ?array
{
    if (!$cart) return null;
    $params = [];
    foreach ($cart as $id => $amount) {
        if (!is_int($id) || $id < 1 || !preg_match('/^[1-9][0-9]{0,8}(?:\.[0-9]{1,3})?$/D', (string)$amount)) {
            return null;
        }
        $params[] = $id;
        $params[] = $amount;
    }
    $cases = str_repeat(' WHEN ? THEN ? ', count($cart));
    $marks = implode(',', array_fill(0, count($cart), '?'));
    $sql = PRODUCT_FIELDS . ", p.farm_id, p.farmer_id, p.listing_status,
        ROUND(p.price * CAST((CASE p.product_id $cases END) AS DECIMAL(12,3)), 2) AS line_total"
        . APPROVED_PRODUCTS . " AND p.listing_status IN ('active','sold_out')
        AND p.product_id IN ($marks) ORDER BY p.product_id" . ($lock ? ' FOR UPDATE' : '');
    $query = $db->prepare($sql);
    $query->execute([...$params, ...array_keys($cart)]);
    $items = [];
    $cents = 0;
    $units = [];
    $issues = [];
    foreach ($query as $row) {
        $id = $row['product_id'];
        $row['amount'] = $cart[$id];
        if ($row['listing_status'] === 'sold_out') $row['quantity'] = '0.000';
        if ($row['amount'] > $row['quantity']) {
            $issues[] = $row['name'] . ': ' . (float)$row['quantity'] . ' ' . $row['unit'] . ' left. '
                . ($row['quantity'] == 0 ? 'Remove this item from your cart.' : 'Reduce the quantity in your cart.');
        }
        if ($row['line_total'] > 9999999999.99) return null;
        $cents += (int)str_replace('.', '', $row['line_total']);
        if ($cents > 999999999999) return null;
        $units[$row['unit']] = ($units[$row['unit']] ?? 0) + (int)round($row['amount'] * 1000);
        $items[$id] = $row;
    }
    if (count($items) !== count($cart) || count(array_unique(array_column($items, 'farm_id'))) !== 1
        || count(array_unique(array_column($items, 'farmer_id'))) !== 1) return null;

    $farm = reset($items);
    $amounts = [];
    foreach ($units as $unit => $thousandths) $amounts[] = ($thousandths / 1000) . ' ' . $unit;
    return ['farm_id'=>$farm['farm_id'], 'farmer_id'=>$farm['farmer_id'], 'farm'=>$farm['farm'],
        'district'=>$farm['district'], 'amounts'=>implode(', ', $amounts), 'items'=>$items,
        'total'=>sprintf('%d.%02d', intdiv($cents, 100), $cents % 100), 'issues'=>$issues];
}

function rememberReview(array $lots, bool $acknowledge = false): string
{
    $token = bin2hex(random_bytes(16));
    $lines = [];
    foreach ($lots['items'] as $id => $row) {
        $lines[$id] = ['product_id'=>$id, 'quantity_kg'=>$row['amount'], 'unit'=>$row['unit'],
            'unit_price'=>$row['price'], 'available_kg'=>$row['quantity'], 'name'=>$row['name']];
    }
    $_SESSION['checkout_review'] = ['token'=>$token, 'farm_id'=>$lots['farm_id'],
        'farmer_id'=>$lots['farmer_id'], 'items'=>$lines, 'acknowledge'=>$acknowledge, 'blocked'=>!empty($lots['issues'])];
    return $token;
}

function submitCheckout(PDO $db, int $buyer): void
{
    $review = $_SESSION['checkout_review'] ?? null;
    if (!$review || !is_string($_POST['token'] ?? null) || !hash_equals($review['token'], $_POST['token'])) {
        checkoutJson(409, ['error'=>'This review has expired. Check your orders or return to your cart.', 'action'=>'cart']);
    }
    if ($review['blocked']) checkoutJson(409, ['error'=>'Adjust the unavailable quantities in your cart.', 'action'=>'cart']);
    if ($review['acknowledge'] && ($_POST['acknowledge'] ?? '') !== '1') {
        checkoutJson(422, ['error'=>'Confirm that you have reviewed the updated total.']);
    }
    $note = $_POST['buyer_note'] ?? '';
    if (!is_string($note) || !mb_check_encoding($note, 'UTF-8') || mb_strlen($note) > 500) {
        checkoutJson(422, ['error'=>'Use a note of up to 500 characters.']);
    }

    // The PHP session stays locked until the request finishes, serializing repeat submissions.
    unset($_SESSION['checkout_review']);
    $db->beginTransaction();
    $lots = checkoutLots($db, $_SESSION['cart'] ?? [], true);
    $changed = !$lots || $lots['farm_id'] !== $review['farm_id'] || $lots['farmer_id'] !== $review['farmer_id']
        || array_keys($lots['items']) !== array_keys($review['items']);
    $prices = [];
    $lines = [];
    foreach ($lots['items'] ?? [] as $id => $row) {
        $old = $review['items'][$id] ?? null;
        if (!$old || $old['quantity_kg'] !== $row['amount'] || $old['unit'] !== $row['unit'] || $old['name'] !== $row['name']) {
            $changed = true;
            break;
        }
        if ($old['unit_price'] !== $row['price']) {
            $prices[] = $row['name'] . ': LKR ' . $old['unit_price'] . ' → LKR ' . $row['price'] . '/' . $row['unit'] . '.';
        }
        $lines[] = ['product_id'=>$id, 'unit_price'=>$row['price'], 'available_kg'=>$row['quantity'],
            'unit'=>$row['unit'], 'line_total'=>$row['line_total'], 'short'=>$row['amount'] > $row['quantity']];
    }
    if ($changed) {
        $db->rollBack();
        checkoutJson(409, ['action'=>'cart', 'error'=>'Your cart or a listing changed. Review your cart before placing the order.']);
    }
    if ($prices || $lots['issues']) {
        $db->rollBack();
        $token = rememberReview($lots, true);
        checkoutJson(409, ['action'=>'re_review', 'token'=>$token, 'items'=>$lines, 'total'=>$lots['total'],
            'blocked'=>!empty($lots['issues']), 'error'=>implode(' ', array_merge($prices, $lots['issues']))]);
    }

    $number = 'AL-' . strtoupper(bin2hex(random_bytes(8)));
    $db->prepare("INSERT INTO orders (order_number,buyer_id,farmer_id,subtotal,total_amount,order_status,buyer_note)
        VALUES (?,?,?,?,?,'pending',?)")->execute([$number, $buyer, $lots['farmer_id'], $lots['total'],
        $lots['total'], trim($note) === '' ? null : trim($note)]);
    $orderId = (int)$db->lastInsertId();
    $insert = $db->prepare('INSERT INTO order_items
        (order_id,product_id,product_name_snapshot,unit,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?,?)');
    $deduct = $db->prepare("UPDATE products SET
        listing_status = IF(available_quantity = ?, 'sold_out', 'active'),
        available_quantity = available_quantity - CAST(? AS DECIMAL(12,3))
        WHERE product_id = ? AND available_quantity >= ? AND listing_status = 'active'");
    foreach ($lots['items'] as $id => $row) {
        $qty = $row['amount'];
        $insert->execute([$orderId, $id, $row['name'], $row['unit'], $row['price'], $qty, $row['line_total']]);
        $deduct->execute([$qty, $qty, $id, $qty]);
        if ($deduct->rowCount() !== 1) throw new RuntimeException('Stock deduction failed.');
    }
    $db->prepare("INSERT INTO notifications (user_id,title,message,notification_type,related_entity_type,related_entity_id)
        VALUES (?, 'New order request', ?, 'order_update', 'order', ?)")
        ->execute([$lots['farmer_id'], "Order $number is waiting for confirmation.", $orderId]);
    $db->commit();
    unset($_SESSION['cart'], $_SESSION['checkout_review']);
    checkoutJson(200, ['success'=>true, 'order_id'=>$orderId, 'redirect_url'=>'dashboard.php#order-' . $orderId]);
}
