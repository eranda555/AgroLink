<?php
// Table, primary key and editable status metadata are server constants.
const FARM_TABLES = [
    'farms'=>['farms','farm_id','Farms','Add farm',[]],
    'products'=>['products','product_id','Products','Add product',['active','inactive','draft','sold_out']],
    'harvests'=>['harvest_listings','harvest_id','Future Harvests','Publish harvest',['published','draft','pending','closed','rejected']],
    'procurement'=>['procurement_requests','request_id','Procurement','',[]],
    'orders'=>['orders','order_id','Incoming Orders','',['pending','accepted','processing','ready','completed','rejected','cancelled']],
    'plans'=>['cultivation_plans','plan_id','Cultivation Plans','Create cultivation plan',['draft','active','completed','cancelled']],
    'funding'=>['funding_proposals','proposal_id','Funding','New proposal',['draft','pending_review','approved','published','closed','rejected']]
];
const FARM_DISTRICTS=['Ampara','Anuradhapura','Badulla','Batticaloa','Colombo','Galle','Gampaha','Hambantota',
    'Jaffna','Kalutara','Kandy','Kegalle','Kilinochchi','Kurunegala','Mannar','Matale','Matara','Monaragala',
    'Mullaitivu','Nuwara Eliya','Polonnaruwa','Puttalam','Ratnapura','Trincomalee','Vavuniya'];
const FARM_UNITS=['kg','g','tonne','piece','bunch','crate','bag'];
const ORDER_STEPS=[
    'pending'=>['accepted'=>'Confirm order','rejected'=>'Decline order'],
    'accepted'=>['processing'=>'Start processing','cancelled'=>'Cancel order'],
    'processing'=>['ready'=>'Mark ready','cancelled'=>'Cancel order'],
    'ready'=>['completed'=>'Mark completed','cancelled'=>'Cancel order']
];
[$table,$pk,$moduleTitle,$createLabel,$statuses]=FARM_TABLES[$section];

function ownOffer(int $id,bool $lock=false): array
{
    global $farmer;
    return farmQuery("SELECT * FROM procurement_offers WHERE request_id=? AND farmer_id=?
        ORDER BY (offer_status='accepted') DESC,(offer_status='pending') DESC,offer_id DESC LIMIT 1".($lock?' FOR UPDATE':''),
        [$id,$farmer])->fetch() ?: [];
}

function farmRecord(int $id,bool $lock=false): array
{
    global $farmer,$section,$table,$pk;
    $suffix=$lock?' FOR UPDATE':'';
    if ($section==='procurement') {
        $r=farmQuery("SELECT request_id,crop_name,required_quantity,quantity_unit,preferred_min_price,preferred_max_price,
            required_date,district,request_status,updated_at FROM procurement_requests WHERE request_id=?".$suffix,[$id])->fetch();
        if (!$r || ($r['request_status']!=='open' && !ownOffer($id,$lock) && !$lock)) return [];
        return $r;
    }
    $r=farmQuery("SELECT * FROM $table WHERE $pk=? AND farmer_id=?".$suffix,[$id,$farmer])->fetch();
    if (!$r) return [];
    if ($section==='orders') {
        $items=farmQuery("SELECT i.product_id,i.quantity,i.product_name_snapshot,i.unit,i.unit_price,i.line_total,f.farm_name,f.district
            FROM order_items i JOIN products p ON p.product_id=i.product_id AND p.farmer_id=?
            JOIN farms f ON f.farm_id=p.farm_id AND f.farmer_id=p.farmer_id
            WHERE i.order_id=? ORDER BY i.product_id".$suffix,[$farmer,$id])->fetchAll();
        if (!$items || count($items)!==(int)farmQuery('SELECT COUNT(*) FROM order_items WHERE order_id=?',[$id])->fetchColumn()) return [];
        $r['items']=$items;
    }
    if ($section==='funding') {
        $r['farm_id']=farmQuery('SELECT farm_id FROM cultivation_plans WHERE plan_id=? AND farmer_id=?',[$r['plan_id'],$farmer])->fetchColumn();
        if (!$r['farm_id']) return [];
    }
    return $r;
}

function farmChoices(string $key): array
{
    global $farmer;
    return match($key) {
        'farm_id'=>farmQuery('SELECT farm_id,farm_name FROM farms WHERE farmer_id=? ORDER BY farm_name',[$farmer])->fetchAll(PDO::FETCH_KEY_PAIR),
        'category_id'=>farmQuery("SELECT category_id,category_name FROM categories WHERE status='active' ORDER BY category_name")->fetchAll(PDO::FETCH_KEY_PAIR),
        'plan_id'=>farmQuery("SELECT c.plan_id,CONCAT(c.crop_name,' · ',f.farm_name,' #',c.plan_id) FROM cultivation_plans c
            JOIN farms f ON f.farm_id=c.farm_id AND f.farmer_id=c.farmer_id WHERE c.farmer_id=? AND c.plan_status<>'cancelled'",[$farmer])->fetchAll(PDO::FETCH_KEY_PAIR),
        'district'=>array_combine(FARM_DISTRICTS,FARM_DISTRICTS)
    };
}
