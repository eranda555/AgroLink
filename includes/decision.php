<?php
$workMethod = 'POST';
require __DIR__.'/workspace.php';
$requestId = positiveId($_POST['request_id'] ?? null);
$offerId = positiveId($_POST['offer_id'] ?? null);
if (!in_array($decision,['close','accept','reject'],true)) workspaceJson(['message'=>'Choose a valid action.'],422);

// Every decision locks the same parent first, including decisions on different offers.
$db->beginTransaction();
$parent = queryRows('SELECT request_status FROM procurement_requests WHERE request_id=? AND buyer_id=? FOR UPDATE',
    [$requestId,$buyerId])[0] ?? null;
$offers = $parent ? queryRows('SELECT o.offer_id,o.offer_status FROM procurement_offers o
    JOIN procurement_requests r ON r.request_id=o.request_id WHERE o.request_id=? AND r.buyer_id=? FOR UPDATE',
    [$requestId,$buyerId]) : [];
$states = array_column($offers,'offer_status','offer_id');
if (!$parent || ($decision!=='close' && !isset($states[$offerId]))) {
    $db->rollBack();
    workspaceJson(['message'=>'Request or offer not found.'],404);
}
if ($parent['request_status']!=='open' || in_array('accepted',$states,true)
    || ($decision!=='close' && $states[$offerId]!=='pending')) {
    $db->rollBack();
    workspaceJson(['message'=>'This request or offer has already changed. Review its current status.'],409);
}
if ($decision!=='close') {
    $status = $decision==='accept' ? 'accepted' : 'rejected';
    $db->prepare('UPDATE procurement_offers o JOIN procurement_requests r ON r.request_id=o.request_id
        SET o.offer_status=? WHERE o.offer_id=? AND o.request_id=? AND r.buyer_id=?')
        ->execute([$status,$offerId,$requestId,$buyerId]);
}
if ($decision!=='reject') {
    $db->prepare("UPDATE procurement_requests SET request_status='closed' WHERE request_id=? AND buyer_id=?")
        ->execute([$requestId,$buyerId]);
}
$db->commit();
workspaceJson(['message'=>$decision==='close' ? 'Request closed.' : 'Offer '.$status.'.']);
