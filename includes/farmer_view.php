<?php
require_once __DIR__.'/farmer_fields.php';
function farmPill(string $status): string
{
    $warning=in_array($status,['pending','pending_review','processing'],true);
    return '<span class="state'.($warning?' pending':'').'">'.($warning?'◷ ':'● ').h(ucfirst(str_replace('_',' ',$status))).'</span>';
}
function farmMoney($value): string
{
    return 'LKR '.number_format((float)$value,2);
}
function farmButton(string $action,string $label,bool $danger=false): void { ?>
    <button type="button" class="button <?= $danger?'outline danger':'' ?>" data-decision="<?= h($action) ?>"><?= h($label) ?></button>
<?php }
function farmSummary(array $values): void { ?>
  <dl><?php foreach ($values as $label=>$v): ?>
    <dt><?= h($label) ?></dt><dd><?= h((string)$v) ?></dd>
  <?php endforeach; ?></dl>
<?php }
$heading=match($mode) {
    'form'=>$id?'Edit '.(['farms'=>'farm','products'=>'product','harvests'=>'harvest','plans'=>'cultivation plan','funding'=>'proposal'][$section]):$createLabel,
    'detail'=>match($section) {
        'orders'=>'Order #'.$row['order_number'],'procurement'=>$row['crop_name'].' request',default=>$row['crop_name']
    },
    default=>$moduleTitle
};
$saveUrl='api/'.farmRoute($section,3);
$notice=$_SESSION['farm_notice'] ?? '';
unset($_SESSION['farm_notice']);
$tab=($section==='procurement' && ($_GET['tab'] ?? '')==='offers')?'offers':'';
$notifications=farmQuery('SELECT title,message,SUM(is_read=0) OVER () AS unread FROM notifications WHERE user_id=? ORDER BY notification_id DESC LIMIT 10',[$farmer])->fetchAll();
?>
<main id="main" class="work farm-module" data-section="<?= h($section) ?>" data-owner="<?= $farmer ?>"
      data-mode="<?= h($mode) ?>" data-save="<?= h($saveUrl) ?>" data-list="<?= h(farmRoute($section)) ?>"
      data-id="<?= $id ?>" data-version="<?= h(farmVersion([$row,$offer])) ?>">
  <div class="actions split">
    <h1><?= h($heading) ?></h1>
    <?php if ($mode==='list' && $createLabel): ?>
      <a class="button" href="<?= h(farmRoute($section,1)) ?>">+ <?= h($createLabel) ?></a>
    <?php elseif ($mode!=='list'): ?>
      <a class="return-list" href="<?= h(farmRoute($section)) ?>">← Back to <?= h($moduleTitle) ?></a>
    <?php endif; ?>
  </div>
  <?php if ($section==='funding'): ?>
    <p class="coordination">ⓘ Funding records and expressions of interest are illustrative for coordination only. No payments, bank transfers, investment execution, or guaranteed returns occur on AgroLink.</p>
  <?php elseif ($section==='harvests'): ?>
    <p class="info">These are upcoming harvest estimates for planning only. They are not available for purchase or reservation.</p>
  <?php endif; ?>
  <p role="status" id="farm-note" tabindex="-1" aria-live="polite" <?= $notice?'':'hidden' ?>><?= h($notice) ?></p>
  <?php if ($mode==='list'): ?>
    <?php if ($section==='procurement'): ?>
      <nav class="actions tabs"><a href="farmer_procurement.php?status=open" <?= !$tab?'aria-current="page"':'' ?>>Open buyer requests</a>
        <a href="farmer_procurement.php?tab=offers" <?= $tab?'aria-current="page"':'' ?>>My submitted offers</a></nav>
    <?php endif; ?>
    <form class="tools box" id="farm-filters">
      <label>Search<input name="q" type="search" maxlength="150" placeholder="<?= $section==='orders'?'Order number or crop':($section==='farms'?'Farm name':'Crop name') ?>"></label>
      <?php
      if ($statuses) {
          $choices=[''=>'All statuses']+array_combine($statuses,array_map(fn($s)=>ucfirst(str_replace('_',' ',$s)),$statuses));
          if ($section==='orders') $choices['active']='Active orders';
          if ($section==='harvests') $choices['upcoming']='Upcoming';
          picker('status','Status',$choices);
      }
      if (in_array($section,['products','plans','funding','harvests'],true)) picker('farm_id','Farm',[''=>'All farms']+farmChoices('farm_id'));
      if ($section==='products') {
          picker('category_id','Category',[''=>'All categories']+farmChoices('category_id'));
          picker('sort','Sort',[''=>'Newest','price'=>'Lowest price']);
      }
      if (in_array($section,['procurement','harvests'],true)) {
          picker('district','District',[''=>'All districts']+farmChoices('district'));
          picker('sort','Sort',[''=>'Soonest first','newest'=>'Newest']);
      } ?>
      <button type="reset">Clear filters</button>
    </form>
    <div class="actions"><strong id="farm-count" role="status"></strong><div id="chips" class="actions"></div></div>
    <section id="farm-results" aria-label="<?= h($moduleTitle) ?>"></section>
    <nav id="pages" class="actions" aria-label="Results pages"></nav>
  <?php elseif ($mode==='form'): require __DIR__.'/farmer_editor.php';
    else: require __DIR__.'/farmer_detail.php'; endif; ?>
  <dialog role="dialog" id="farm-confirm" aria-labelledby="confirmation-title">
    <h2 id="confirmation-title"></h2><p></p>
    <div class="actions"><button class="button outline" type="button" autofocus>Go back</button><button class="button" id="proceed">Confirm</button></div>
  </dialog>
  <template id="farm-notices" data-unread="<?= (int)($notifications[0]['unread'] ?? 0) ?>">
    <?php if (!$notifications): ?>No notifications yet.<?php endif; ?>
    <?php foreach ($notifications as $n): ?><strong><?= h($n['title']) ?></strong><p><?= h($n['message']) ?></p><?php endforeach; ?>
  </template>
</main>
