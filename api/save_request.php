<?php
$workMethod = 'POST';
require __DIR__.'/../includes/workspace.php';

function field(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

$edit = isset($_POST['id']);
$id = positiveId($_POST['id'] ?? null);
$old = $edit ? ownedRequest($id) : null;
if ($edit && !$old) workspaceJson(['message'=>'Request not found.'],404);
$crop = field('crop_name');
$qty = field('required_quantity');
$unit = field('quantity_unit');
$district = field('district');
$date = field('required_date');
$errors = [];
if (!$crop || mb_strlen($crop)>150 || preg_match('/[\x00-\x1f]/',$crop)) $errors['crop_name']='Enter a crop name up to 150 characters.';
if (!preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D',$qty) || $qty<1) $errors['required_quantity']='Enter at least 1, with up to three decimal places.';
if (!in_array($unit,UNITS,true) && $unit !== ($old['quantity_unit'] ?? null)) $errors['quantity_unit']='Select a unit.';
if (!$district || (!in_array($district,DISTRICTS,true) && $district !== ($old['district'] ?? null))) $errors['district']='Select a district.';
if (!preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D',$date) || !checkdate((int)substr($date,5,2),(int)substr($date,8), (int)substr($date,0,4))
    || ($date<workToday() && $date!==($old['required_date'] ?? null))) $errors['required_date']='Choose today or a later date.';
foreach (['preferred_min_price','preferred_max_price'] as $key) {
    $value = field($key);
    if (!is_string($_POST[$key] ?? '') || ($value!=='' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D',$value))) {
        $errors[$key]='Enter a non-negative price with up to two decimal places.';
    }
    $prices[] = $value==='' ? null : $value;
}
[$min,$max] = $prices;
if ($min!==null && $max!==null && $max<$min) $errors['preferred_max_price']='Maximum must be at least the minimum.';
if ($errors) workspaceJson(['errors'=>$errors,'message'=>'Please check the marked fields.'],422);

$params = [$crop,$qty,$unit,$min,$max,$district,$district,$date,$buyerId];
$db->beginTransaction();
if ($edit) {
    $row = queryRows('SELECT request_status FROM procurement_requests WHERE buyer_id=? AND request_id=? FOR UPDATE',[$buyerId,$id])[0] ?? null;
    if (!$row || $row['request_status']!=='open' || queryRows('SELECT offer_id FROM procurement_offers WHERE accepted_request_id=? FOR UPDATE',[$id])) {
        $db->rollBack();
        workspaceJson(['message'=>'This request is no longer open for editing.','redirect'=>'request_detail.php?id='.$id],409);
    }
    $db->prepare('UPDATE procurement_requests SET crop_name=?,required_quantity=?,quantity_unit=?,preferred_min_price=?,
        preferred_max_price=?,location=?,district=?,required_date=? WHERE buyer_id=? AND request_id=?')->execute([...$params,$id]);
} else {
    $token = field('token');
    if (($_SESSION['request_tokens'][$token] ?? null)!==$buyerId) {
        $db->rollBack();
        workspaceJson(['message'=>'This form has already been used or expired. Reload to start again.'],409);
    }
    $db->prepare('INSERT INTO procurement_requests (crop_name,required_quantity,quantity_unit,preferred_min_price,
        preferred_max_price,location,district,required_date,buyer_id) VALUES (?,?,?,?,?,?,?,?,?)')->execute($params);
    $id = (int)$db->lastInsertId();
}
$db->commit();
if (!$edit) unset($_SESSION['request_tokens'][$token]);
$_SESSION['saved_request'][$id] = $edit ? 'Changes saved.' : 'Request published.';
workspaceJson(['redirect'=>'request_detail.php?id='.$id,'id'=>$id]);
