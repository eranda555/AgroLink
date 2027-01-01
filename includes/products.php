<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

const PAGE_SIZE = 12;
const PRODUCT_FIELDS = 'SELECT p.product_id, p.product_name AS name, p.description, p.unit,
                p.price, p.available_quantity AS quantity, p.image_path,
                f.farm_name AS farm, f.district, c.category_name AS category';
const APPROVED_PRODUCTS = "
    FROM products p
    JOIN farms f ON f.farm_id = p.farm_id AND f.farmer_id = p.farmer_id
    JOIN users u ON u.user_id = p.farmer_id
    JOIN categories c ON c.category_id = p.category_id
    WHERE p.approval_status = 'approved' AND c.status = 'active'
      AND u.role = 'farmer' AND u.account_status = 'active'";

const PUBLIC_PRODUCTS = APPROVED_PRODUCTS . " AND p.listing_status = 'active' AND p.available_quantity > 0";

function productImage(?string $path): string
{
    return $path && preg_match('~^(assets(?:/images)?|uploads/products)/[a-zA-Z0-9_-]+\.(?:jpe?g|png|webp)$~iD', $path)
        && is_file(__DIR__ . '/../' . $path) ? $path : 'assets/farm.jpg';
}

function filterText(array $params, string $name, int $limit): string
{
    $text = $params[$name] ?? '';
    if (!is_string($text) || !preg_match('/\A.{0,' . $limit . '}\z/us', $text)) {
        throw new InvalidArgumentException("Invalid $name filter.");
    }
    return trim($text);
}

function marketFilters(array $params): array
{
    $categories = $params['categories'] ?? [$params['category'] ?? ''];
    if (!is_array($categories) || count($categories) > 100) {
        throw new InvalidArgumentException('Invalid categories.');
    }
    $names = [];
    foreach ($categories as $value) {
        $name = filterText(['category' => $value], 'category', 100);
        if ($name !== '') $names[] = $name;
    }
    $filters = ['categories' => array_unique($names)];
    foreach (['min_price', 'max_price'] as $key) {
        $price = filterText($params, $key, 20);
        if ($price !== '' && !preg_match('/^-?\d{1,10}(?:\.\d{1,2})?$/D', $price)) {
            throw new InvalidArgumentException('Use prices with up to two decimal places.');
        }
        $filters[$key] = str_starts_with($price, '-') ? '' : $price;
    }
    $availability = filterText($params, 'availability', 16);
    if (!in_array($availability, ['', 'all', '80'], true)) {
        throw new InvalidArgumentException('Invalid availability filter.');
    }
    $filters['availability'] = $availability === '80' ? '80' : 'all';
    return $filters;
}

function catalogue(array $params, ?PDO $db = null, bool $market = false, ?array $viewer = null): array
{
    $pageSize = $market ? 6 : PAGE_SIZE;
    $search = filterText($params, 'q', 150);
    $district = filterText($params, 'district', 100);
    $sort = filterText($params, 'sort', 16);
    $page = filter_var($params['page'] ?? 1, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 1000000],
    ]);
    // Only fixed SQL fragments can enter ORDER BY.
    $sorting = [
        '' => 'p.product_id',
        'featured' => 'p.product_id',
        'newest' => 'p.created_at DESC, p.product_id DESC',
        'asc' => 'p.price ASC, p.product_id',
        'desc' => 'p.price DESC, p.product_id',
        'availability' => 'p.available_quantity DESC, p.product_id',
    ];
    if (!isset($sorting[$sort]) || $page === false) {
        throw new InvalidArgumentException('Invalid sort order or page.');
    }

    $db ??= database();
    $from = PUBLIC_PRODUCTS;
    $values = [];
    if ($search !== '') {
        // LOCATE treats percent and underscore as literal search characters.
        $from .= ' AND (LOCATE(?, p.product_name) OR LOCATE(?, f.farm_name) OR LOCATE(?, f.district))';
        $values = [$search, $search, $search];
    }
    if ($district !== '') {
        $from .= ' AND f.district = ?';
        $values[] = $district;
    }

    if ($market) {
        $filters = marketFilters($params);
        $names = $filters['categories'];
        if ($names) {
            $from .= ' AND c.category_name IN (' . implode(',', array_fill(0, count($names), '?')) . ')';
            $values = array_merge($values, array_values($names));
        }
        if ($filters['max_price'] !== '' && $filters['min_price'] !== ''
            && $filters['min_price'] > $filters['max_price']) {
            throw new InvalidArgumentException('Minimum price must not exceed maximum price.');
        }
        foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
            if ($filters[$key] !== '') {
                $from .= " AND p.price $operator ?";
                $values[] = $filters[$key];
            }
        }
        if ($filters['availability'] === '80') {
            $from .= " AND LOWER(p.unit) IN ('kg','kilogram','kilograms') AND p.available_quantity >= 80";
        }
    }

    $count = $db->prepare('SELECT COUNT(*)' . $from);
    $count->execute($values);
    $total = (int) $count->fetchColumn();
    $pages = max(1, (int) ceil($total / $pageSize));
    $page = min($page, $pages);
    $fields = PRODUCT_FIELDS;
    if ($market && ($viewer['role'] ?? '') === 'buyer') {
        $fields .= ", EXISTS(SELECT 1 FROM procurement_requests r WHERE r.buyer_id = ?
            AND r.request_status = 'open' AND r.crop_name = p.product_name AND r.district = f.district) AS matches_request";
        array_unshift($values, $viewer['user_id']);
    } elseif ($market && ($viewer['role'] ?? '') === 'farmer') {
        $fields .= ', (p.farmer_id = ?) AS own_listing';
        array_unshift($values, $viewer['user_id']);
    }
    $query = $db->prepare(
        $fields
        . $from . ' ORDER BY ' . $sorting[$sort] . ' LIMIT ? OFFSET ?'
    );
    $query->execute([...$values, $pageSize, ($page - 1) * $pageSize]);
    $products = $query->fetchAll();
    foreach ($products as $index => $product) {
        $products[$index]['image_path'] = productImage($product['image_path']);
    }

    // Keep every available district selectable even when a search yields zero matches.
    $options = $db->prepare('SELECT DISTINCT f.district' . PUBLIC_PRODUCTS .
        " AND f.district IS NOT NULL AND f.district <> '' ORDER BY f.district");
    $options->execute();
    $districts = $options->fetchAll(PDO::FETCH_COLUMN);
    return compact('products', 'districts', 'total', 'page', 'pages', 'pageSize');
}
