<?php
$r=$row;
if ($section==='orders'): ?>
  <div class="row g-4 align-items-start">
    <div class="col-12 col-lg-8"><section class="box">
      <div class="actions split"><h2>Order items</h2><?= farmPill($r['order_status']) ?></div>
      <?php foreach ($r['items'] as $line): ?>
        <div class="line actions split"><div><strong><?= h($line['product_name_snapshot']) ?></strong>
          <p><?= h($line['farm_name']) ?> · <?= h($line['district']) ?></p>
          <p><?= (float)$line['quantity'] ?> <?= h($line['unit']) ?> × <?= farmMoney($line['unit_price']) ?></p></div>
          <strong><?= farmMoney($line['line_total']) ?></strong>
        </div>
      <?php endforeach; ?>
      <div class="line actions split"><h2>Order total</h2><strong><?= farmMoney($r['total_amount']) ?></strong></div>
      <?php if ($r['buyer_note']): ?><p>Buyer note · <?= h($r['buyer_note']) ?></p><?php endif; ?>
    </section></div>
    <div class="col-12 col-lg-4"><section class="box">
      <h2>Status history</h2><div class="timeline"><strong>Order placed</strong><p><?= h($r['created_at']) ?></p>
        <?php if ($r['updated_at']!==$r['created_at']): ?><strong>Last order update</strong><p><?= h($r['updated_at']) ?></p><?php endif; ?>
      </div>
      <div class="actions"><?php foreach (ORDER_STEPS[$r['order_status']] ?? [] as $next=>$label) farmButton($next,$label,in_array($next,['cancelled','rejected'],true)); ?></div>
    </section></div>
  </div>
<?php elseif ($section==='procurement'):
    $unit=$r['quantity_unit'];
    $min=$r['preferred_min_price'];
    $max=$r['preferred_max_price'];
    $range=$min!==null ? farmMoney($min).($max!==null?' – '.farmMoney($max):' minimum') : ($max!==null?'Up to '.farmMoney($max):'Not specified'); ?>
  <section class="box">
    <div class="actions"><h2>Buyer request</h2><?= farmPill($r['request_status']) ?></div>
    <?php farmSummary(['Quantity'=>(float)$r['required_quantity'].' '.$unit,'Preferred price'=>$range,'District'=>$r['district'],'Required date'=>$r['required_date']]); ?>
  </section>
  <?php if ($offer): ?>
    <section class="box"><div class="actions"><h2>Your offer</h2><?= farmPill($offer['offer_status']) ?></div>
      <p><?= (float)$offer['offered_quantity'] ?> <?= h($unit) ?> · <?= farmMoney($offer['offered_price']) ?>/<?= h($unit) ?></p>
      <p><?= nl2br(h($offer['comments'])) ?></p>
    </section>
  <?php endif;
    if ($r['request_status']==='open' && (!$offer || $offer['offer_status']==='pending')) require __DIR__.'/farmer_editor.php';
    else echo '<p class="info">This request or offer is no longer open for changes.</p>';
else:
    $farm=farmChoices('farm_id')[$r['farm_id']] ?? '';
    $plan=$section==='plans';
    $status=$plan?$r['plan_status']:$r['proposal_status']; ?>
  <section class="box">
    <div class="actions"><h2><?= h($farm) ?></h2><?= farmPill($status) ?></div>
    <?php if ($plan):
        farmSummary(['Planting date'=>$r['planting_date'],'Expected harvest'=>$r['expected_harvest_date'],
            'Area'=>(float)$r['land_area'].' '.$r['land_area_unit'],'Estimated yield'=>(float)$r['expected_yield'].' '.$r['yield_unit'],
            'Expected price'=>farmMoney($r['expected_selling_price']).'/'.$r['yield_unit'],'Estimated expenses'=>farmMoney($r['total_estimated_expenses'])]);
      else:
        farmSummary(['Summary'=>$r['project_description'],'Purpose'=>$r['funding_purpose'],'Target'=>farmMoney($r['requested_amount']),
            'Estimated cost'=>farmMoney($r['estimated_cost']),'Duration'=>$r['expected_duration_months'].' months','Terms'=>$r['proposed_terms']]);
      endif; ?>
    <div class="line actions">
      <?php if ($status==='draft' || ($plan && $status==='active')): ?>
        <a class="button outline" href="<?= h(farmRoute($section,1)) ?>?id=<?= $id ?>">Edit</a>
      <?php endif;
      if ($plan && in_array($status,['draft','active'],true)) {
          $status==='draft'?farmButton('active','Activate plan'):farmButton('completed','Mark completed');
          farmButton('cancelled','Cancel plan',true);
      } elseif (!$plan && in_array($status,['draft','pending_review'],true)) farmButton('withdraw','Withdraw proposal',true); ?>
    </div>
  </section>
  <?php if (!$plan):
      $interest=farmQuery("SELECT a.offered_amount,a.submitted_at,a.offer_status FROM funding_offers a
          JOIN funding_proposals p ON p.proposal_id=a.proposal_id WHERE p.farmer_id=? AND p.proposal_id=? ORDER BY a.submitted_at DESC",[$farmer,$id])->fetchAll(); ?>
    <section class="box"><h2>Illustrative expressions of interest</h2>
      <?php if (!$interest): ?><p>No expressions of interest yet.</p><?php endif; ?>
      <?php foreach ($interest as $entry): ?>
        <div class="actions line"><?= h($entry['submitted_at']) ?> · <?= farmMoney($entry['offered_amount']) ?> <?= farmPill($entry['offer_status']) ?></div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
<?php endif; ?>
