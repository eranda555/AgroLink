<?php
declare(strict_types=1);
require_once __DIR__.'/products.php';

function workspaceJson(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function queryRows(string $sql, array $params): array
{
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function positiveId($value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]) ?: 0;
}

function workToday(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
}

const DISTRICTS = ['Ampara','Anuradhapura','Badulla','Batticaloa','Colombo','Galle','Gampaha','Hambantota',
    'Jaffna','Kalutara','Kandy','Kegalle','Kilinochchi','Kurunegala','Mannar','Matale','Matara','Monaragala',
    'Mullaitivu','Nuwara Eliya','Polonnaruwa','Puttalam','Ratnapura','Trincomalee','Vavuniya'];
const UNITS = ['kg','g','tonne','piece','bunch','crate','bag'];
const HARVEST_SQL = "SELECT l.harvest_id,l.crop_name,l.estimated_quantity,l.quantity_unit,l.expected_harvest_date,
    l.indicative_price,l.status,f.farm_name,COALESCE(l.district,f.district) AS district
    FROM harvest_listings l JOIN farms f ON f.farm_id=l.farm_id AND f.farmer_id=l.farmer_id
    JOIN users u ON u.user_id=l.farmer_id
    WHERE l.status='published' AND u.account_status='active' AND u.role='farmer' AND l.expected_harvest_date>=?";
const OFFER_FIELDS = 'SELECT o.offer_id,o.request_id,o.offered_quantity,o.offered_price,o.offer_status,o.created_at,';
const OFFER_JOIN = "ROUND(o.offered_price*o.offered_quantity,2) AS amount,u.full_name,fp.district,r.quantity_unit
    FROM procurement_offers o JOIN procurement_requests r ON r.request_id=o.request_id
    JOIN users u ON u.user_id=o.farmer_id LEFT JOIN farmer_profiles fp ON fp.user_id=o.farmer_id
    WHERE r.buyer_id=?";

const OFFER_SQL = OFFER_FIELDS.'o.comments,'.OFFER_JOIN;
const OFFER_PREVIEW_SQL = OFFER_FIELDS.'LEFT(o.comments,100) AS comments,'.OFFER_JOIN;

function ownedRequest(int $id): ?array
{
    global $buyerId;
    return queryRows("SELECT r.*, EXISTS(SELECT 1 FROM procurement_offers o WHERE o.accepted_request_id=r.request_id) AS decided
        FROM procurement_requests r WHERE r.request_id=? AND r.buyer_id=?", [$id,$buyerId])[0] ?? null;
}

function cropImage(string $crop): string
{
    return productImage('assets/'.strtolower(trim($crop)).'.jpg');
}

function money($price): string
{
    return 'LKR '.number_format((float)$price,2);
}

function priceRange(array $r): string
{
    $min = $r['preferred_min_price'];
    $max = $r['preferred_max_price'];
    if ($min === null && $max === null) return 'Not specified';
    return ($min === null ? 'Up to '.money($max) : ($max === null ? 'From '.money($min) :
        money($min).' – '.money($max))).' / '.$r['quantity_unit'];
}

function pill(string $status): string
{
    $icon = match($status) {
        'accepted','completed','fulfilled' => '✓',
        'closed','cancelled','withdrawn','rejected' => '−',
        'pending','processing' => '◷',
        default => '●'
    };
    return '<span class="state"><span aria-hidden="true">'.$icon.'</span> '.h(ucfirst($status)).'</span>';
}

function workStart(string $section, string $title, array $parents = []): void
{
    global $db,$user;
    $isHome = false;
    $workspaceSection = $section;
    $isOrders = $section === 'order';
    $buyerWorkspace = $headerMinimal = true;
    $trail = [...$parents, [$title,null]];
    require __DIR__.'/header.php';
    require __DIR__.'/buyer_sidebar.php';
    echo '<main class="work" id="main" data-buyer="'.(int)$user['user_id'].'">';
}

function workEnd(): void
{
    $isHome = false;
    $base = 'index.php';
    echo '</main>';
    require __DIR__.'/footer.php';
}

function unavailable(string $section = 'request'): void
{
    http_response_code(404);
    workStart($section, 'Unavailable');
    echo '<h1>We couldn’t find this '.($section === 'harvest' ? 'published harvest. It may have changed or ended.' : 'record.').'</h1>
        <a href="'.($section === 'harvest' ? 'future_harvests' : 'procurement_requests').'.php">← Back to list</a>';
    workEnd();
    exit;
}

$isWorkApi = isset($workMethod);
set_exception_handler(static function(Throwable $e) use ($isWorkApi) {
    global $db;
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log($e->getMessage());
    $message = 'We couldn’t load or save your changes. Please try again.';
    if ($isWorkApi) workspaceJson(['message'=>$message],500);
    http_response_code(503);
    echo $message;
});
if ($isWorkApi && !isset($_COOKIE['AGROLINKSESSION'])) workspaceJson(['message'=>'Please log in again.'],401);
require_once __DIR__.'/session.php';
$user = currentUser();
if (($user['role'] ?? '') !== 'buyer') {
    if ($isWorkApi) workspaceJson(['message'=>'A buyer account is required.'], $user ? 403 : 401);
    $next = basename($_SERVER['SCRIPT_NAME']);
    foreach (['id','request_id'] as $key) {
        if ($value = positiveId($_GET[$key] ?? null)) { $next .= "?$key=$value"; break; }
    }
    header('Location: '.($user ? 'dashboard.php' : 'login.php?next='.rawurlencode($next)));
    exit;
}
if ($isWorkApi) {
    if ($_SERVER['REQUEST_METHOD'] !== $workMethod) workspaceJson(['message'=>'Unsupported method.'],405);
    if ($workMethod === 'POST' && (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf']))) {
        workspaceJson(['message'=>'Please reload this page and try again.'],403);
    }
    if ($workMethod === 'GET') session_write_close();
}
$buyerId = (int)$user['user_id'];
$db = database();
$id = positiveId($_GET['id'] ?? null);
$requestPath = ['My Procurement Requests','procurement_requests.php'];
