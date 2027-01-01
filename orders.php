<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/orders.php';
try {
    $user = ordersBuyer();
    $db = database();
    $statuses = orderStatuses($db);
    try {
        [$status, $page] = orderFilters($_GET, $statuses);
    } catch (InvalidArgumentException $e) {
        [$status, $page] = ['', 1];
    }
} catch (PDOException $e) {
    http_response_code(503);
    exit('Orders are temporarily unavailable.');
}
$isHome = false;
$isOrders = $buyerWorkspace = $headerMinimal = true;
$title = 'My Orders';
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/buyer_sidebar.php';
?>
<main class="orders" id="main">
  <div>
    <h1>My Orders</h1>
    <p>Track your submitted produce orders and check status updates from partner farms.</p>
  </div>
  <div class="order-tools panel">
    <label for="status-picker">Status</label>
    <div class="order-picker">
      <input type="hidden" id="order-status" value="<?= h($status) ?>">
      <input type="hidden" id="order-page" value="<?= $page ?>">
      <button id="status-picker" role="combobox" aria-haspopup="listbox" aria-controls="status-options" aria-expanded="false">
        <span><?= h($status ? ucfirst($status) : 'All statuses') ?></span>
        <svg width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 8 5 5 5-5"/></svg>
      </button>
      <div id="status-options" role="listbox" aria-label="Order status" hidden>
        <?php foreach (array_merge([''], $statuses) as $value): ?>
          <div role="option" id="status-<?= h($value) ?>" aria-selected="<?= $value === $status ? 'true' : 'false' ?>"><?= h($value ? ucfirst($value) : 'All statuses') ?></div>
        <?php endforeach; ?>
      </div>
    </div>
    <button id="reset-orders" <?= $status === '' ? 'hidden' : '' ?>>Show all</button>
    <span id="order-count" aria-live="polite"></span>
  </div>
  <section id="history" class="panel" aria-label="Order history">
    <table aria-label="My orders" hidden>
      <thead><tr><?php foreach (['Order #','Date','Farmer','Items','Total','Status','Details'] as $column): ?>
        <th scope="col"><?= h($column) ?></th>
      <?php endforeach; ?></tr></thead>
      <tbody></tbody>
    </table>
    <div id="order-empty" hidden>
      <h2></h2><p></p>
      <a class="button" href="marketplace.php">Browse marketplace</a>
      <button class="button">Show all orders</button>
    </div>
    <div id="order-error" role="alert" hidden>We couldn't load your orders right now. <button>Retry</button></div>
    <noscript>Enable JavaScript to load your order history.</noscript>
  </section>
  <nav id="order-pages" aria-label="Order pages" hidden></nav>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
