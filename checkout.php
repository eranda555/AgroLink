<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/checkout.php';

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
try {
    $user = currentUser();
    if (($user['role'] ?? '') !== 'buyer') {
        if ($post) checkoutJson(403, ['error'=>'Please sign in as a buyer.']);
        header('Location: ' . ($user ? 'dashboard.php' : 'login.php?next=checkout.php'));
        exit;
    }
    if ($post && (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf']))) {
        checkoutJson(403, ['error'=>'Your session has expired. Refresh the page.']);
    }
    $db = database();
    if ($post) submitCheckout($db, (int)$user['user_id']);
    $lots = checkoutLots($db, $_SESSION['cart'] ?? [], false);
    if (!$lots) {
        unset($_SESSION['checkout_review']);
        $_SESSION['cart_notice'] = empty($_SESSION['cart']) ? 'Add produce to your cart before checkout.'
            : 'Check that all items are available, from one farm and within the order limit.';
        header('Location: cart.php');
        exit;
    }
    $token = rememberReview($lots);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('AgroLink checkout: ' . $error->getMessage());
    if ($post) checkoutJson(500, ['error'=>'Could not confirm the order. Check your orders before trying again.']);
    http_response_code(500);
    exit('Checkout is temporarily unavailable.');
}

$isHome = false;
$isCart = $isCheckout = $buyerWorkspace = $headerMinimal = true;
$title = 'Review checkout';
$money = static fn($amount) => 'LKR ' . number_format((float)$amount, 2);
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/buyer_sidebar.php';
?>
<main id="main" class="cart-page checkout">
  <div>
    <h1>Review checkout</h1>
    <p>Check your farm, produce quantities, and confirmed prices before placing your order request.</p>
    <nav aria-label="Order progress"><a href="cart.php">1. Cart</a> → <strong aria-current="step">2. Review &amp; place order</strong> → 3. Order details</nav>
  </div>
  <div id="checkout-alert" role="alert" tabindex="-1" <?= $lots['issues'] ? '' : 'hidden' ?>><?= h(implode(' ', $lots['issues'])) ?></div>
  <form class="row g-4 align-items-start" method="post" action="checkout.php" id="checkout-form">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="token" value="<?= h($token) ?>">
    <div class="col-12 col-lg-8">
      <section class="cart-farm">
        <div class="farm-title">
          <h2>
            <svg width="19" height="19" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
            </svg>
            <?= h($lots['farm']) ?> <span>• <?= h($lots['district'] ?? 'District unspecified') ?></span>
          </h2>
          <span class="state">Direct farm lot</span>
        </div>
        <?php foreach ($lots['items'] as $id => $item): ?>
          <article class="cart-line" id="line-<?= (int)$id ?>">
            <img src="<?= h(productImage($item['image_path'])) ?>" alt="<?= h($item['name']) ?>" width="112" height="84">
            <div>
              <h3><?= h($item['name']) ?></h3>
              <p><?= h($item['category']) ?> · <span class="rate"><?= $money($item['price']) ?>/<?= h($item['unit']) ?></span></p>
              <span class="state <?= $item['quantity'] < $item['amount'] ? 'short' : '' ?>"><?= (float)$item['quantity'] ?> <?= h($item['unit']) ?> available</span>
            </div>
            <div class="line-price">Quantity<strong><?= (float)$item['amount'] ?> <?= h($item['unit']) ?></strong></div>
            <div class="line-price">Line total<strong class="line-total"><?= $money($item['line_total']) ?></strong></div>
          </article>
        <?php endforeach; ?>
        <label for="buyer-note">Note to the farm (optional)</label>
        <textarea id="buyer-note" name="buyer_note" rows="3" maxlength="500" placeholder="Share a preferred collection time or other details."></textarea>
      </section>
      <a class="continue" href="cart.php">← Back to cart</a>
    </div>
    <aside class="col-12 col-lg-4 cart-aside">
      <div class="cart-totals">
        <h2>Order summary</h2>
        <dl>
          <div><dt>Farm</dt><dd><?= h($lots['farm']) ?></dd></div>
          <div><dt>Items</dt><dd><?= count($lots['items']) ?> · <?= h($lots['amounts']) ?></dd></div>
          <div><dt>Subtotal</dt><dd class="sum"><?= $money($lots['total']) ?></dd></div>
          <div><dt>Total</dt><dd class="sum"><?= $money($lots['total']) ?></dd></div>
        </dl>
        <label id="accept-price" hidden><input type="checkbox" name="acknowledge" value="1"> I reviewed the updated prices and total.</label>
        <button class="button" id="place-order" <?= $lots['issues'] ? 'disabled' : '' ?>>Place order</button>
        <a class="button outline" href="cart.php">Back to cart</a>
        <p aria-live="polite" id="checkout-status"></p>
        <p><svg width="16" height="16" viewBox="0 0 20 20" aria-hidden="true" stroke="currentColor" stroke-width="1.6" fill="none"><circle cx="10" cy="10" r="8"/><path d="M10 9v6M10 5v2"/></svg>
          No online payment is collected on AgroLink. Placing this order records your request for the farm to confirm fulfillment.</p>
      </div>
    </aside>
  </form>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
