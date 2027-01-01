<?php
declare(strict_types=1);

if (($user['role'] ?? '') !== 'buyer') {
    http_response_code(403);
    exit;
}
$buyerId = $user['user_id'];
$districts = ['Kandy', 'Badulla', 'Nuwara Eliya', 'Colombo', 'Matale'];
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo'));
$notice = $_SESSION['request_notice'] ?? '';
unset($_SESSION['request_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyForm();
    $read = static fn($key) => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    $crop = $read('crop');
    $qty = $read('quantity');
    $price = $read('price');
    $district = $read('district');
    $date = $read('needed');
    $needed = preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $date)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $date, $today->getTimezone()) : false;
    if ($crop === '' || !mb_check_encoding($crop, 'UTF-8') || mb_strlen($crop) > 150
        || !in_array($district, $districts, true)) {
        $errorText = 'Enter a crop and select a district.';
    } elseif (!preg_match('/^[0-9]{1,9}(?:\.[0-9]{1,3})?$/D', $qty) || $qty <= 0
        || !preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D', $price) || $price <= 0) {
        $errorText = 'Use a positive quantity and target price within the allowed range.';
    } elseif (!$needed || $needed->format('Y-m-d') !== $date || $needed < $today) {
        $errorText = 'Choose a valid date today or later.';
    } else {
        $db->prepare("INSERT INTO procurement_requests
            (buyer_id, crop_name, required_quantity, quantity_unit, preferred_max_price, location, district, required_date)
            VALUES (?, ?, ?, 'kg', ?, ?, ?, ?)")
            ->execute([$buyerId, $crop, $qty, $price, $district, $district, $date]);
        $_SESSION['request_notice'] = 'Procurement request created.';
        header('Location: dashboard.php', true, 303);
        exit;
    }
}

$rows = static function (string $sql) use ($db, $buyerId): array {
    $query = $db->prepare($sql);
    $query->execute([$buyerId]);
    return $query->fetchAll();
};
$requests = $rows("SELECT r.request_id, r.crop_name, r.required_quantity, r.quantity_unit, r.district, r.required_date,
    r.preferred_max_price, r.preferred_min_price, r.request_status,
    (SELECT COUNT(*) FROM procurement_offers a WHERE a.request_id = r.request_id AND a.offer_status <> 'withdrawn') AS offers
    FROM procurement_requests r WHERE r.buyer_id = ? ORDER BY r.created_at DESC, r.request_id DESC");
$lines = $rows("SELECT o.order_id, o.buyer_note, o.order_number, o.total_amount, o.order_status, i.product_id,
    i.product_name_snapshot, i.quantity, i.unit, i.unit_price, f.farm_name, f.district
    FROM orders o LEFT JOIN order_items i ON i.order_id = o.order_id
    LEFT JOIN products p ON p.product_id = i.product_id AND p.farmer_id = o.farmer_id
    LEFT JOIN farms f ON f.farm_id = p.farm_id AND f.farmer_id = o.farmer_id
    WHERE o.buyer_id = ? ORDER BY o.created_at DESC, o.order_id DESC, i.order_item_id");
$orders = [];
foreach ($lines as $line) {
    $orders[$line['order_id']][] = $line;
}
$current = static fn($status) => in_array($status, ['pending','accepted','processing','ready'], true);
$metrics = [
    'open' => ['Open procurement requests', count(array_filter($requests, fn($r) => $r['request_status'] === 'open'))],
    'offers' => ['Received offers', array_sum(array_column($requests, 'offers'))],
    'current' => ['Current orders', count(array_filter($orders, fn($items) => $current($items[0]['order_status'])))],
];
$money = static fn($value) => 'LKR ' . number_format((float)$value, 2);
$title = 'Buyer Dashboard';
$buyerWorkspace = $headerMinimal = true;
require __DIR__ . '/header.php';
require __DIR__ . '/buyer_sidebar.php';
?>
<main id="main">
  <div class="workspace-title">
    <div><h1>Buyer Dashboard</h1><p>Track your produce requests, offers and orders.</p></div>
    <a class="button" href="marketplace.php">Browse marketplace</a>
    <button class="button outline" id="create-request">Create request</button>
  </div>
  <?php if ($notice): ?>
    <div role="status"><?= h($notice) ?><button aria-label="Dismiss message">×</button></div>
  <?php endif; ?>
  <div class="metrics">
    <?php foreach ($metrics as $key => [$label, $count]): ?>
      <button value="<?= h($key) ?>" aria-pressed="false" aria-controls="<?= $key === 'current' ? 'orders' : 'requests-section' ?>">
        <?= h($label) ?><strong><?= (int)$count ?></strong>
      </button>
    <?php endforeach; ?>
  </div>
  <div class="activity">
    <section id="requests-section">
      <h2>Recent procurement requests</h2>
      <button class="reset" hidden>Show all</button>
      <?php foreach ($requests as $r): ?>
        <article class="<?= $r['request_status'] === 'open' ? 'open' : '' ?> <?= $r['offers'] ? 'offers' : '' ?>">
          <div><strong><?= h($r['crop_name']) ?> · <?= (float)$r['required_quantity'] ?> <?= h($r['quantity_unit']) ?></strong>
            <span class="state"><?= h(ucfirst($r['request_status'])) ?></span></div>
          <p><?= h($r['district'] ?? 'District unspecified') ?> · Needed by <?= h($r['required_date']) ?></p>
          <div>Target <?= $r['preferred_max_price'] !== null ? $money($r['preferred_max_price']).'/'.h($r['quantity_unit'])
              : ($r['preferred_min_price'] !== null ? 'from '.$money($r['preferred_min_price']) : 'not set') ?>
            <a href="request_detail.php?id=<?= (int)$r['request_id'] ?>">View request &rarr;</a><span class="state"><?= (int)$r['offers'] ?> <?= (int)$r['offers'] === 1 ? 'offer' : 'offers' ?></span></div>
        </article>
      <?php endforeach; ?>
      <p class="empty" <?= $requests ? 'hidden' : '' ?>>No matching requests yet.</p>
    </section>
    <section id="orders-section">
      <h2 id="orders">Recent orders</h2>
      <button class="reset" hidden>Show all</button>
      <?php foreach ($orders as $items): $order = $items[0]; ?>
        <article class="<?= $current($order['order_status']) ? 'current' : '' ?>">
          <div><strong><?= h($order['order_number']) ?></strong>
            <span class="state <?= $order['order_status'] === 'pending' ? 'pending' : '' ?>"><?= h(ucfirst($order['order_status'])) ?></span></div>
          <?php foreach ($items as $item): if (!$item['product_id']) continue; ?>
            <p><a href="product.php?id=<?= (int)$item['product_id'] ?>"><?= h($item['product_name_snapshot']) ?></a>
              · <?= (float)$item['quantity'] ?> <?= h($item['unit']) ?>
              <span class="unit-price">at <?= $money($item['unit_price']) ?>/<?= h($item['unit']) ?></span><br>
              <?= h($item['farm_name']) ?> · <?= h($item['district']) ?></p>
          <?php endforeach; ?>
          <?php if ($order['buyer_note'] !== null): ?><p>Note: <?= h($order['buyer_note']) ?></p><?php endif; ?>
          <div><strong>Total <?= $money($order['total_amount']) ?></strong><button class="view-order" id="order-<?= (int)$order['order_id'] ?>">View order →</button></div>
        </article>
      <?php endforeach; ?>
      <p class="empty" <?= $orders ? 'hidden' : '' ?>>No matching orders yet.</p>
    </section>
  </div>
  <section id="future-harvests-banner">
    <h2>Future harvests</h2>
    <a href="future_harvests.php">View Future harvests &rarr;</a>
  </section>
</main>
<dialog id="new-request" role="dialog" aria-labelledby="request-title">
  <form method="dialog"><button aria-label="Close">×</button></form>
  <h2 id="request-title">Create procurement request</h2>
  <?php if (isset($errorText)): ?><p role="alert"><?= h($errorText) ?></p><?php endif; ?>
  <form method="post" action="dashboard.php">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <label>Crop<input name="crop" maxlength="150" required value="<?= h($crop ?? '') ?>"></label>
    <label>Quantity (kg)<input type="number" name="quantity" min="0.001" step="0.001" max="999999999.999" required value="<?= h($qty ?? '') ?>"></label>
    <label>Target price (LKR/kg)<input type="number" name="price" min="0.01" step="0.01" max="9999999999.99" required value="<?= h($price ?? '') ?>"></label>
    <label>District<select name="district" required>
      <option value="">Choose district</option>
      <?php foreach ($districts as $option): ?><option <?= ($district ?? '') === $option ? 'selected' : '' ?>><?= h($option) ?></option><?php endforeach; ?>
    </select></label>
    <label>Needed by<input type="date" name="needed" min="<?= $today->format('Y-m-d') ?>" required value="<?= h($date ?? '') ?>"></label>
    <button class="button">Create request</button>
  </form>
</dialog>
<dialog id="order-detail" role="dialog" aria-labelledby="order-title">
  <form method="dialog"><button aria-label="Close">×</button></form>
  <h2 id="order-title">Order details</h2>
  <div id="order-content"></div>
</dialog>
<?php require __DIR__ . '/footer.php'; ?>
