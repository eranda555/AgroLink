<?php
declare(strict_types=1);

require_once __DIR__ . '/products.php';

function findProduct(PDO $db, int $id): ?array
{
    // Sold-out links stay readable, but drafts and withdrawn listings stay private.
    $query = $db->prepare(PRODUCT_FIELDS . ', p.farmer_id, p.category_id, p.listing_status'
        . APPROVED_PRODUCTS . " AND p.listing_status IN ('active','sold_out') AND p.product_id = ?");
    $query->execute([$id]);
    $item = $query->fetch();
    if (!$item) return null;
    $item['image_path'] = productImage($item['image_path']);
    if ($item['listing_status'] === 'sold_out') $item['quantity'] = 0;
    return $item;
}

function relatedProduce(PDO $db, array $item): array
{
    $query = $db->prepare(PRODUCT_FIELDS . PUBLIC_PRODUCTS .
        ' AND p.product_id <> ? AND (f.district = ? OR p.category_id = ?)
          ORDER BY p.created_at DESC, p.product_id DESC LIMIT 3');
    $query->execute([$item['product_id'], $item['district'], $item['category_id']]);
    $rows = $query->fetchAll();
    foreach ($rows as $i => $row) $rows[$i]['image_path'] = productImage($row['image_path']);
    return $rows;
}

function latestOrder(PDO $db, int $buyer, int $product): ?array
{
    $query = $db->prepare('SELECT o.order_number, o.order_status, o.created_at, i.quantity, i.unit, i.line_total
        FROM orders o JOIN order_items i ON i.order_id = o.order_id
        WHERE o.buyer_id = ? AND i.product_id = ? ORDER BY o.created_at DESC, o.order_id DESC LIMIT 1');
    $query->execute([$buyer, $product]);
    return $query->fetch() ?: null;
}

function requestOrder(PDO $db, int $buyer, int $id, mixed $quantity, string $quotedPrice): void
{
    if (!is_string($quantity) || !preg_match('/^[1-9][0-9]{0,8}(?:\.[0-9]{1,3})?$/D', $quantity)) {
        throw new InvalidArgumentException('Enter at least 1 unit with up to three decimal places.');
    }

    $db->beginTransaction();
    try {
        // Lock the available lot and calculate in MySQL decimal arithmetic.
        $query = $db->prepare('SELECT p.farmer_id, p.product_name, p.unit, p.price,
            ROUND(p.price * CAST(? AS DECIMAL(12,3)), 2) AS total' . PUBLIC_PRODUCTS .
            ' AND p.product_id = ? AND p.available_quantity >= ? FOR UPDATE');
        $query->execute([$quantity, $id, $quantity]);
        $lot = $query->fetch();
        if (!$lot) throw new InvalidArgumentException('There is no longer enough stock for this request.');
        if ($lot['price'] !== $quotedPrice) throw new InvalidArgumentException('The price changed. Review the new price before requesting again.');
        if ($lot['total'] > 9999999999.99) throw new InvalidArgumentException('Please request a smaller quantity.');

        $number = 'AL-' . strtoupper(bin2hex(random_bytes(8)));
        $db->prepare('INSERT INTO orders (order_number, buyer_id, farmer_id, subtotal, total_amount)
            VALUES (?, ?, ?, ?, ?)')->execute([$number, $buyer, $lot['farmer_id'], $lot['total'], $lot['total']]);
        $orderId = $db->lastInsertId();
        $db->prepare('INSERT INTO order_items
            (order_id, product_id, product_name_snapshot, unit, unit_price, quantity, line_total)
            VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$orderId, $id, $lot['product_name'],
                $lot['unit'], $lot['price'], $quantity, $lot['total']]);

        $update = $db->prepare("UPDATE products SET
            listing_status = IF(available_quantity = ?, 'sold_out', 'active'),
            available_quantity = available_quantity - CAST(? AS DECIMAL(12,3))
            WHERE product_id = ? AND available_quantity >= ?");
        $update->execute([$quantity, $quantity, $id, $quantity]);
        if ($update->rowCount() !== 1) throw new InvalidArgumentException('Stock changed. Please try again.');
        $db->prepare("INSERT INTO notifications
            (user_id, title, message, notification_type, related_entity_type, related_entity_id)
            VALUES (?, 'New order request', ?, 'order_update', 'order', ?)")
            ->execute([$lot['farmer_id'], "Order $number for $quantity " . $lot['unit'] . ' of ' . $lot['product_name'], $orderId]);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
