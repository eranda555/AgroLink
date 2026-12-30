<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/home.php';
$isHome = false;
try {
    $user = currentUser();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    $stats = platformSnapshot(database());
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
  <p><a href="index.php#market">Available products · <?= (int) $stats['listings'] ?></a></p>
  <p><a href="index.php#projects">Active cultivation projects · <?= (int) $stats['projects'] ?></a></p>
  <?php if ($user['role'] === 'administrator'): ?>
    <p><a href="report.php">Download platform snapshot (XML)</a></p>
  <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
