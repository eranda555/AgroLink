<?php
declare(strict_types=1);

const DISTRICTS = [
    'Ampara', 'Anuradhapura', 'Badulla', 'Batticaloa', 'Colombo', 'Galle', 'Gampaha', 'Hambantota',
    'Jaffna', 'Kalutara', 'Kandy', 'Kegalle', 'Kilinochchi', 'Kurunegala', 'Mannar', 'Matale',
    'Matara', 'Monaragala', 'Mullaitivu', 'Nuwara Eliya', 'Polonnaruwa', 'Puttalam', 'Ratnapura',
    'Trincomalee', 'Vavuniya',
];
$register = true;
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

$loginUrl = 'login.php' . ($returnTo ? '?next=' . rawurlencode($returnTo) : '');
$role = in_array(field('role'), ['farmer','investor'], true) ? field('role') : 'buyer';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-background" aria-hidden="true">
  <div class="auth-bg-media"></div>
  <div class="auth-bg-scrim"></div>
</div>
<main id="main" class="container auth-layout register-layout">
  <section class="auth-intro">
    <p class="auth-eyebrow">Join AgroLink</p>
    <h2>Grow, trade and invest in Sri Lankan agriculture.</h2>
  </section>
  <section class="auth-card" aria-labelledby="register-heading">
    <h1 id="register-heading">Create account</h1>
    <div id="register-error" role="alert" <?= isset($message) ? '' : 'hidden' ?>>
      <?= h($message ?? '') ?>
      <?php if (!empty($duplicateEmail)): ?><a href="<?= h($loginUrl) ?>">Log in</a><?php endif; ?>
    </div>
    <form id="register-form" method="post" action="register.php">
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="next" value="<?= h($returnTo ?? '') ?>">
      <fieldset class="roles">
        <legend>Choose your role</legend>
        <?php foreach (['farmer'=>'List produce','buyer'=>'Buy produce','investor'=>'Fund projects'] as $key=>$label): ?>
          <label>
            <input type="radio" name="role" value="<?= h($key) ?>" <?= $role === $key ? 'checked' : '' ?> required>
            <?= h(ucfirst($key)) ?><small><?= h($label) ?></small>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <div class="auth-field">
        <label for="name">Full name</label>
        <input id="name" name="name" autocomplete="name" required maxlength="150" value="<?= h(field('name')) ?>">
      </div>
      <div class="auth-field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" autocomplete="email" required maxlength="150" value="<?= h(field('email')) ?>">
      </div>
      <div id="farmer-fields" class="role-fields">
        <div class="auth-field">
          <label for="farm_name">Farm name</label>
          <input id="farm_name" name="farm_name" maxlength="150" value="<?= h(field('farm_name')) ?>">
        </div>
        <div class="auth-field">
          <label for="district">District</label>
          <select id="district" name="district">
            <option value="">Select district</option>
            <?php foreach (DISTRICTS as $district): ?>
              <option <?= field('district') === $district ? 'selected' : '' ?>><?= h($district) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="auth-field">
          <label for="location">Farm location</label>
          <input id="location" name="location" maxlength="255" value="<?= h(field('location')) ?>">
        </div>
        <div class="auth-field">
          <label for="land_area">Area in acres</label>
          <input id="land_area" name="land_area" type="number" min="0.01" max="99999999.99" step="0.01" value="<?= h(field('land_area')) ?>">
        </div>
      </div>
      <div id="buyer-fields" class="role-fields">
        <div class="auth-field">
          <label for="buyer_type">Buyer type</label>
          <select id="buyer_type" name="buyer_type">
            <option value="individual">Individual</option>
            <option value="business" <?= field('buyer_type') === 'business' ? 'selected' : '' ?>>Business</option>
          </select>
        </div>
        <div class="auth-field">
          <label for="business">Business name</label>
          <input id="business" name="business" maxlength="150" value="<?= h(field('business')) ?>">
        </div>
      </div>
      <div id="investor-fields" class="role-fields">
        <div class="auth-field">
          <label for="organization">Organization (optional)</label>
          <input id="organization" name="organization" maxlength="150" value="<?= h(field('organization')) ?>">
        </div>
        <div class="auth-field">
          <label for="focus">Coordination focus</label>
          <select id="focus" name="focus">
            <?php foreach (['Cultivation planning','Procurement coordination','Regional supply tracking'] as $focus): ?>
              <option <?= field('focus') === $focus ? 'selected' : '' ?>><?= h($focus) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <small>Organization and focus are for this form only and won't be saved to your account.</small>
      </div>
      <?php foreach (['password'=>'Password','confirm_password'=>'Confirm password'] as $key=>$label): ?>
        <div class="auth-field">
          <label for="<?= h($key) ?>"><?= h($label) ?></label>
          <div class="auth-secret">
            <input id="<?= h($key) ?>" name="<?= h($key) ?>" type="password" autocomplete="new-password"
                   minlength="8" maxlength="72" required placeholder="<?= $key === 'password' ? 'At least 8 characters' : 'Repeat password' ?>">
            <button type="button" aria-controls="<?= h($key) ?>" aria-label="Show password" aria-pressed="false" hidden>
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                <path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/>
                <path class="eye-slash" d="M4 4l16 16"/>
              </svg>
            </button>
          </div>
        </div>
      <?php endforeach; ?>
      <a class="back-login" href="<?= h($loginUrl) ?>">Back to login</a>
      <button type="submit" class="button auth-submit"><span>Create account</span><span aria-hidden="true">&rarr;</span></button>
    </form>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
