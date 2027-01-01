<?php
if (($user['role'] ?? '')!=='farmer') { http_response_code(403); exit; }
// Use the shared dashboard styles and offcanvas controller without the buyer cart markup.
$farmerWorkspace = $buyerWorkspace = $headerMinimal = true;
$title = 'Farmer Dashboard';
$section = is_string($_GET['section'] ?? null) && in_array($_GET['section'],
    ['farms','products','harvests','procurement','orders','plans','funding'],true) ? $_GET['section'] : '';
require_once __DIR__.'/farmer_routes.php';
if ($section) {
    $query = array_intersect_key($_GET,array_flip(['status','id']));
    header('Location: '.farmRoute($section,isset($query['id']) && FARM_ROUTES[$section][2] ? 2 : 0).'?'.http_build_query($query));
    exit;
}
require __DIR__.'/header.php';
require __DIR__.'/farmer_sidebar.php';
$cards = [
    'products'=>['Products','View active lots','active','M3 7l9-4 9 4v10l-9 4-9-4z M3 7l9 4 9-4M12 11v10'],
    'harvests'=>['Harvest listings','View upcoming','upcoming','M12 21V11M12 16Q3 17 3 7q9 0 9 9M12 12Q12 3 21 3q0 9-9 9'],
    'orders'=>['Incoming orders','View active orders','active','M5 4h14v17H5zM9 2v4h6V2zM9 11h6M9 15h4'],
    'plans'=>['Cultivation plans','View active plans','active','M3 5h18v16H3zM3 10h18M8 3v4M16 3v4M8 15l3 3 5-5'],
    'funding'=>['Funding proposals','View proposals','','M5 3h10l4 4v14H5zM14 3v5h5M9 12h6M9 16h4']
];
?>
<main id="main" class="farm-work" data-section="<?= h($section) ?>">
  <div class="farm-heading">
    <div>
      <div class="farm-row"><h1><?= h($sections[$section]) ?></h1>
        <button id="farm-refresh"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11a9 9 0 1 0-2 7M21 4v7h-7"/></svg>Refresh</button>
      </div>
      <?php if (!$section): ?><p>Manage your farms, produce listings, upcoming harvests, incoming orders, and project plans.</p>
      <?php else: ?><a href="dashboard.php">← Farmer Dashboard</a><?php endif; ?>
    </div>
    <?php if (!$section): ?>
      <div class="farm-row">
        <a class="button" href="product_form.php">+ Add product</a>
        <a class="button outline" href="harvest_form.php">Publish harvest</a>
        <a class="button outline secondary" href="cultivation_plan_form.php">Create cultivation plan</a>
      </div>
    <?php endif; ?>
  </div>
  <?php if (isset($message)): ?><p><?= h($message) ?></p><?php endif; ?>
  <div id="farm-feedback" hidden><span role="status" aria-live="polite"></span><button hidden>Retry</button></div>
  <?php if (!$section): ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-5 g-3" id="farm-kpis">
      <?php foreach ($cards as $key=>[$label,$helper,$filter,$path]): ?>
        <div class="col"><a class="farm-panel" id="kpi-<?= h($key) ?>" href="<?= h(farmRoute($key)) ?>?status=<?= h($filter) ?>">
          <div class="farm-row"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= h($path) ?>"/></svg><?= h($label) ?></div>
          <div class="farm-row"><strong>—</strong><?php if ($key==='orders'): ?><small class="state pending" hidden></small><?php endif; ?></div>
          <span><?= h($helper) ?> →</span>
        </a></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="row g-4 align-items-stretch">
    <?php foreach (['orders'=>'Incoming orders','funding'=>'Proposal statuses'] as $key=>$label):
        if ($section && $section!==$key) continue; ?>
      <div class="col-12 <?= !$section?'col-lg-6':'' ?>">
        <section class="farm-panel">
          <div class="farm-row"><h2><?= h($label) ?></h2>
            <?php if ($key==='funding'): ?><span class="state neutral">Illustrative</span><?php endif; ?>
            <a href="<?= h(farmRoute($key)) ?>">View all →</a>
          </div>
          <div id="farm-<?= h($key) ?>" class="farm-list"></div>
          <?php if ($key==='funding'): ?><p class="farm-caption">ⓘ Funding records are illustrative for coordination only; no payments or investment execution happen on AgroLink.</p><?php endif; ?>
        </section>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (!$section): ?>
    <section class="farm-panel farm-demand">
      <div><div class="farm-row"><h2>Open procurement requests</h2><span class="state" id="demand-count">—</span></div>
        <p>Browse open buyer requirements and submit offers directly from your farm.</p>
      </div>
      <a class="button" href="farmer_procurement.php?status=open">Browse open procurement requests →</a>
    </section>
  <?php endif; ?>
  <noscript>Please enable JavaScript to load your farm records.</noscript>
</main>
<?php require __DIR__.'/footer.php'; ?>
