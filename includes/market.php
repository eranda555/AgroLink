<?php
$total = $initial['total'] ?? 0;
$page = $initial['page'] ?? 1;
$pages = $initial['pages'] ?? 1;
$sorts = ['featured' => 'Featured', 'newest' => 'Newest', 'asc' => 'Price: Low to High', 'desc' => 'Price: High to Low'];
?>
<section id="market" class="section" aria-labelledby="products">
  <div class="toolbar">
    <div>
      <h2 id="products">Available products</h2>
      <p id="matches" aria-live="polite"><?php if ($initial): ?>Showing <?= $pages > 1 ? count($initial['products']) . ' of ' : '' ?><?= $total ?> <?= $total === 1 ? 'product' : 'products' ?><?php endif; ?></p>
    </div>
    <form id="filters" action="#market" role="search" aria-label="Filter products">
      <input type="search" name="q" value="<?= h($search) ?>" maxlength="150" aria-label="Search produce" placeholder="Search produce">
      <select name="district" aria-label="Filter by district">
        <option value="">All districts</option>
        <?php foreach ($initial['districts'] ?? [] as $area): ?>
          <option <?= $district === $area ? 'selected' : '' ?>><?= h($area) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sort" aria-label="Sort products">
        <?php foreach ($sorts as $value => $label): ?>
          <option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="fallback button">Apply</button>
    </form>
  </div>
  <div id="error" role="alert" <?= $initial ? 'hidden' : '' ?>>
    <span><?= h($message ?? 'Could not load products. Please try again.') ?></span>
    <a class="button outline" id="retry" href="index.php#market">Retry</a>
  </div>
  <div class="grid" id="grid">
    <?php foreach ($initial['products'] ?? [] as $product) productCard($product); ?>
  </div>
  <div id="empty" <?= $initial && !$total ? '' : 'hidden' ?>>
    <p>No produce matches these filters. Try another crop or district.</p>
    <a class="button outline" href="index.php#market" id="clear">Clear all filters</a>
  </div>
  <nav id="pagination" data-page="<?= $page ?>" aria-label="Product pages" <?= $pages < 2 ? 'hidden' : '' ?>>
    <a id="previous" href="?<?= h(http_build_query(['q'=>$search,'district'=>$district,'sort'=>$sort,'page'=>$page-1])) ?>#market" <?= $page <= 1 ? 'hidden' : '' ?>>← Previous</a>
    <span id="page">Page <?= $page ?> of <?= $pages ?></span>
    <a id="next" href="?<?= h(http_build_query(['q'=>$search,'district'=>$district,'sort'=>$sort,'page'=>$page+1])) ?>#market" <?= $page >= $pages ? 'hidden' : '' ?>>Next →</a>
  </nav>
</section>
<template id="card">
  <?php productCard(['name'=>'', 'farm'=>'', 'district'=>'', 'price'=>0, 'quantity'=>0,
                     'image_path'=>'assets/farm.jpg', 'unit'=>'', 'description'=>'']); ?>
</template>
<dialog id="product-dialog" aria-labelledby="product-title">
  <form method="dialog"><button aria-label="Close product details">×</button></form>
  <img alt="">
  <h2 id="product-title"></h2>
  <p class="origin"></p><p class="summary"></p><p class="description"></p>
  <form method="dialog"><button class="button">Back to marketplace</button></form>
</dialog>
