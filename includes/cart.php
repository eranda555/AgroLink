<?php
declare(strict_types=1);

// Only IDs and quantities survive between requests. Never use a cached price.
function buyerCart(?array $viewer): array
{
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if (($viewer['role'] ?? '') !== 'buyer' || ($post && (!is_string($_POST['csrf'] ?? null)
        || !hash_equals($_SESSION['csrf'], $_POST['csrf'])))) {
        http_response_code(403);
        return ['error' => 'Please sign in as a buyer and refresh the page.'];
    }
    $cart = $_SESSION['cart'] ?? [];
    $action = $post ? ($_POST['action'] ?? '') : 'read';
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
    if ($action === 'clear') {
        $cart = [];
    } elseif ($action === 'remove' && $id) {
        unset($cart[$id]);
    } elseif ($id && in_array($action, ['add','set','save','unsave'], true)) {
        $amount = $_POST['quantity'] ?? '';
        if ($action === 'save' || $action === 'unsave') {
            if ($action === 'save') {
                $check = database()->prepare('SELECT p.product_id' . PUBLIC_PRODUCTS . ' AND p.product_id = ?');
                $check->execute([$id]);
                if (!$check->fetchColumn()) throw new InvalidArgumentException('Listing unavailable.');
                $_SESSION['saved'][$id] = true;
            } else {
                unset($_SESSION['saved'][$id]);
            }
            return ['saved'=>isset($_SESSION['saved'][$id])];
        }
        if (!is_string($amount) || !preg_match('/^[1-9][0-9]{0,8}(?:\.[0-9]{1,3})?$/D', $amount)) {
            throw new InvalidArgumentException('Enter at least one unit with up to three decimal places.');
        }
        if ($action === 'set' && !isset($cart[$id])) throw new InvalidArgumentException('Refresh your cart.');
        $cart[$id] = $action === 'set' ? $amount : number_format((float)($cart[$id] ?? 0) + (float)$amount, 3, '.', '');
    } elseif ($post) {
        throw new InvalidArgumentException('Invalid cart action.');
    }

    $items = [];
    $total = 0;
    if ($cart) {
        $marks = implode(',', array_fill(0, count($cart), '?'));
        $query = database()->prepare(PRODUCT_FIELDS . ', p.farm_id' . PUBLIC_PRODUCTS . " AND p.product_id IN ($marks)");
        $query->execute(array_keys($cart));
        foreach ($query as $row) {
            $key = $row['product_id'];
            if ($cart[$key] > $row['quantity'] && $post && $key == $id && in_array($action, ['set','add'], true)) {
                throw new InvalidArgumentException('Quantity exceeds available stock, including items already in your cart.');
            }
            $row['amount'] = $cart[$key];
            $row['image_path'] = productImage($row['image_path']);
            $row['subtotal'] = round((float)$row['amount'] * (float)$row['price'], 2);
            $total += $row['subtotal'];
            $items[$key] = $row;
        }
    }
    if (in_array($action, ['set','add'], true) && !isset($items[$id])) {
        throw new InvalidArgumentException('Listing no longer available.');
    }
    if (in_array($action, ['set','add'], true)) {
        if (count($items) !== count($cart)) {
            throw new InvalidArgumentException('Remove unavailable listings from your cart first.');
        }
        if (count(array_unique(array_column($items, 'farm_id'))) > 1) {
            throw new InvalidArgumentException('Orders are submitted one farm at a time. Finish or clear your current cart first.');
        }
    }
    foreach (array_diff_key($cart, $items) as $key => $qty) {
        $items[$key] = ['product_id'=>$key, 'unavailable'=>true];
    }
    if ($post) $_SESSION['cart'] = $cart;
    $units = [];
    $ready = $items && count(array_unique(array_column($items, 'farm_id'))) === 1;
    foreach ($items as $row) {
        if (!empty($row['unavailable'])) {
            $ready = false;
            continue;
        }
        if ($row['amount'] > $row['quantity']) $ready = false;
        $unit = $row['unit'];
        $units[$unit] = round(($units[$unit] ?? 0) + $row['amount'], 3);
    }
    $amounts = [];
    foreach ($units as $unit => $amount) $amounts[] = "$amount $unit";
    return ['items'=>array_values($items), 'total'=>round($total, 2), 'ready'=>$ready,
        'amounts'=>implode(', ', $amounts), 'savedIds'=>array_keys($_SESSION['saved'] ?? [])];
}
