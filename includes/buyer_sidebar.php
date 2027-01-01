<?php
if (($user['role'] ?? '') !== 'buyer') { http_response_code(403); exit; }
$cartView = !empty($isCart);
$ordersView = !empty($isOrders);
$marketView = !empty($isMarketplace);
$notifications = [];
try {
    $alerts = $db->prepare('SELECT title, message, is_read,
        SUM(is_read = 0) OVER () AS unread FROM notifications WHERE user_id = ?
        ORDER BY created_at DESC, notification_id DESC LIMIT 10');
    $alerts->execute([$user['user_id']]);
    $notifications = $alerts->fetchAll();
} catch (PDOException $e) {
    $alertsUnavailable = true;
}
$unread = (int)($notifications[0]['unread'] ?? 0);
$names = preg_split('/\s+/u', trim($user['full_name']));
$initials = mb_strtoupper(mb_substr($names[0], 0, 1) . (count($names) > 1 ? mb_substr(end($names), 0, 1) : ''));
?>
<aside id="buyer-nav">
  <nav aria-label="Buyer workspace">
    <a href="dashboard.php" <?= !$marketView && !$cartView && !$ordersView && !isset($workspaceSection) ? 'aria-current="page"' : '' ?>>Buyer Dashboard</a>
    <a href="marketplace.php" <?= $marketView ? 'aria-current="page"' : '' ?>>Marketplace</a>
    <a href="future_harvests.php" <?= ($workspaceSection ?? "") === "harvest" ? 'aria-current="page"' : "" ?>>Future Harvests</a>
    <a href="procurement_requests.php" <?= ($workspaceSection ?? "") === "request" ? 'aria-current="page"' : "" ?>>My Procurement Requests</a>
    <a href="orders.php" <?= $ordersView ? 'aria-current="page"' : '' ?>>My Orders</a>
  </nav>
  <div class="identity"><b><?= h($initials) ?></b><div><strong><?= h($user['full_name']) ?></strong><p>Buyer account</p></div></div>
</aside>
<div tabindex="-1" class="offcanvas offcanvas-start" id="buyer-drawer" aria-label="Buyer menu"><button aria-label="Close menu">×</button></div>
<div class="workspace-bar">
  <button id="menu-open" aria-label="Open buyer menu" aria-haspopup="dialog">☰</button>
  <?php if ($cartView): ?>
  <span>Buyer Workspace / <a href="marketplace.php">Marketplace</a> /
    <?php if (!empty($isCheckout)): ?><a href="cart.php">Cart</a> / <strong>Checkout</strong>
    <?php else: ?><strong>Cart</strong><?php endif; ?></span>
  <a id="cart-open" href="cart.php" <?= empty($isCheckout) ? 'aria-current="page"' : '' ?>>Cart <b id="cart-count"><?= count($_SESSION['cart'] ?? []) ?></b></a>
  <?php else: ?>
  <?php if (isset($trail)): ?>
  <span class="work-path"><a href="dashboard.php">Buyer Workspace</a>
    <?php foreach ($trail as [$label, $url]): ?> /
      <?php if ($url): ?><a href="<?= h($url) ?>"><?= h($label) ?></a>
      <?php else: ?><strong><?= h($label) ?></strong><?php endif; ?>
    <?php endforeach; ?>
  </span>
  <?php elseif ($ordersView): ?>
  <span><a href="dashboard.php">Buyer Workspace</a> / <strong>My Orders</strong></span>
  <?php else: ?>
  <span>Buyer Workspace / <strong><?= $marketView ? 'Marketplace' : 'Dashboard' ?></strong></span>
  <?php endif; ?>
  <button id="cart-open" aria-controls="mini-cart">Cart <b id="cart-count"><?= count($_SESSION['cart'] ?? []) ?></b></button>
  <?php endif; ?>
  <details><summary>Notifications<?= $unread ? ' ('.$unread.')' : '' ?></summary><div>
    <?php if (!$notifications): ?><?= isset($alertsUnavailable) ? 'Notifications unavailable.' : 'No notifications yet.' ?><?php endif; ?>
    <?php foreach ($notifications as $note): ?>
      <strong><?= $note['is_read'] ? '' : 'New · ' ?><?= h($note['title']) ?></strong><p><?= h($note['message']) ?></p>
    <?php endforeach; ?>
  </div></details>
  <details><summary>Profile</summary><div><?= h($user['full_name']) ?><p>Buyer account</p></div></details>
  <form action="logout.php" method="post">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <button>Log out</button>
  </form>
</div>
<input type="hidden" id="cart-token" value="<?= h($_SESSION['csrf']) ?>">
<?php if (!$cartView): ?>
<aside class="offcanvas offcanvas-end" id="mini-cart" tabindex="-1" aria-labelledby="cart-heading">
  <div class="cart-head"><h2 id="cart-heading">Your cart</h2><button aria-label="Close cart" data-bs-dismiss="offcanvas">×</button></div>
  <p id="cart-message" aria-live="polite"></p>
  <div id="cart-items"></div>
  <a class="button outline" href="cart.php">View full cart &rarr;</a>
  <div id="cart-summary" hidden>
    <strong id="cart-total"></strong>
    <button id="cart-clear">Clear cart</button>
    <p>Review one listing at a time. Stock is reserved only when you submit your request.</p>
    <a class="button" id="cart-review">Review &amp; submit order request</a>
  </div>
  <?php if ($marketView): ?><button data-bs-dismiss="offcanvas">Keep browsing</button>
  <?php else: ?><a href="marketplace.php">Keep browsing</a><?php endif; ?>
</aside>
<?php endif; ?>
<?php if ($cartView && empty($isCheckout) && isset($_SESSION['cart_notice'])): ?>
  <p class="cart-redirect" role="status"><?= h($_SESSION['cart_notice']) ?></p>
  <?php unset($_SESSION['cart_notice']); ?>
<?php endif; ?>
