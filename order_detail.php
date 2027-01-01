<?php
declare(strict_types=1);
require __DIR__.'/includes/workspace.php';
try {
    $query = $db->prepare('SELECT o.order_number, o.order_status, o.created_at, o.updated_at, TIMESTAMPDIFF(SECOND,o.created_at,NOW()) BETWEEN 0 AND 90 AS recent, p.image_path, o.total_amount, o.buyer_note,
        i.product_name_snapshot, i.quantity, i.unit, i.unit_price, i.line_total, f.farm_name, f.district
        FROM orders o LEFT JOIN order_items i ON i.order_id = o.order_id
        LEFT JOIN products p ON p.product_id = i.product_id AND p.farmer_id = o.farmer_id
        LEFT JOIN farms f ON f.farm_id = p.farm_id AND f.farmer_id = o.farmer_id
        WHERE o.order_id = :id AND o.buyer_id = :buyer_id ORDER BY i.order_item_id');
    $query->execute(['id'=>$id ?: 0, 'buyer_id'=>$user['user_id']]);
    $lines = $query->fetchAll();
    $order = $lines[0] ?? null;
    if (!$order) http_response_code(404);
} catch (PDOException $e) {
    http_response_code(503);
    exit('Order details are temporarily unavailable.');
}
$title = $order ? 'Order #'.$order['order_number'] : 'Order not found';
workStart('order',$title,[['My Orders','orders.php']]);
?>
<div class="actions"><h1><?= h($title) ?></h1>
  <?php if ($order): ?><span id="order-status-live"><?= pill($order['order_status']) ?></span><?php endif; ?>
</div>
<?php if ($order): ?>
  <?php if ((($_GET['placed'] ?? '')==='1' || $order['recent']) && $order['order_status']==='pending'): ?>
    <p class="info" id="order-placed">Order placed. Your request has been sent to the farm for review.</p>
  <?php endif; ?>
  <div class="row g-4 align-items-start">
    <div class="col-12 col-lg-8">
      <section class="box">
        <h2><?= h($order['farm_name'] ?? 'Produce ordered') ?> · <?= h($order['district']) ?></h2>
        <?php foreach ($lines as $item): if ($item['product_name_snapshot']===null) continue; ?>
          <div class="actions line">
            <img width="80" height="60" src="<?= h(productImage($item['image_path'])) ?>" alt="">
            <div><strong><?= h($item['product_name_snapshot']) ?></strong>
              <p><?= (float)$item['quantity'] ?> <?= h($item['unit']) ?> × <?= money($item['unit_price']) ?>/<?= h($item['unit']) ?></p>
            </div>
            <strong><?= money($item['line_total']) ?></strong>
          </div>
        <?php endforeach; ?>
        <div class="actions line split"><h2>Order total</h2><strong><?= money($order['total_amount']) ?></strong></div>
        <?php if ($order['buyer_note']!==null): ?><p>Note to the farm · <?= h($order['buyer_note']) ?></p><?php endif; ?>
      </section>
    </div>
    <div class="col-12 col-lg-4">
      <section class="box">
        <h2>Status history</h2>
        <div class="timeline"><strong>Order placed</strong><p><?= h($order['created_at']) ?></p>
          <div id="last-update" <?= $order['updated_at']===$order['created_at']?'hidden':'' ?>><strong>Last order update</strong><p><?= h($order['updated_at']) ?></p></div>
        </div>
        <button class="button outline" id="refresh-status" value="<?= $id ?>">Refresh status</button>
        <p aria-live="polite" id="refresh-note"></p>
      </section>
    </div>
  </div>
<?php endif; ?>
<a id="orders-back" href="orders.php">← Back to My Orders</a>
<?php workEnd(); ?>
