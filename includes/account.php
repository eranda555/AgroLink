<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
$isHome = false;
$title = $register ? 'Create account' : 'Log in';
$user = null;
$returnTo = $returnTo ?? null;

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
    if (!$name || mb_strlen($name) > 150 || !in_array($role, ['buyer', 'farmer', 'investor'], true)) {
        throw new InvalidArgumentException('Enter a valid name and choose your account type.');
    }
    if ($role === 'buyer' && (!in_array($type, ['individual', 'business'], true)
        || ($type === 'business' && (!$business || mb_strlen($business) > 150)))) {
        throw new InvalidArgumentException('Choose a buyer type and enter a business name for a business account.');
    }
    if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        throw new InvalidArgumentException('Use a password with at least 8 characters and at most 72 bytes.');
    }
    if ($password !== ($_POST['confirm_password'] ?? null)) {
        throw new InvalidArgumentException('Passwords do not match.');
    }
    if ($role === 'farmer') {
        $farm = field('farm_name');
        $district = field('district');
        $location = field('location');
        $area = field('land_area');
        if (!$farm || mb_strlen($farm) > 150 || !$location || mb_strlen($location) > 255
            || !in_array($district, DISTRICTS, true)
            || !preg_match('/\A[0-9]{1,8}(?:\.[0-9]{1,2})?\z/', $area) || (float)$area <= 0) {
            throw new InvalidArgumentException('Enter your farm name, district, location and a positive area in acres.');
        }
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
            $db->prepare('INSERT INTO farmer_profiles (user_id, district) VALUES (?, ?)')
                ->execute([$id, $district]);
            $db->prepare('INSERT INTO farms (farmer_id, farm_name, district, location, land_area) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $farm, $district, $location, $area]);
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
    $query = $db->prepare("SELECT user_id, password_hash FROM users
        WHERE email = :email AND account_status = 'active' LIMIT 1");
    $query->execute(['email' => $email]);
    $row = $query->fetch();
    // Do equivalent verification work for missing accounts and disabled sample logins.
    $dummy = '$2y$12$TAgg8bzPEWux9Pmd76/tDeMupHpYRk9T/PYMWOHtStoN8E/xmUjIO';
    $hash = $row['password_hash'] ?? '';
    $usable = password_get_info($hash)['algo'] !== null;
    if (!password_verify($password, $usable ? $hash : $dummy) || !$usable) {
        throw new InvalidArgumentException('Incorrect email or password. Please check your details and try again.');
    }
    return (int) $row['user_id'];
}

try {
    if (currentUser()) {
        header('Location: ' . ($returnTo ?? 'dashboard.php'));
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verifyForm();
        $email = field('email');
        $password = $_POST['password'] ?? '';
        if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password)
            || $password === '' || str_contains($password, "\0")) {
            throw new InvalidArgumentException('Check your email and password.');
        }
        $id = $register ? createMember(database(), $email, $password) : authenticate(database(), $email, $password);
        session_regenerate_id(true);
        $_SESSION = ['user_id' => $id, 'last_seen' => time(), 'csrf' => bin2hex(random_bytes(32))];
        header('Location: ' . ($returnTo ?? ($register ? 'index.php' : 'dashboard.php')), true, 303);
        exit;
    }
} catch (InvalidArgumentException $error) {
    $message = $error->getMessage();
} catch (PDOException $error) {
    $duplicateEmail = ($error->errorInfo[1] ?? 0) === 1062;
    $message = $duplicateEmail ? 'This email is already registered.' : 'Account access is temporarily unavailable.';
}
