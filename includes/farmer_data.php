<?php
declare(strict_types=1);

function farmerDashboard(PDO $db, int $farmer): array
{
    $rows = static function(string $sql,array $values) use ($db): array {
        $stmt = $db->prepare($sql);
        $stmt->execute($values);
        return $stmt->fetchAll();
    };
    $section = is_string($_GET['section'] ?? null) ? $_GET['section'] : '';
    $status = $_GET['status'] ?? '';
    $id = filter_var($_GET['id'] ?? '',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>4294967295]]);
    $today = (new DateTimeImmutable('now',new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
    $farm = ' JOIN farms f ON f.farm_id=x.farm_id AND f.farmer_id=x.farmer_id WHERE f.farmer_id=?';
    $products = ' FROM products x'.$farm;
    $active = " AND x.listing_status='active' AND x.approval_status='approved' AND x.available_quantity>0";
    $harvests = ' FROM harvest_listings x'.$farm;
    $upcoming = " AND x.status='published' AND x.expected_harvest_date>=?";
    $plans = ' FROM cultivation_plans x'.$farm;
    $funding = ' FROM funding_proposals x JOIN cultivation_plans c ON c.plan_id=x.plan_id AND c.farmer_id=x.farmer_id
        JOIN farms f ON f.farm_id=c.farm_id AND f.farmer_id=c.farmer_id WHERE f.farmer_id=?';
    $orders = ' FROM orders o WHERE o.farmer_id=? AND EXISTS (
        SELECT 1 FROM order_items i JOIN products p ON p.product_id=i.product_id AND p.farmer_id=o.farmer_id
        JOIN farms f ON f.farm_id=p.farm_id AND f.farmer_id=p.farmer_id WHERE i.order_id=o.order_id)';
    $current = " AND o.order_status IN ('pending','accepted','processing','ready')";
    // Open demand is visible to every farmer. Do not expose buyer contact information.
    $requests = " FROM procurement_requests r JOIN users u ON u.user_id=r.buyer_id
        WHERE r.request_status='open' AND u.account_status='active' AND u.role='buyer'";
    $counts = $rows("SELECT
        (SELECT COUNT(*) $products) AS totalProducts,
        (SELECT COUNT(*) $products $active) AS products,
        (SELECT COUNT(*) $harvests $upcoming) AS harvests,
        (SELECT COUNT(*) $orders $current) AS orders,
        (SELECT COUNT(*) $orders AND o.order_status='pending') AS pending,
        (SELECT COUNT(*) $plans AND x.plan_status='active') AS plans,
        (SELECT COUNT(*) $funding) AS funding,
        (SELECT COUNT(*) $requests) AS procurement",
        [$farmer,$farmer,$farmer,$today,$farmer,$farmer,$farmer,$farmer])[0];

    // Limit orders before joining lines so multi-product orders are never split.
    $filter = '';
    $args = [$farmer];
    if ($section==='orders') {
        $filter = match ($status) {
            'pending'=>" AND o.order_status='pending'", 'active'=>$current, default=>''
        };
        if ($id) {
            $filter = ' AND o.order_id=?';
            $args[] = $id;
        }
    }
    $limit = $section==='orders' ? '' : ' LIMIT 5';
    $lines = $rows("SELECT d.order_id,d.order_number,d.order_status,d.total_amount,d.buyer_note,
        COALESCE(NULLIF(b.business_name,''),u.full_name) AS buyer,f.farm_name,f.district,
        i.product_name_snapshot AS crop,i.quantity,i.unit,p.available_quantity
        FROM (SELECT o.order_id,o.farmer_id,o.buyer_id,o.order_number,o.order_status,o.total_amount,o.buyer_note,o.created_at
        $orders $filter ORDER BY o.created_at DESC,o.order_id DESC $limit) d
        JOIN users u ON u.user_id=d.buyer_id LEFT JOIN buyer_profiles b ON b.user_id=u.user_id
        JOIN order_items i ON i.order_id=d.order_id
        JOIN products p ON p.product_id=i.product_id AND p.farmer_id=d.farmer_id
        JOIN farms f ON f.farm_id=p.farm_id AND f.farmer_id=p.farmer_id
        ORDER BY d.created_at DESC,d.order_id DESC,i.order_item_id",$args);
    $grouped = [];
    foreach ($lines as $line) {
        $key = $line['order_id'];
        $grouped[$key] ??= ['id'=>$key,'number'=>$line['order_number'],'status'=>$line['order_status'],
            'total'=>$line['total_amount'],'buyer'=>$line['buyer'],'note'=>$line['buyer_note']];
        $grouped[$key]['items'][] = array_intersect_key($line,array_flip(['farm_name','district','crop','quantity','unit','available_quantity']));
    }
    $orders = array_values($grouped);
    $detail = $section==='funding' && $id;
    $proposals = $rows("SELECT x.proposal_id AS id,x.crop_name,x.proposal_status AS status,
        x.requested_amount,f.farm_name,f.district".($detail?',x.project_description,x.funding_purpose':'').$funding
        .($detail?' AND x.proposal_id=?':'').' ORDER BY x.created_at DESC,x.proposal_id DESC'
        .($section==='funding'?'':' LIMIT 5'),$detail?[$farmer,$id]:[$farmer]);
    $notifications = $rows('SELECT title,message,is_read,SUM(is_read=0) OVER () AS unread FROM notifications
        WHERE user_id=? ORDER BY created_at DESC,notification_id DESC LIMIT 10',[$farmer]);
    $records = match ($section) {
        'farms'=>$rows('SELECT farm_name AS title,district,land_area AS qty,land_area_unit AS unit FROM farms WHERE farmer_id=? ORDER BY farm_name',[$farmer]),
        'products'=>$rows("SELECT x.product_id,x.product_name AS title,x.price,x.available_quantity AS qty,x.unit,
            x.listing_status AS status,x.approval_status,f.farm_name,f.district $products".($status==='active'?$active:'').' ORDER BY x.product_id DESC',[$farmer]),
        'harvests'=>$rows("SELECT x.crop_name AS title,x.status,x.expected_harvest_date AS due,x.estimated_quantity AS qty,
            x.quantity_unit AS unit,x.indicative_price AS price,f.farm_name,f.district $harvests"
            .($status==='upcoming'?$upcoming:'').' ORDER BY x.expected_harvest_date',$status==='upcoming'?[$farmer,$today]:[$farmer]),
        'plans'=>$rows("SELECT x.crop_name AS title,x.plan_status AS status,x.expected_harvest_date AS due,
            x.expected_yield AS qty,x.yield_unit AS unit,f.farm_name,f.district $plans"
            .($status==='active'?" AND x.plan_status='active'":'').' ORDER BY x.plan_id DESC',[$farmer]),
        'procurement'=>$rows("SELECT r.crop_name AS title,r.required_quantity AS qty,r.quantity_unit AS unit,
            r.required_date AS due,r.district,r.request_status AS status $requests ORDER BY r.required_date",[]),
        default=>[]
    };
    return compact('counts','orders','proposals','notifications','records');
}
