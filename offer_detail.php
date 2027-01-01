<?php
require __DIR__.'/includes/workspace.php';
require __DIR__.'/includes/work_ui.php';
$o = queryRows(OFFER_SQL.' AND o.offer_id=?',[$buyerId,$id])[0] ?? null;
if (!$o) unavailable();
$parent = (int)$o['request_id'];
$r = ownedRequest($parent);
if (!$r) unavailable();
$back = 'request_offers.php?request_id='.$parent;
$details = 'request_detail.php?id='.$parent;
$title = 'Offer #'.$id;
$reason = match(true) {
    $o['offer_status']!=='pending' => 'This offer has been '.$o['offer_status'].'.',
    (bool)$r['decided'] => 'Another offer was accepted for this request.',
    $r['request_status']!=='open' => 'This request is no longer open.',
    default => ''
};
workStart('request',$title,[$requestPath,[$r['crop_name'].' request',$details],['Offers',$back]]);
?>
<h1><?= h($title) ?></h1>
<p id="feedback" role="status" hidden></p>
<div id="decision-state">
  <div class="pair">
    <?php requestSummary($r,'Your request'); ?>
    <section class="box">
      <div class="actions"><h2>Farmer’s offer</h2><?= pill($o['offer_status']) ?></div>
      <dl>
        <dt>Farmer</dt><dd><?= h($o['full_name']) ?> <?= $o['district']?'· '.h($o['district']):'' ?></dd>
        <dt>Quantity</dt><dd><?= (float)$o['offered_quantity'] ?> <?= h($o['quantity_unit']) ?></dd>
        <dt>Unit price</dt><dd><?= money($o['offered_price']) ?> / <?= h($o['quantity_unit']) ?></dd>
        <dt>Indicative total</dt><dd><?= money($o['amount']) ?></dd>
        <dt>Submitted</dt><dd><?= h($o['created_at']) ?></dd>
      </dl>
    </section>
  </div>
  <section class="box"><h2>Comments</h2><p><?= nl2br(h($o['comments'] ?? 'No comments provided.')) ?></p></section>
  <div class="actions">
    <?php decisionButton('accept','Accept offer','Accepting this offer selects it for your request and locks other offers from being accepted. It does not automatically create an order or collect payment.',$parent,$id,$reason!=='');
    decisionButton('reject','Reject offer','Rejecting affects only this offer. Your request remains open for other submitted offers.',$parent,$id,$reason!==''); ?>
    <p><?= h($reason) ?></p>
  </div>
</div>
<div class="actions split"><a class="list-back" href="<?= h($back) ?>">← Back to received offers</a><a href="<?= h($details) ?>">View request</a></div>
<?php workEnd(); ?>
