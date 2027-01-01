<?php
$base = $isHome ? '' : 'index.php';
$brandUrl = !empty($headerMinimal) ? 'index.php' : $base . '#home';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?> · AgroLink</title>
  <script src="assets/js/motion.js"></script>
  <link rel="preload" href="assets/dm-sans.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/bootstrap-grid.min.css">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/motion.css">
  <link rel="stylesheet" href="assets/css/navbar-glass.css">
  <?php if (!empty($buyerWorkspace)): ?>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <script type="module" src="assets/js/dashboard.js"></script>
  <?php endif; ?>
  <?php if (!empty($farmerWorkspace)): ?>
    <link rel="stylesheet" href="assets/css/farmer_dashboard.css">
    <?php if (isset($farmModule)): ?>
      <link rel="stylesheet" href="assets/css/farmer_modules.css">
      <script type="module" src="assets/js/farmer_modules.js"></script>
    <?php else: ?>
      <script type="module" src="assets/js/farmer_dashboard.js"></script>
    <?php endif; ?>
  <?php endif; ?>
  <?php if (isset($workspaceSection)): ?>
    <link rel="stylesheet" href="assets/css/workspace.css">
    <script type="module" src="assets/js/workspace.js"></script>
  <?php endif; ?>
  <?php if (!empty($isOrders)): ?>
    <link rel="stylesheet" href="assets/css/orders.css">
    <script type="module" src="assets/js/orders.js"></script>
  <?php endif; ?>
  <?php if (!empty($isCart)): ?>
    <link rel="stylesheet" href="assets/css/cart.css">
  <?php endif; ?>
  <?php if (!empty($isCheckout)): ?>
    <link rel="stylesheet" href="assets/css/checkout.css">
    <script type="module" src="assets/js/checkout.js"></script>
  <?php endif; ?>
  <?php if (!empty($isLogin)): ?>
    <link rel="stylesheet" href="assets/css/auth.css">
  <?php endif; ?>
  <?php if (!empty($isMarketplace) || !empty($isProduct)): ?>
    <link rel="stylesheet" href="assets/css/marketplace.css">
  <?php endif; ?>
  <?php if (!empty($isProduct)): ?>
    <link rel="stylesheet" href="assets/css/product.css">
  <?php endif; ?>
  <?php if ($isHome): ?>
    <link rel="stylesheet" href="assets/css/hero-dynamic.css">
    <script type="module" src="assets/js/hero-dynamic.js"></script>
  <?php endif; ?>
</head>
<body<?= !empty($isLogin) ? ' class="auth-page auth-page-login"' : (!empty($buyerWorkspace) ? ' class="buyer"' : '') ?>>
<a class="skip" href="#main">Skip to content</a>
<div class="scroll-progress" aria-hidden="true"></div>
<header id="masthead">
  <nav class="container navbar" aria-label="Main">
    <a href="<?= h($brandUrl) ?>" class="brand">
      <svg viewBox="0 0 40 40" width="40" height="40" aria-hidden="true">
        <path fill="currentColor" d="M19 31C9 32 3 26 3 14c12 0 18 6 16 17M20 24C17 12 24 5 38 4c0 12-5 20-18 20"/>
        <path d="M20 37Q18 23 30 13M20 35Q17 26 10 21" fill="none" stroke="currentColor" stroke-width="3"/>
      </svg>AgroLink
    </a>
    <?php if (empty($headerMinimal)): ?>
    <button class="toggle" type="button" aria-label="Toggle navigation" aria-expanded="false"
            data-bs-toggle="collapse" data-bs-target="#drawer" aria-controls="drawer">
      <svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 5h20M2 12h20M2 19h20"/></svg>
    </button>
    <div class="collapse" id="drawer">
      <div class="links nav-glass-dock">
        <span class="nav-glass-lens" aria-hidden="true"></span>
        <span class="nav-glass-sheen" aria-hidden="true"></span>
        <a data-nav-item href="<?= $base ?>#home" <?= $isHome ? 'aria-current="location"' : '' ?>>Home</a>
        <a data-nav-item href="marketplace.php" data-section="market" <?= !empty($isMarketplace) || !empty($isProduct) ? 'aria-current="page"' : '' ?>>Marketplace</a>
        <a data-nav-item href="<?= $base ?>#how-it-works">How it works</a>
        <a data-nav-item href="<?= $base ?>#projects">Projects</a>
      </div>
      <div class="account">
        <?php if ($user): ?>
          <span class="badge"><?= h($user['full_name']) ?> · <?= h(ucfirst($user['role'])) ?></span>
          <a href="dashboard.php">Dashboard</a>
          <form action="logout.php" method="post">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <button class="button">Logout</button>
          </form>
        <?php else: ?>
          <a href="login.php" <?= !empty($isLogin) ? 'aria-current="page"' : '' ?>>Log in</a>
          <a class="button" href="register.php">Register</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </nav>
</header>
