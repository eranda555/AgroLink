<?php
declare(strict_types=1);
require_once __DIR__.'/farmer_routes.php';
require_once __DIR__.'/products.php';

function farmReply(array $body,int $status=200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body,JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function farmFail(string $message,int $code=422,string $field=''): void
{
    global $db,$api;
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    if ($api) farmReply(compact('message','field'),$code);
    http_response_code($code);
    echo '<p>'.htmlspecialchars($message,ENT_QUOTES,'UTF-8').'</p><a href="dashboard.php">Back to dashboard</a>';
    exit;
}

function farmQuery(string $sql,array $params=[]): PDOStatement
{
    global $db;
    $stmt=$db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function farmId($value): int
{
    return filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]) ?: 0;
}

function farmVersion(array $row): string
{
    return hash('sha256',serialize($row));
}

$api = in_array($mode,['save','read'],true);
set_exception_handler(static function(Throwable $error) {
    global $upload;
    if (isset($upload) && is_file($upload)) unlink($upload);
    error_log($error->getMessage());
    farmFail('We could not complete this request. Please try again.',500);
});
if ($api && !isset($_COOKIE['AGROLINKSESSION'])) farmFail('Sign in to continue.',401);
require_once __DIR__.'/session.php';
$user=currentUser();
if (($user['role'] ?? '')!=='farmer') {
    if ($api) farmFail('A farmer account is required.',$user?403:401);
    $next=basename($_SERVER['SCRIPT_NAME']);
    if ($ref=farmId($_GET['id'] ?? null)) $next.='?id='.$ref;
    header('Location: '.($user?'dashboard.php':'login.php?next='.rawurlencode($next)));
    exit;
}
if ($_SERVER['REQUEST_METHOD']!==($mode==='save'?'POST':'GET')) farmFail('Unsupported method.',405);
if ($mode==='save' && (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'],$_POST['csrf']))) {
    farmFail('Reload the page to continue.',403);
}
if ($mode==='read') session_write_close();
$farmer=(int)$user['user_id'];
$db=database();
$today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
$input=$mode==='save'?$_POST:$_GET;
$id=farmId($input['id'] ?? null);
if ((isset($input['id']) || $mode==='detail') && !$id) farmFail('Record not found.',404);
require __DIR__.'/farmer_records.php';
if ($mode==='read') require __DIR__.'/farmer_list.php';
if ($mode==='save') require __DIR__.'/farmer_save.php';

$row=$id?farmRecord($id):[];
if ($id && !$row) farmFail('Record unavailable or no longer shared.',404);
$offer=$section==='procurement' && $id ? ownOffer($id) : [];
$farmerWorkspace=$buyerWorkspace=$headerMinimal=$farmModule=true;
$workspaceSection='farmer';
$isHome=false;
$title=$moduleTitle;
require __DIR__.'/header.php';
require __DIR__.'/farmer_sidebar.php';
require __DIR__.'/work_ui.php';
require __DIR__.'/farmer_view.php';
require __DIR__.'/footer.php';
