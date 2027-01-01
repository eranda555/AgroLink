<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/products.php';
require_once __DIR__ . '/includes/cart.php';

try {
    $user = currentUser();
    if (($user['role'] ?? '') !== 'buyer') {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'A buyer account is required.']);
        } elseif (!$user) {
            header('Location: login.php?next=cart.php');
        } else {
            $_SESSION['cart_denied'] = true;
            header('Location: dashboard.php');
        }
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        exit;
    }
    $db = database();
    $cart = buyerCart($user);
} catch (PDOException $error) {
    http_response_code(503);
    exit('Your cart is temporarily unavailable. Please try again.');
}

$farms = [];
foreach ($cart['items'] as $item) $farms[$item['farm_id'] ?? 0][] = $item;
$count = count($cart['items']);
$money = static fn($amount) => 'LKR ' . number_format((float)$amount, 2);
$review = !empty($review);
$title = $review ? 'Review checkout' : 'Cart';
$isHome = false;
$isCart = $buyerWorkspace = $headerMinimal = true;
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/buyer_sidebar.php';
?>
<main id="main" class="cart-page">
  <div>
    <h1><?= h($title) ?></h1>
    <p>Review your selected produce and quantities before submitting an order request.</p>
  </div>
  <section id="cart-empty" <?= $count ? 'hidden' : '' ?>>
    <h2>Your cart is empty</h2>
    <p>Browse local farms to find produce for your next order.</p>
    <a class="button" href="marketplace.php">Browse marketplace</a>
  </section>
  <div id="cart-body" <?= $count ? '' : 'hidden' ?>>
    <p class="farm-rule">Orders are currently submitted one farm at a time.</p>
    <?php if ($review): ?>
      <p class="checkout-note">Combined checkout is not available yet. Review each listing separately and confirm delivery or pickup arrangements with the farm before submitting. No payment is taken here.</p>
    <?php endif; ?>
    <div class="row g-4 align-items-start">
      <div class="col-12 col-lg-8">
        <?php foreach ($farms as $farmId => $items): $farm = $items[0]; ?>
          <section class="cart-farm">
            <div class="farm-title">
              <h2><?= $farmId ? h($farm['farm'] . ' • ' . $farm['district']) : 'Unavailable listings' ?></h2>
              <?php if ($farmId): ?><span class="state">Direct farm lot</span><?php endif; ?>
            </div>
            <?php foreach ($items as $item):
                $id = (int)$item['product_id'];
                $available = empty($item['unavailable']);
                $valid = $available && $item['amount'] <= $item['quantity'];
                $unit = h($item['unit'] ?? '');
            ?>
            <article class="cart-line" id="lot-<?= $id ?>">
              <?php if ($available): ?>
                <a href="product.php?id=<?= $id ?>"><img src="<?= h($item['image_path']) ?>" alt="<?= h($item['name']) ?>"></a>
                <div>
                  <h3><a href="product.php?id=<?= $id ?>"><?= h($item['name']) ?></a></h3>
                  <p><?= h($item['category']) ?> · <span class="rate"><?= $money($item['price']) ?>/<?= $unit ?></span></p>
                  <span class="state available"><?= (float)$item['quantity'] ?> <?= $unit ?> available</span>
                </div>
                <div class="line-price">Line total<strong><?= $valid ? $money($item['subtotal']) : '—' ?></strong></div>
                <?php if (!$review): ?>
                  <form novalidate>
                    <label for="qty-<?= $id ?>">Quantity (<?= $unit ?>)</label>
                    <div class="stepper">
                      <button type="button" aria-label="Decrease quantity">−</button>
                      <input type="number" id="qty-<?= $id ?>" name="quantity" min="1" step="0.001" required
                             max="<?= (float)$item['quantity'] ?>" value="<?= (float)$item['amount'] ?>" aria-describedby="feedback-<?= $id ?>">
                      <button type="button" aria-label="Increase quantity">+</button>
                    </div>
                    <button class="button outline">Update</button>
                  </form>
                <?php elseif ($cart['ready']): ?>
                  <a class="order-link" href="product.php?id=<?= $id ?>&amp;from_cart=1#order-request">Review <?= (float)$item['amount'] ?> <?= $unit ?> on product page →</a>
                <?php endif; ?>
              <?php else: ?><p>This listing is no longer available.</p><?php endif; ?>
              <?php if (!$review): ?><button class="remove" value="<?= $id ?>">Remove</button><?php endif; ?>
              <p id="feedback-<?= $id ?>" class="feedback" role="status"><?= $valid ? '' : 'Stock changed. Adjust the quantity or remove this listing.' ?></p>
            </article>
            <?php endforeach; ?>
          </section>
        <?php endforeach; ?>
        <a class="continue" href="marketplace.php">← Continue shopping</a>
      </div>
      <aside class="col-12 col-lg-4 cart-aside">
        <div class="cart-totals">
          <h2>Order summary</h2>
          <dl>
            <div><dt>Farm</dt><dd id="farm-name"><?= count($farms) === 1 ? h($cart['items'][0]['farm'] ?? 'Unavailable') : 'Multiple farms' ?></dd></div>
            <div><dt>Items</dt><dd id="item-count"><?= $count ?> · <?= h($cart['amounts']) ?></dd></div>
            <?php foreach (['Subtotal','Total'] as $label): ?>
              <div><dt><?= h($label) ?></dt><dd class="sum"><?= $cart['ready'] ? $money($cart['total']) : '—' ?></dd></div>
            <?php endforeach; ?>
          </dl>
          <p id="resolve-cart" <?= $cart['ready'] ? 'hidden' : '' ?>>Keep available quantities from one farm to proceed.</p>
          <?php if ($review): ?><a class="button" href="cart.php">Back to cart</a>
          <?php else: ?><a class="button" id="checkout-link" href="checkout.php" <?= $cart['ready'] ? '' : 'hidden' ?>>Review checkout →</a><?php endif; ?>
          <a class="button outline" href="marketplace.php">Continue shopping</a>
          <p>No online payment is collected here. You will confirm delivery or pickup details before submitting your order request.</p>
        </div>
      </aside>
    </div>
  </div>
  <div id="cart-feedback" aria-live="polite"></div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
