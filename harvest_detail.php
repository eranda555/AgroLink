<?php
require __DIR__.'/includes/workspace.php';
$lot = queryRows(HARVEST_SQL.' AND l.harvest_id=?',[workToday(),$id])[0] ?? null;
if (!$lot) unavailable('harvest');
workStart('harvest',$lot['crop_name'],[['Future Harvests','future_harvests.php']]);
?>
<section class="box pair">
  <img class="produce" src="<?= h(cropImage($lot['crop_name'])) ?>" alt="Illustrative farm produce">
  <div>
    <?= pill($lot['status']) ?>
    <h1><?= h($lot['crop_name']) ?></h1>
    <p><?= h($lot['farm_name']) ?> · <?= h($lot['district']) ?></p>
    <dl>
      <dt>Estimated harvest</dt><dd><?= h($lot['expected_harvest_date']) ?></dd>
      <dt>Estimated quantity</dt><dd><?= (float)$lot['estimated_quantity'] ?> <?= h($lot['quantity_unit']) ?></dd>
      <dt>Indicative price</dt><dd><?= $lot['indicative_price']===null?'Not provided':money($lot['indicative_price']).' / '.h($lot['quantity_unit']).' est.' ?></dd>
    </dl>
    <p class="estimate">These figures are farmer projections for planning visibility and may change before harvest.</p>
  </div>
</section>
<a class="list-back" href="future_harvests.php">← Back to Future Harvests</a>
<?php workEnd(); ?>
