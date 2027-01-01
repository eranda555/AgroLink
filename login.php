<?php
declare(strict_types=1);

$register = false;
$isLogin = true;
$headerMinimal = true;

// Validate again on POST. Never put a caller-supplied URL directly in Location.
$next = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['next'] ?? $_GET['next'] ?? '') : ($_GET['next'] ?? '');
$returnTo = in_array($next, ['marketplace.php', 'dashboard.php'], true) ? $next : null;
if (is_string($next) && preg_match('/\Aproduct\.php\?id=([1-9][0-9]{0,9})\z/', $next, $match)
    && (int)$match[1] <= 4294967295) {
    $returnTo = 'product.php?id=' . (int)$match[1];
}
require __DIR__ . '/includes/account.php';

$loggedOut = !empty($_SESSION['logged_out']);
unset($_SESSION['logged_out']);
require __DIR__ . '/includes/header.php';
?>
<div class="auth-background" aria-hidden="true">
  <div class="auth-bg-media"></div>
  <div class="auth-bg-scrim"></div>
</div>
<main id="main" class="container auth-layout">
  <section class="auth-intro" aria-labelledby="auth-headline">
    <p class="auth-eyebrow">Sri Lanka's farm-gate marketplace</p>
    <h2 id="auth-headline">Connecting Sri Lankan growers, buyers &amp; investors, in one place.</h2>
  </section>
  <section class="auth-card" aria-labelledby="login-heading">
    <h1 id="login-heading">Log in</h1>
    <p>Sign in to open your assigned workspace.</p>

    <?php if ($loggedOut): ?>
      <p class="auth-notice" role="status">You’ve logged out successfully.</p>
    <?php elseif ($returnTo && str_starts_with($returnTo, 'product.php?')): ?>
      <p class="auth-notice">Sign in to continue to the product listing.</p>
    <?php elseif ($returnTo): ?>
      <p class="auth-notice">Sign in to continue to <?= $returnTo === 'marketplace.php' ? 'the marketplace' : 'your dashboard' ?>.</p>
    <?php endif; ?>
    <p id="login-error" role="alert" aria-live="assertive" <?= isset($message) ? '' : 'hidden' ?>><?= h($message ?? '') ?></p>

    <form id="login-form" method="post" action="login.php" novalidate>
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="next" value="<?= h($returnTo ?? '') ?>">
      <div class="auth-field">
        <label for="login-email">Email</label>
        <input id="login-email" name="email" type="email" autocomplete="email" maxlength="150"
               required placeholder="name@agrolink.lk" value="<?= h(field('email')) ?>">
      </div>
      <div class="auth-field">
        <label for="login-password">Password</label>
        <details id="password-help">
          <summary>Forgot password?</summary>
          <p>Self-service password reset isn't enabled on this local demo yet. Please contact the system administrator to reset your credentials.</p>
        </details>
        <div class="auth-secret">
          <input id="login-password" name="password" type="password" autocomplete="current-password"
                 required placeholder="Enter your password">
          <button id="toggle-password" type="button" aria-controls="login-password" aria-label="Show password" aria-pressed="false" hidden>
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
              <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/>
              <path class="eye-slash" d="M4 4l16 16"/>
            </svg>
          </button>
        </div>
      </div>
      <button type="submit" class="button auth-submit"><span>Log in</span><span aria-hidden="true">→</span></button>
    </form>
    <div class="auth-create">
      <span>New to AgroLink?</span>
      <a href="register.php<?= $returnTo ? '?next=' . rawurlencode($returnTo) : '' ?>">Create account</a>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
