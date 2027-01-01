<?php
$workMethod = 'GET';
require __DIR__.'/../includes/workspace.php';
$order = queryRows('SELECT order_status,created_at,updated_at FROM orders WHERE order_id=? AND buyer_id=?',[$id,$buyerId])[0] ?? null;
if (!$order) workspaceJson(['message'=>'Order not found.'],404);
workspaceJson($order);
