<?php
require __DIR__.'/includes/workspace.php';
require __DIR__.'/includes/work_ui.php';
$id = positiveId($_GET['request_id'] ?? null);
$r = ownedRequest($id);
if (!$r) unavailable();
$back = 'request_detail.php?id='.$id;
workStart('request','Received offers',[$requestPath,[$r['crop_name'].' request',$back]]);
?>
<div class="actions split"><h1>Received offers</h1><a href="<?= h($back) ?>">← Back to request</a></div>
<?php requestSummary($r,'Request summary'); ?>
<p class="info">ⓘ <?= $r['decided']?'An offer has already been accepted.':($r['request_status']==='open'?'Only one offer can be accepted for this request.':'This request is no longer open.') ?></p>
<?php workList('offers',$id); workEnd(); ?>
