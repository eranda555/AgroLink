<?php
require_once __DIR__.'/farmer_fields.php';
function postText(string $key): string
{
    return is_string($_POST[$key] ?? null)?trim($_POST[$key]):'';
}

function uploadProduct(): ?string
{
    $file=$_FILES['photo'] ?? null;
    if (!$file || $file['error']===UPLOAD_ERR_NO_FILE) return null;
    if ($file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size']>3145728) {
        farmFail('Choose an image up to 3 MB.',422,'photo');
    }
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info=@getimagesize($file['tmp_name']);
    if (!isset($types[$mime]) || ($info['mime'] ?? '')!==$mime || $info[0]*$info[1]>30000000 ||
        !preg_match('/\.(jpe?g|png|webp)$/iD',$file['name'])) farmFail('Choose a valid JPEG, PNG or WebP photo.',422,'photo');
    if (preg_match('/<\?(?:php|=)/i',file_get_contents($file['tmp_name']))) farmFail('Choose a clean image file.',422,'photo');
    $path='uploads/products/'.bin2hex(random_bytes(16)).'.'.$types[$mime];
    if (!move_uploaded_file($file['tmp_name'],__DIR__.'/../'.$path)) farmFail('Could not store the photo.',500);
    return $path;
}

function staleFarm(): void
{
    farmFail('This record has changed. Review the latest details before trying again.',409);
}

function changeOrder(array $r,string $action): void
{
    global $id,$farmer;
    if (!isset(ORDER_STEPS[$r['order_status']][$action])) staleFarm();
    // Both existing order flows deduct at creation. The new-order notification
    // confirms the deduction for app orders, unlike manually imported records.
    if (in_array($action,['cancelled','rejected'],true)) {
        $deducted=farmQuery("SELECT notification_id FROM notifications WHERE user_id=? AND related_entity_type='order'
            AND related_entity_id=? AND notification_type='order_update' AND title='New order request' LIMIT 1",[$farmer,$id])->fetchColumn();
        if (!$deducted) farmFail('The original stock adjustment could not be verified. Contact support before cancelling.',409);
        foreach ($r['items'] as $item) {
            $changed=farmQuery("UPDATE products SET listing_status=IF(listing_status='sold_out','active',listing_status),
                available_quantity=available_quantity+CAST(? AS DECIMAL(12,3)) WHERE product_id=? AND farmer_id=? AND unit=?",
                [$item['quantity'],$item['product_id'],$farmer,$item['unit']]);
            if ($changed->rowCount()!==1) staleFarm();
        }
    }
    farmQuery('UPDATE orders SET order_status=? WHERE order_id=? AND farmer_id=?',[$action,$id,$farmer]);
    farmQuery("INSERT INTO notifications (user_id,title,message,notification_type,related_entity_type,related_entity_id)
        VALUES (?,'Order update',?,'order_update','order',?)",[$r['buyer_id'],'Order '.$r['order_number'].' is now '.$action.'.',$id]);
}

function saveOffer(array $r,array $offer,string $action): void
{
    global $id,$farmer;
    if ($r['request_status']!=='open' || farmQuery('SELECT offer_id FROM procurement_offers WHERE accepted_request_id=? FOR UPDATE',[$id])->fetchColumn()) staleFarm();
    $pending=($offer['offer_status'] ?? '')==='pending';
    if ($offer && !$pending) staleFarm();
    if ($action==='withdraw' && $pending) {
        farmQuery("UPDATE procurement_offers SET offer_status='withdrawn' WHERE offer_id=? AND farmer_id=?",[$offer['offer_id'],$farmer]);
        return;
    }
    if ($action!=='save') staleFarm();
    $v=checkedFields('procurement');
    requireFarm($v['farm_id']);
    $args=[$v['offered_quantity'],$v['offered_price'],$v['comments'],$farmer];
    if ($pending) {
        farmQuery('UPDATE procurement_offers SET offered_quantity=?,offered_price=?,comments=? WHERE farmer_id=? AND offer_id=?',[...$args,$offer['offer_id']]);
    } else {
        farmQuery('INSERT INTO procurement_offers (offered_quantity,offered_price,comments,farmer_id,request_id) VALUES (?,?,?,?,?)',[...$args,$id]);
    }
    farmQuery("INSERT INTO notifications (user_id,title,message,notification_type,related_entity_type,related_entity_id)
        SELECT buyer_id,'Procurement offer',?,'procurement_offer','request',request_id FROM procurement_requests WHERE request_id=?",
        ['An offer for '.$r['crop_name'].' is available for review.',$id]);
}

function requireFarm(string $farm): array
{
    global $farmer;
    $owned=farmQuery('SELECT district,location FROM farms WHERE farm_id=? AND farmer_id=? FOR UPDATE',[$farm,$farmer])->fetch();
    if (!$owned) farmFail('Select one of your farms.',422,'farm_id');
    return $owned;
}

function saveFarmFields(array $v): void
{
    global $table,$pk,$id,$farmer;
    // Keys come only from the field definitions and server-computed columns.
    $keys=array_keys($v);
    if ($id) {
        $set=implode('=?,',$keys).'=?';
        farmQuery("UPDATE $table SET $set WHERE $pk=? AND farmer_id=?",[...array_values($v),$id,$farmer]);
    } else {
        $names=implode(',',$keys);
        $marks=str_repeat('?,',count($keys));
        farmQuery("INSERT INTO $table ($names,farmer_id) VALUES ($marks?)",[...array_values($v),$farmer]);
        global $db;
        $id=(int)$db->lastInsertId();
    }
}

$action=postText('action') ?: 'save';
$token=postText('token');
if (!$id && (in_array($section,['orders','procurement'],true) || ($_SESSION['farm_forms'][$token] ?? null)!==[$farmer,$section])) staleFarm();
$db->beginTransaction();
$r=$id?farmRecord($id,true):[];
if ($id && !$r) farmFail('Record not found.',404);
$offer=$section==='procurement'?ownOffer($id,true):[];
$version=farmVersion([$r,$offer]);
if ($id && (($section==='products' && $action==='archive') || ($section==='harvests' && $action==='withdraw'))) {
    $version=farmVersion([$id,$r['listing_status'] ?? $r['status'],$r['updated_at']]);
}
if ($id && !hash_equals($version,postText('version'))) staleFarm();
if ($section==='orders') {
    changeOrder($r,$action);
} elseif ($section==='procurement') {
    saveOffer($r,$offer,$action);
} elseif ($action==='archive' && $id && $section==='products') {
    saveFarmFields(['listing_status'=>'inactive']);
} elseif ($action==='withdraw' && $id && $section==='harvests' && in_array($r['status'],['published','pending'],true)) {
    saveFarmFields(['status'=>'closed']);
} elseif ($action==='withdraw' && $id && $section==='funding' && in_array($r['proposal_status'],['draft','pending_review'],true)) {
    saveFarmFields(['proposal_status'=>'closed']);
} elseif ($section==='plans' && $id && in_array($action,['active','completed','cancelled'],true)) {
    if (!in_array($r['plan_status'],['draft','active'],true) || $r['plan_status']===$action) staleFarm();
    saveFarmFields(['plan_status'=>$action]);
} else {
    if ($action!=='save' && !($section==='funding' && $action==='submit')) farmFail('Unsupported action.');
    $v=checkedFields($section);
    if (isset($v['farm_id'])) $farm=requireFarm($v['farm_id']);
    switch ($section) {
    case 'products':
        if ($id && ($v['unit']!==$r['unit'] || (int)$v['farm_id']!==(int)$r['farm_id'] || $v['product_name']!==$r['product_name'])) {
            if (farmQuery('SELECT order_item_id FROM order_items WHERE product_id=? LIMIT 1',[$id])->fetchColumn()) {
                farmFail('Keep the original farm, unit and crop for ordered products. Create a new listing instead.');
            }
        }
        if ($id && ($v['product_name']!==$r['product_name'] || $v['farm_id']!=$r['farm_id'] || $v['category_id']!=$r['category_id'])) $v['approval_status']='pending';
        if ($v['available_quantity']==0 && $v['listing_status']==='active') $v['listing_status']='sold_out';
        if ($v['available_quantity']>0 && $v['listing_status']==='sold_out') farmFail('Choose active or inactive for stock above zero.',422,'listing_status');
        if ($path=uploadProduct()) {
            $upload=__DIR__.'/../'.$path;
            $v['image_path']=$path;
            $v['approval_status']='pending';
        }
        break;
    case 'harvests':
        if ($id && $r['status']==='rejected') staleFarm();
        if ($v['expected_harvest_date']<$today && $v['status']==='published') farmFail('Choose today or a future date.',422,'expected_harvest_date');
        $v+=['location'=>$farm['location'],'district'=>$farm['district']];
        break;
    case 'plans':
        if ((float)$v['expected_yield']*(float)$v['expected_selling_price']>9999999999.99) farmFail('The expected revenue is too large. Check yield and price.',422,'expected_selling_price');
        if ($id && in_array($r['plan_status'],['completed','cancelled'],true)) staleFarm();
        if ($v['expected_harvest_date']<$v['planting_date']) farmFail('Harvest cannot precede planting.',422,'expected_harvest_date');
        if ($id && $v['farm_id']!=$r['farm_id'] && farmQuery('SELECT proposal_id FROM funding_proposals WHERE plan_id=? AND farmer_id=? LIMIT 1',[$id,$farmer])->fetchColumn()) farmFail('Keep the original farm for a linked proposal.',422,'farm_id');
        break;
    case 'funding':
        if ($id && $r['proposal_status']!=='draft') staleFarm();
        if (!farmQuery("SELECT plan_id FROM cultivation_plans WHERE plan_id=? AND farmer_id=? AND farm_id=? AND plan_status<>'cancelled' FOR UPDATE",
            [$v['plan_id'],$farmer,$v['farm_id']])->fetchColumn()) farmFail('Choose a plan for this farm.',422,'plan_id');
        unset($v['farm_id']);
        $v['proposal_status']=$action==='submit'?'pending_review':'draft';
        break;
    }
    saveFarmFields($v);
    if ($section==='plans') {
        farmQuery('UPDATE cultivation_plans SET estimated_revenue=ROUND(expected_yield*expected_selling_price,2),
            estimated_profit_loss=estimated_revenue-total_estimated_expenses WHERE plan_id=? AND farmer_id=?',[$id,$farmer]);
    }
}
$db->commit();
unset($upload,$_SESSION['farm_forms'][$token]);
$next=FARM_ROUTES[$section][2]?farmRoute($section,2).'?id='.$id:farmRoute($section);
$_SESSION['farm_notice']='Changes saved.';
farmReply(['success'=>true,'id'=>$id,'redirect'=>$next]);
