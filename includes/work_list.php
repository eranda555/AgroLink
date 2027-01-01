<?php
$workMethod = 'GET';
require __DIR__.'/workspace.php';
try {
    $q = filterText($_GET,'q',150);
    $district = filterText($_GET,'district',100);
    $status = filterText($_GET,'status',30);
} catch (InvalidArgumentException $e) {
    workspaceJson(['message'=>'Please check your filters.'],422);
}
$search = '%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
if ($list==='future_harvests') {
    $sql = HARVEST_SQL;
    $params = [workToday()];
    if ($district!=='') {
        $sql .= ' AND COALESCE(l.district,f.district)=?';
        $params[] = $district;
    }
    $fields = ['l.crop_name','f.farm_name'];
    $sort = ($_GET['sort'] ?? '')==='latest' ? 'DESC' : 'ASC';
    $order = "l.expected_harvest_date $sort,l.harvest_id";
} elseif ($list==='requests') {
    $sql = "SELECT r.request_id,r.crop_name,r.required_quantity,r.quantity_unit,r.required_date,r.district,r.request_status,
        (SELECT COUNT(*) FROM procurement_offers o WHERE o.request_id=r.request_id AND o.offer_status<>'withdrawn') AS offers
        FROM procurement_requests r WHERE r.buyer_id=?";
    $params = [$buyerId];
    $fields = ['r.crop_name','r.district'];
    $order = "(r.request_status='open') DESC,r.created_at DESC,r.request_id DESC";
    $column = 'r.request_status';
} else {
    $requestId = positiveId($_GET['request_id'] ?? null);
    if (!ownedRequest($requestId)) workspaceJson(['message'=>'Request not found.'],404);
    $sql = OFFER_PREVIEW_SQL.' AND o.request_id=?';
    $params = [$buyerId,$requestId];
    $column = 'o.offer_status';
    $order = ($_GET['sort'] ?? '')==='price' ? 'o.offered_price,o.offer_id' : 'o.created_at DESC,o.offer_id DESC';
}
if ($q!=='' && isset($fields)) {
    $sql .= " AND ($fields[0] LIKE ? ESCAPE '!' OR $fields[1] LIKE ? ESCAPE '!')";
    array_push($params,$search,$search);
}
if (isset($column) && $status!=='') {
    $sql .= " AND $column=?";
    $params[] = $status;
}
$total = (int)queryRows("SELECT COUNT(*) AS n FROM ($sql) filtered",$params)[0]['n'];
$size = $list==='future_harvests' ? 6 : 10;
$pages = max(1,(int)ceil($total/$size));
$page = min($pages,positiveId($_GET['page'] ?? null) ?: 1);
$offset = ($page-1)*$size;
$items = queryRows("$sql ORDER BY $order LIMIT $size OFFSET $offset",$params);
if ($list==='future_harvests') {
    foreach ($items as &$item) $item['image'] = cropImage($item['crop_name']);
}
workspaceJson(compact('items','total','page','pages','size'));
