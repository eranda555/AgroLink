<?php
require __DIR__.'/includes/workspace.php';
require __DIR__.'/includes/work_ui.php';
$r = ownedRequest($id);
if (!$r) unavailable();
$offers = queryRows(OFFER_SQL.' AND o.request_id=? ORDER BY o.offer_id DESC LIMIT 3',[$buyerId,$id]);
workStart('request',$r['crop_name'].' request',[$requestPath]);
?>
<p id="feedback" role="status" <?= isset($_SESSION['saved_request'][$id])?'':'hidden' ?>><?= h($_SESSION['saved_request'][$id] ?? '') ?></p>
<?php unset($_SESSION['saved_request'][$id]); ?>
<div id="decision-state">
  <div class="actions split"><h1><?= h($r['crop_name']) ?> request</h1>
    <?php if ($r['request_status']==='open' && !$r['decided']): ?>
      <div class="actions"><a class="button outline" href="request_form.php?id=<?= $id ?>">Edit</a>
        <?php decisionButton('close','Close request','You will no longer be able to edit this request or accept offers.',$id); ?>
      </div>
    <?php endif; ?>
  </div>
  <?php requestSummary($r,'Request summary'); ?>
  <section class="box">
    <div class="actions split"><h2>Received offers</h2><a href="request_offers.php?request_id=<?= $id ?>">View all offers →</a></div>
    <?php if (!$offers): ?><p>No offers yet.</p><?php endif; ?>
    <?php foreach ($offers as $o): ?>
      <div class="actions line"><a href="offer_detail.php?id=<?= (int)$o['offer_id'] ?>"><?= h($o['full_name']) ?></a>
        <?= (float)$o['offered_quantity'] ?> <?= h($r['quantity_unit']) ?> · <?= money($o['offered_price']) ?>/<?= h($r['quantity_unit']) ?>
        <?= pill($o['offer_status']) ?></div>
    <?php endforeach; ?>
  </section>
</div>
<a class="list-back" href="procurement_requests.php">← Back to My Procurement Requests</a>
<?php workEnd(); ?>
