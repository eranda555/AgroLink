<?php
const FARM_ROUTES = [
    'farms' => ['farmer_farms','farm_form','','save_farm'],
    'products' => ['farmer_products','product_form','','save_product'],
    'harvests' => ['farmer_harvests','harvest_form','','save_harvest'],
    'procurement' => ['farmer_procurement','','farmer_request_detail','save_farmer_offer'],
    'orders' => ['farmer_orders','','farmer_order_detail','update_farmer_order_status'],
    'plans' => ['farmer_cultivation_plans','cultivation_plan_form','cultivation_plan_detail','save_cultivation_plan'],
    'funding' => ['farmer_funding','funding_proposal_form','funding_proposal_detail','save_funding_proposal'],
];
function farmRoute(string $key,int $index=0): string
{
    return $key==='' ? 'dashboard.php' : FARM_ROUTES[$key][$index].'.php';
}
