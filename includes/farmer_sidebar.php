<?php
if (($user['role'] ?? '')!=='farmer') { http_response_code(403); exit; }
require_once __DIR__.'/farmer_routes.php';
$names = preg_split('/\s+/u',trim($user['full_name']));
$initials = mb_strtoupper(mb_substr($names[0],0,1).(count($names)>1 ? mb_substr(end($names),0,1) : ''));
$sections = [''=>'Farmer Dashboard','farms'=>'Farms','products'=>'Products','harvests'=>'Future Harvests',
    'procurement'=>'Procurement','orders'=>'Incoming Orders','plans'=>'Cultivation Plans','funding'=>'Funding'];
?>
<aside id="buyer-nav" class="farm-nav">
  <nav aria-label="Farmer workspace">
    <?php foreach ($sections as $key=>$label): ?>
      <a href="<?= h(farmRoute($key)) ?>" <?= $section===$key?'aria-current="page"':'' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="identity"><b><?= h($initials) ?></b><div><strong><?= h($user['full_name']) ?></strong><p>Farmer account</p></div></div>
</aside>
<div tabindex="-1" class="offcanvas offcanvas-start" id="buyer-drawer" aria-label="Farmer menu">
  <button aria-label="Close menu">×</button>
</div>
<div class="workspace-bar farm-bar">
  <button id="menu-open" aria-label="Open farmer menu" aria-haspopup="dialog">☰</button>
  <span>Farmer Workspace / <strong><?= h($section?$sections[$section]:'Dashboard') ?></strong></span>
  <details><summary>Notifications<b id="unread"></b></summary><div id="farm-alerts">Checking notifications…</div></details>
  <details><summary>Profile</summary><div><?= h($user['full_name']) ?><p>Farmer account</p></div></details>
  <form action="logout.php" method="post">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <button>Log out</button>
  </form>
</div>
