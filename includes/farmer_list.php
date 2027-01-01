<?php
$offers=($_GET['tab'] ?? '')==='offers';
$filter=is_string($_GET['status'] ?? null)?$_GET['status']:'';
$sort=$_GET['sort'] ?? '';
$args=[$farmer];
$join=' JOIN farms f ON f.farm_id=x.farm_id AND f.farmer_id=x.farmer_id';
$from=" FROM $table x";
$where=' WHERE x.farmer_id=?';
$order="x.$pk DESC";
$fields="x.$pk AS id,";
switch ($section) {
case 'farms':
    $fields.="x.farm_name,x.district,x.land_area,x.land_area_unit,
        (SELECT COUNT(*) FROM products p WHERE p.farm_id=x.farm_id AND p.farmer_id=x.farmer_id AND p.listing_status='active' AND p.approval_status='approved' AND p.available_quantity>0) AS products,
        (SELECT COUNT(*) FROM harvest_listings h WHERE h.farm_id=x.farm_id AND h.farmer_id=x.farmer_id AND h.status='published') AS harvests,
        (SELECT COUNT(*) FROM cultivation_plans c WHERE c.farm_id=x.farm_id AND c.farmer_id=x.farmer_id AND c.plan_status='active') AS plans";
    $search='x.farm_name';
    break;
case 'products':
    $from.=$join;
    $fields.='x.updated_at,x.product_name,x.image_path,x.price,x.unit,x.available_quantity,x.approval_status,x.listing_status AS status,f.farm_name,f.district';
    $search='x.product_name';
    $state='x.listing_status';
    if ($sort==='price') $order='x.price,x.product_id';
    break;
case 'harvests':
    $from.=$join;
    $fields.='x.updated_at,x.crop_name,x.estimated_quantity,x.quantity_unit,x.indicative_price,x.expected_harvest_date,x.status,f.farm_name,COALESCE(x.district,f.district) AS district';
    $search='x.crop_name';
    $state='x.status';
    if ($filter==='upcoming') {
        $where.=" AND x.status='published' AND x.expected_harvest_date>=?";
        $args[]=$today;
    }
    if ($sort!=='newest') $order='x.expected_harvest_date,x.harvest_id';
    break;
case 'procurement':
    $from.=" LEFT JOIN procurement_offers o ON o.offer_id=(SELECT a.offer_id FROM procurement_offers a
        WHERE a.request_id=x.request_id AND a.farmer_id=? ORDER BY (a.offer_status='accepted') DESC,(a.offer_status='pending') DESC,a.offer_id DESC LIMIT 1)";
    $where=$offers?' WHERE o.offer_id IS NOT NULL':" WHERE x.request_status='open'";
    $fields.='x.crop_name,x.required_quantity,x.quantity_unit,x.preferred_min_price,x.preferred_max_price,x.required_date,x.district,
        x.request_status AS status,o.offer_status,o.offered_quantity,o.offered_price';
    $search='x.crop_name';
    if ($sort!=='newest') $order='x.required_date,x.request_id';
    break;
case 'orders':
    $from.=' JOIN users u ON u.user_id=x.buyer_id LEFT JOIN buyer_profiles b ON b.user_id=u.user_id';
    $where.=' AND EXISTS(SELECT 1 FROM order_items i WHERE i.order_id=x.order_id)
        AND NOT EXISTS(SELECT 1 FROM order_items i JOIN products p ON p.product_id=i.product_id WHERE i.order_id=x.order_id AND p.farmer_id<>x.farmer_id)';
    $fields.="x.order_number,x.created_at,x.total_amount,x.order_status AS status,COALESCE(NULLIF(b.business_name,''),u.full_name) AS buyer,
        (SELECT GROUP_CONCAT(CONCAT(f.farm_name,' · ',i.product_name_snapshot,' — ',i.quantity+0,' ',i.unit) SEPARATOR ', ')
        FROM order_items i JOIN products p ON p.product_id=i.product_id JOIN farms f ON f.farm_id=p.farm_id AND f.farmer_id=p.farmer_id
        WHERE i.order_id=x.order_id AND p.farmer_id=x.farmer_id) AS items";
    $search='x.order_number';
    $state='x.order_status';
    if ($filter==='active') $where.=" AND x.order_status IN ('pending','accepted','processing','ready')";
    break;
case 'plans':
    $from.=$join;
    $fields.='x.crop_name,x.planting_date,x.expected_harvest_date,x.expected_yield,x.yield_unit,x.land_area,x.land_area_unit,x.plan_status AS status,f.farm_name,f.district';
    $state='x.plan_status';
    $search='x.crop_name';
    break;
case 'funding':
    $from.=' JOIN cultivation_plans c ON c.plan_id=x.plan_id AND c.farmer_id=x.farmer_id
        JOIN farms f ON f.farm_id=c.farm_id AND f.farmer_id=c.farmer_id';
    $fields.="x.crop_name,x.requested_amount,x.proposal_status AS status,f.farm_name,f.district,
        (SELECT COUNT(*) FROM funding_offers a WHERE a.proposal_id=x.proposal_id AND a.offer_status<>'withdrawn') AS interests";
    $state='x.proposal_status';
    $search='x.crop_name';
    break;
}
if (isset($state) && in_array($filter,$statuses,true)) {
    $where.=" AND $state=?";
    $args[]=$filter;
}
if (in_array($section,['products','harvests','plans','funding'],true) && ($farm=farmId($_GET['farm_id'] ?? null))) {
    $where.=' AND f.farm_id=?';
    $args[]=$farm;
}
if ($section==='products' && ($cat=farmId($_GET['category_id'] ?? null))) {
    $where.=' AND x.category_id=?';
    $args[]=$cat;
}
try {
    $q=filterText($_GET,'q',150);
    $district=filterText($_GET,'district',100);
} catch (InvalidArgumentException $e) { farmFail('Check the search fields.'); }
if ($district!=='' && in_array($section,['harvests','procurement'],true)) {
    $where.=$section==='harvests'?' AND COALESCE(x.district,f.district)=?':' AND x.district=?';
    $args[]=$district;
}
if ($q!=='') {
    $pattern='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
    $where.=" AND ($search LIKE ? ESCAPE '!'";
    $args[]=$pattern;
    if ($section==='orders') {
        $where.=" OR EXISTS(SELECT 1 FROM order_items i WHERE i.order_id=x.order_id AND i.product_name_snapshot LIKE ? ESCAPE '!')";
        $args[]=$pattern;
    }
    $where.=')';
}
$total=(int)farmQuery("SELECT COUNT(*) $from $where",$args)->fetchColumn();
$pages=max(1,(int)ceil($total/10));
$page=min($pages,farmId($_GET['page'] ?? null) ?: 1);
$offset=($page-1)*10;
$items=farmQuery("SELECT $fields $from $where ORDER BY $order LIMIT 10 OFFSET $offset",$args)->fetchAll();
if ($section==='products') foreach ($items as &$item) $item['image_path']=productImage($item['image_path']);
if (in_array($section,['products','harvests'],true)) {
    unset($item);
    foreach ($items as &$item) $item['version']=farmVersion([(int)$item['id'],$item['status'],$item['updated_at']]);
}
farmReply(compact('items','total','pages','page'));
