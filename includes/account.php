<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
$isHome = false;
$title = $register ? 'Create account' : 'Log in';
$user = null;

function field(string $name): string
{
    return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
}

function createMember(PDO $db, string $email, string $password): int
{
    $name = field('name');
    $role = field('role');
    $type = field('buyer_type');
    $business = field('business');
    if (!$name || strlen($name) > 150 || !in_array($role, ['buyer', 'farmer', 'investor'], true)) {
        throw new InvalidArgumentException('Enter a valid name and choose your account type.');
    }
    if ($role === 'buyer' && (!in_array($type, ['individual', 'business'], true)
        || ($type === 'business' && (!$business || strlen($business) > 150)))) {
        throw new InvalidArgumentException('Choose a buyer type and enter a business name for a business account.');
    }
    if (strlen($password) < 10 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new InvalidArgumentException('Use a password between 10 and 72 bytes long.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $db->beginTransaction();
    try {
        $db->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)')
            ->execute([$name, $email, $hash, $role]);
        $id = (int) $db->lastInsertId();
        if ($role === 'buyer') {
            $db->prepare('INSERT INTO buyer_profiles (user_id, buyer_type, business_name) VALUES (?, ?, ?)')
                ->execute([$id, $type, $type === 'business' ? $business : null]);
        } elseif ($role === 'farmer') {
            $db->prepare('INSERT INTO farmer_profiles (user_id) VALUES (?)')->execute([$id]);
        }
        $db->commit();
        return $id;
    } catch (Throwable $error) {
        $db->rollBack();
        throw $error;
    }
}

function authenticate(PDO $db, string $email, string $password): int
{
    $attempts = array_filter($_SESSION['attempts'] ?? [], fn($time) => $time > time() - 300);
    if (count($attempts) >= 5) {
        throw new InvalidArgumentException('Too many attempts. Please wait five minutes.');
    }
    $attempts[] = time();
    $_SESSION['attempts'] = $attempts;
    $query = $db->prepare("SELECT user_id, password_hash FROM users WHERE email = ? AND account_status = 'active'");
    $query->execute([$email]);
    $row = $query->fetch();
    if (!$row || !password_verify($password, $row['password_hash'])) {
        throw new InvalidArgumentException('Check your email and password or contact the administrator.');
    }
    return (int) $row['user_id'];
}

try {
    if (currentUser()) {
        header('Location: dashboard.php');
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyForm();
        $email = field('email');
        $password = $_POST['password'] ?? '';
        if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)) {
            throw new InvalidArgumentException('Check your email and password.');
        }
        $id = $register ? createMember(database(), $email, $password) : authenticate(database(), $email, $password);
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $id, 'last_seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
        header('Location: index.php', true, 303);
        exit;
    }
} catch (InvalidArgumentException $error) {
    $message = $error->getMessage();
} catch (PDOException $error) {
    $message = ($error->errorInfo[1] ?? 0) === 1062 ? 'This email is already registered.' : 'Account access is temporarily unavailable.';
}
require __DIR__ . '/header.php';
?>
<main class="account-panel" id="main">
  <h1><?= h($title) ?></h1>
  <?php if (isset($message)): ?><p class="alert" role="alert"><?= h($message) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <?php if ($register): ?>
      <label>Full name<input name="name" autocomplete="name" required maxlength="150" value="<?= h(field('name')) ?>"></label>
      <label>Account type
        <select name="role" required>
          <?php foreach (['buyer','farmer','investor'] as $role): ?>
            <option value="<?= $role ?>" <?= field('role') === $role ? 'selected' : '' ?>><?= ucfirst($role) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Buyer type<select name="buyer_type"><option value="individual">Individual</option>
        <option value="business" <?= field('buyer_type') === 'business' ? 'selected' : '' ?>>Business</option>
      </select></label>
      <label>Business name for business buyers<input name="business" maxlength="150" value="<?= h(field('business')) ?>"></label>
    <?php endif; ?>
    <label>Email<input type="email" name="email" autocomplete="email" maxlength="150" required value="<?= h(field('email')) ?>"></label>
    <label>Password<input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>"
      <?= $register ? 'minlength="10" maxlength="72" placeholder="At least 10 characters"' : '' ?> required></label>
    <button class="button"><?= h($title) ?></button>
  </form>
  <p><a href="<?= $register ? 'login.php' : 'register.php' ?>"><?= $register ? 'Log in' : 'Create account' ?></a></p>
</main>
<?php require __DIR__ . '/footer.php'; ?>
