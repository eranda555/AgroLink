<?php
// Form definitions also allowlist the columns and values accepted by the save handlers.
function farmFields(string $section): array
{
    global $statuses;
    $farm=['farm_id'=>['Farm','choice']];
    $crop=['crop_name'=>['Crop','text']];
    $category=['category_id'=>['Category','choice']];
    $area=['land_area'=>['Area','area'],'land_area_unit'=>['Area unit',['acre','hectare']]];
    return match ($section) {
        'farms'=>['farm_name'=>['Farm name','text'],'district'=>['District','choice'],
            'location'=>['Location','location']]+$area+['description'=>['Description (optional)','optional']],
        'products'=>$farm+['product_name'=>['Crop name','text']]+$category+[
            'unit'=>['Unit',FARM_UNITS],'price'=>['Unit price (LKR)','price'],'available_quantity'=>['Available quantity','stock'],
            'listing_status'=>['Listing status',$statuses],'description'=>['Description (optional)','optional']],
        'harvests'=>$farm+$crop+$category+['expected_harvest_date'=>['Expected harvest date','date'],
            'estimated_quantity'=>['Estimated quantity','quantity'],'quantity_unit'=>['Unit',FARM_UNITS],
            'indicative_price'=>['Indicative LKR per unit (optional)','estimate'],'status'=>['Status',['published','draft','pending','closed']]],
        'procurement'=>$farm+['offered_quantity'=>['Offered quantity','quantity'],'offered_price'=>['Offered LKR per unit','price'],
            'comments'=>['Comments (optional)','optional']],
        'plans'=>$farm+$crop+$area+['planting_date'=>['Planting date','date'],'expected_harvest_date'=>['Expected harvest date','date'],
            'expected_yield'=>['Estimated yield','quantity'],'yield_unit'=>['Yield unit',FARM_UNITS],
            'expected_selling_price'=>['Estimated LKR per unit','cost'],'plan_status'=>['Stage',$statuses]],
        'funding'=>$farm+['plan_id'=>['Linked cultivation plan','choice'],'crop_name'=>['Crop / proposal title','text'],
            'project_description'=>['Summary','long'],'funding_purpose'=>['Use of funds','long'],
            'requested_amount'=>['Target (LKR)','price'],'estimated_cost'=>['Estimated cost (LKR)','cost'],
            'expected_duration_months'=>['Duration in months','months'],'proposed_terms'=>['Illustrative coordination terms','long']]
    };
}

function numberRules(string $kind): array
{
    return match($kind) {
        'area'=>['0.01','99999999.99','0.01'],
        'months'=>['1','65535','1'],
        'quantity','stock'=>[$kind==='stock'?'0':'0.001','999999999.999','0.001'],
        default=>[$kind==='price'?'0.01':'0','9999999999.99','0.01']
    };
}

function checkedFields(string $section): array
{
    $values=[];
    foreach (farmFields($section) as $key=>[$label,$kind]) {
        $v=postText($key);
        if ($v==='' && in_array($kind,['optional','estimate'],true)) {
            $values[$key]=null;
            continue;
        }
        if ($v==='' || !mb_check_encoding($v,'UTF-8')) farmFail("Enter $label.",422,$key);
        if (is_array($kind)) {
            if (!in_array($v,$kind,true)) farmFail('Choose a listed option.',422,$key);
        } elseif ($kind==='choice') {
            if (!isset(farmChoices($key)[$v])) farmFail('Choose an available option.',422,$key);
        } elseif ($kind==='date') {
            if (!preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D',$v) || !checkdate((int)substr($v,5,2),(int)substr($v,8),(int)substr($v,0,4))) farmFail('Enter a valid date.',422,$key);
        } elseif (in_array($kind,['text','location','optional','long'],true)) {
            $limit=match($kind){'text'=>150,'location'=>255,default=>4000};
            if (mb_strlen($v)>$limit) farmFail("Use at most $limit characters.",422,$key);
            if ($section==='funding' && preg_match('/guarante|risk[\s-]*free|assured|promis\w*\s+(?:roi|return|profit)|fixed\s+(?:roi|return)|\b(?:bank|card|iban|cvv|swift|routing|account\s*(?:no|number))\b|(?:\d[\s-]*){10}/iu',$v)) {
                farmFail('Remove financial details and promises of returns.',422,$key);
            }
        } else {
            [$min,$max,$step]=numberRules($kind);
            $scale=$step==='1'?0:strlen($step)-2;
            if (!preg_match('/^\d{1,10}(?:\.\d{1,3})?$/D',$v) || strlen(explode('.',$v)[1] ?? '')>$scale || $v<$min || $v>$max) {
                farmFail("Enter a value from $min to $max.",422,$key);
            }
        }
        $values[$key]=$v;
    }
    return $values;
}
