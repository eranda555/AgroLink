<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/product.php';
require_once __DIR__ . '/includes/listing.php';

$isHome = false;
$isProduct = true;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
$user = $item = $recent = null;
$related = [];
$title = 'Listing not found or no longer available';
$buyer = false;
try {
    $user = currentUser();
    $buyer = ($user['role'] ?? '') === 'buyer';
    if ($id) {
        $db = database();
        $item = findProduct($db, $id);
    }
    if (!$item) {
        http_response_code(404);
    } else {
        $title = $item['name'];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyForm();
            if (!$buyer) {
                http_response_code(403);
                $error = 'Only buyers can request orders.';
            } elseif (!isset($_SESSION['order_keys'][$id]) || !is_string($_POST['request_key'] ?? null)
                || !hash_equals($_SESSION['order_keys'][$id]['token'], $_POST['request_key'])) {
                http_response_code(409);
                $error = 'This form has expired. Check your latest order before trying again.';
            } else {
                $quotedPrice = $_SESSION['order_keys'][$id]['price'];
                unset($_SESSION['order_keys'][$id]);
                try {
                    requestOrder($db, (int)$user['user_id'], $id, $_POST['quantity'] ?? null, $quotedPrice);
                    if (isset($_POST['from_cart'])) unset($_SESSION['cart'][$id]);
                    $_SESSION['requested'] = $id;
                    header('Location: product.php?id=' . $id, true, 303);
                    exit;
                } catch (InvalidArgumentException $invalid) {
                    http_response_code(422);
                    $error = $invalid->getMessage();
                }
            }
        }
        if ($buyer) {
            $recent = latestOrder($db, (int)$user['user_id'], $id);
            if (($_SESSION['order_keys'][$id]['price'] ?? null) !== $item['price']) {
                $_SESSION['order_keys'][$id] = ['token' => bin2hex(random_bytes(16)), 'price' => $item['price']];
            }
            $success = ($_SESSION['requested'] ?? null) === $id;
            if ($success) unset($_SESSION['requested']);
        }
        $related = relatedProduce($db, $item);
        $districts = $db->prepare('SELECT DISTINCT f.district' . PUBLIC_PRODUCTS .
            " AND f.district IS NOT NULL AND f.district <> '' ORDER BY f.district LIMIT 5");
        $districts->execute();
        $initial['districts'] = $districts->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (Throwable $exception) {
    error_log('Product page error ' . $exception->getCode());
    http_response_code(503);
    $title = 'Listing temporarily unavailable';
    $item = null;
}
require __DIR__ . '/includes/header.php';
?>
<main class="container catalog product-page" id="main">
<?php if (!$item): ?>
  <section class="missing">
    <h1><?= h($title) ?></h1>
    <a href="marketplace.php" class="button">Browse Marketplace</a>
  </section>
<?php else:
    $qty = (float)$item['quantity'];
    $amount = $qty . ' ' . $item['unit'];
    $price = number_format((float)$item['price'], 2);
    $stockClass = !$qty ? 'sold' : ($qty <= 15 ? 'low' : '');
    $stockText = !$qty ? 'Sold out' : ($qty <= 15 ? "Only $amount left" : "$amount available");
    $url = 'product.php?id=' . $id;
?>
  <nav aria-label="Breadcrumb"><a href="index.php">Home</a> / <a href="marketplace.php">Marketplace</a> / <span aria-current="page"><?= h($title) ?></span></nav>
  <div class="product-split">
    <div>
      <div class="lot-photo">
        <img src="<?= h($item['image_path']) ?>" alt="<?= h($title . ' from ' . $item['farm']) ?>" fetchpriority="high">
        <button hidden type="button" id="expand" aria-haspopup="dialog" aria-label="Enlarge product photo">
          <svg width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" fill="none" aria-hidden="true"><path d="M4 10V4h6m4 0h6v6m0 4v6h-6m-4 0H4v-6"/></svg>
        </button>
      </div>
      <div class="lot-tools" hidden>
        <button type="button" id="copy-link">Copy link</button>
        <span role="status" id="copy-status"></span>
        <?php if ($buyer): ?>
          <button type="button" id="shortlist" value="<?= $id ?>" data-token="<?= h($_SESSION['csrf']) ?>"
                  aria-pressed="<?= isset($_SESSION['saved'][$id]) ? 'true' : 'false' ?>">Save listing</button>
        <?php endif; ?>
      </div>
      <dialog id="lightbox" aria-label="Product photo">
        <form method="dialog"><button aria-label="Close photo" autofocus>×</button></form>
        <img alt="<?= h($title) ?>">
      </dialog>
    </div>
    <section class="lot-details" aria-labelledby="lot-title">
      <div class="lot-tags"><span><?= h($item['category']) ?></span><span class="stock <?= $stockClass ?>"><?= h($stockText) ?></span></div>
      <h1 id="lot-title"><?= h($title) ?></h1>
      <p class="lot-price">LKR <?= $price ?><small>/<?= h($item['unit']) ?></small></p>
      <dl>
        <div><dt>Public farm name</dt><dd><?= h($item['farm']) ?></dd></div>
        <div><dt>District</dt><dd>
          <?php if ($item['district']): ?><a href="marketplace.php?district=<?= rawurlencode($item['district']) ?>"><?= h($item['district']) ?></a>
          <?php else: ?>Unspecified<?php endif; ?>
        </dd></div>
        <div><dt>Available quantity</dt><dd><?= h($amount) ?></dd></div>
        <div><dt>Category</dt><dd><?= h($item['category']) ?></dd></div>
      </dl>
      <h2>Produce overview</h2>
      <p><?= h(trim($item['description'] ?? '') ?: $title . ' from ' . $item['farm'] . ', priced per ' . $item['unit'] . '.') ?></p>
      <?php if (isset($error)): ?><p class="notice alert" role="alert"><?= h($error) ?></p><?php endif; ?>
      <?php if (!$user): ?>
        <p class="privacy">
          <svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3m-5 4v3"/></svg>
          Private grower contact details are hidden on public listings. Sign in as a Buyer to coordinate orders and view dispatch details.
        </p>
        <div class="actions"><a class="button" href="login.php?next=<?= rawurlencode($url) ?>">Log in as buyer</a><a href="marketplace.php">Back to Marketplace</a></div>
      <?php elseif ($buyer): ?>
        <?php if ($recent): ?>
          <div class="notice" role="status">
            <strong><?= $success ? 'Request submitted' : 'Latest order' ?> · <?= h($recent['order_number']) ?></strong>
            <p><?= h(ucfirst($recent['order_status'])) ?> · <?= (float)$recent['quantity'] ?> <?= h($recent['unit']) ?> · LKR <?= number_format((float)$recent['line_total'], 2) ?></p>
            <a href="dashboard.php#orders">View dashboard →</a>
          </div>
        <?php endif; ?>
        <?php if ($qty >= 1): ?>
          <form id="order-request" method="post" action="<?= h($url) ?>" data-price="<?= h((string)$item['price']) ?>">
            <h2>Order request</h2>
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <input type="hidden" name="request_key" value="<?= h($_SESSION['order_keys'][$id]['token']) ?>">
            <?php $cartQty = isset($_GET['from_cart']) ? ($_SESSION['cart'][$id] ?? null) : null; ?>
            <?php if ($cartQty): ?><input type="hidden" name="from_cart" value="1"><?php endif; ?>
            <label>Quantity (<?= h($item['unit']) ?>)<input type="number" name="quantity" value="<?= h((string)($cartQty ?? 1)) ?>" min="1" max="<?= $qty ?>" step="0.001" required inputmode="decimal"></label>
            <output hidden aria-live="polite">LKR <?= $price ?></output>
            <button class="button">Request order</button>
          </form>
        <?php else: ?><p class="notice">Insufficient stock for a new order.</p><?php endif; ?>
      <?php elseif ($user['role'] === 'farmer' && (int)$user['user_id'] === (int)$item['farmer_id']): ?>
        <p class="notice">You own this listing</p>
        <div class="actions"><a class="button" href="dashboard.php?edit=<?= $id ?>#listing">Edit in Dashboard</a></div>
      <?php elseif ($user['role'] === 'farmer'): ?>
        <div class="actions"><a class="button" href="marketplace.php">View Marketplace</a></div>
      <?php else: ?>
        <div class="actions"><a class="button" href="dashboard.php">Back to dashboard</a></div>
      <?php endif; ?>
    </section>
  </div>
  <?php if ($related): ?>
    <section class="related">
      <h2>More from <?= h(($item['district'] ? $item['district'] . ' & ' : '') . $item['category']) ?></h2>
      <div id="lots"><?php foreach ($related as $other) listing($other, false); ?></div>
    </section>
  <?php endif; ?>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
