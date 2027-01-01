<?php
function picker(string $name,string $label,array $options,string $selected='',bool $required=false): void { ?>
  <div class="pick"><label for="<?= h($name) ?>"><?= h($label) ?></label>
    <select name="<?= h($name) ?>" id="<?= h($name) ?>" <?= $required ? 'required' : '' ?>>
      <?php foreach ($options as $key=>$text): ?>
        <option value="<?= h((string)$key) ?>" <?= (string)$key===$selected?'selected':'' ?>><?= h($text) ?></option>
      <?php endforeach; ?>
    </select>
    <small></small>
  </div>
<?php }

function workList(string $list,int $parent=0): void {
    $harvest = $list==='future_harvests';
    $offers = $list==='offers';
    $statuses = $offers ? ['pending','accepted','rejected','withdrawn'] : ['open','closed','fulfilled','cancelled'];
?>
<section id="records" data-list="<?= h($list) ?>" data-parent="<?= $parent ?>">
  <form class="tools box">
    <?php if (!$offers): ?>
      <label>Search<input type="search" name="q" maxlength="150" placeholder="<?= $harvest?'Crop or farm':'Crop or district' ?>"></label>
    <?php endif;
    if ($harvest) {
        picker('district','District',[''=>'All districts']+array_combine(DISTRICTS,DISTRICTS));
        picker('sort','Sort',[''=>'Soonest harvest','latest'=>'Latest harvest']);
    } else {
        picker('status','Status',[''=>'All statuses']+array_combine($statuses,array_map('ucfirst',$statuses)));
        if ($offers) picker('sort','Sort',[''=>'Newest first','price'=>'Lowest price']);
    } ?>
    <button type="reset">Clear filters</button>
  </form>
  <div class="actions"><strong id="count" role="status"></strong><div id="chips" class="actions"></div></div>
  <div id="results"></div>
  <nav class="actions" id="pages" aria-label="Results pages"></nav>
</section>
<?php }

function requestSummary(array $r,string $title): void { ?>
  <section class="box">
    <div class="actions"><h2><?= h($title) ?></h2><?= pill($r['request_status']) ?></div>
    <dl>
      <dt>Crop</dt><dd><?= h($r['crop_name']) ?></dd>
      <dt>Quantity</dt><dd><?= (float)$r['required_quantity'] ?> <?= h($r['quantity_unit']) ?></dd>
      <dt>Preferred price</dt><dd><?= h(priceRange($r)) ?></dd>
      <dt>District</dt><dd><?= h($r['district'] ?? 'Not specified') ?></dd>
      <dt>Required date</dt><dd><?= h($r['required_date']) ?></dd>
    </dl>
  </section>
<?php }

function decisionButton(string $action,string $label,string $message,int $requestId,int $offerId=0,bool $disabled=false): void {
    $class = $action==='accept'?'button':'button outline danger'; ?>
  <button class="<?= $class ?>" aria-haspopup="dialog" aria-controls="<?= $action ?>" <?= $disabled?'disabled':'' ?>><?= h($label) ?></button>
  <dialog role="dialog" id="<?= $action ?>" aria-labelledby="<?= $action ?>-title">
    <h2 id="<?= $action ?>-title"><?= h($label) ?>?</h2><p><?= h($message) ?></p>
    <form method="post" action="api/<?= $offerId?'respond_offer':'close_request' ?>.php" class="actions decision">
      <input type="hidden" name="request_id" value="<?= $requestId ?>">
      <input type="hidden" name="offer_id" value="<?= $offerId ?>">
      <input type="hidden" name="action" value="<?= $action ?>">
      <button type="button" class="button outline" autofocus>Cancel</button>
      <button class="<?= $class ?>"><?= h($label) ?></button>
    </form>
  </dialog>
<?php }
