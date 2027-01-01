<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/home.php';
$isHome = false;
try {
    $user = currentUser();
    if (!$user) {
        header('Location: login.php?next=dashboard.php');
        exit;
    }
    $db = database();
    if ($user['role'] === 'buyer') {
        require __DIR__ . '/includes/buyer.php';
        exit;
    }
    if (isset($_SESSION['cart_denied'])) {
        unset($_SESSION['cart_denied']);
        $message = 'The cart is available to buyer accounts only.';
    }
    if ($user['role'] === 'farmer' && !isset($_GET['edit'])) {
        require __DIR__ . '/includes/farmer.php';
        exit;
    }
    $stats = platformSnapshot($db);
    if ($user['role'] === 'farmer' && isset($_GET['edit'])) {
        $edit = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $owner = $db->prepare('SELECT product_name, price, unit FROM products WHERE product_id = ? AND farmer_id = ?');
        $owner->execute([$edit ?: 0, $user['user_id']]);
        $listing = $owner->fetch();
        if (!$listing) {
            http_response_code(404);
            $message = 'Listing unavailable.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifyForm();
            $price = $_POST['price'] ?? '';
            if (is_string($price) && preg_match('/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D', $price) && $price > 0) {
                $db->prepare('UPDATE products SET price = ? WHERE product_id = ? AND farmer_id = ?')
                    ->execute([$price, $edit, $user['user_id']]);
                header('Location: product.php?id=' . $edit, true, 303);
                exit;
            }
            $message = 'Enter a positive unit price with at most two decimal places.';
        }
    }
} catch (PDOException $error) {
    http_response_code(503);
    exit('Dashboard temporarily unavailable.');
}
$title = ucfirst($user['role']) . ' dashboard';
require __DIR__ . '/includes/header.php';
?>
<main id="main" class="account-panel">
  <h1><?= h($title) ?></h1>
  <p>Welcome, <?= h($user['full_name']) ?>.</p>
  <?php if (isset($message)): ?><p role="alert"><?= h($message) ?></p><?php endif; ?>
  <?php if (!empty($listing)): ?>
    <form id="listing" method="post">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <label><?= h($listing['product_name']) ?> · LKR per <?= h($listing['unit']) ?>
        <input type="number" name="price" min="0.01" max="9999999999.99" step="0.01" value="<?= h((string)$listing['price']) ?>" required>
      </label>
      <button class="button">Save price</button>
    </form>
  <?php endif; ?>
  <p><a href="index.php#market">Available products · <?= (int) $stats['listings'] ?></a></p>
  <p><a href="index.php#projects">Active cultivation projects · <?= (int) $stats['projects'] ?></a></p>
  <?php if ($user['role'] === 'administrator'): ?>
    <p><a href="report.php">Download platform snapshot (XML)</a></p>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
