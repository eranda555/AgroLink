<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/products.php';

$isHome = false;
$isMarketplace = true;
$title = 'Marketplace';
$user = null;
$sorts = ['featured' => 'Featured listings', 'asc' => 'Price: Low to High',
    'desc' => 'Price: High to Low', 'availability' => 'Availability: High to Low', 'newest' => 'Newest'];
$filters = marketFilters([]);
$q = $district = $sort = '';
$categories = [];
$initial = ['products' => [], 'districts' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'pageSize' => 6];
try {
    $user = currentUser();
    $db = database();
    $options = $db->prepare("SELECT category_name FROM categories WHERE status = 'active' ORDER BY category_name");
    $options->execute();
    $categories = $options->fetchAll(PDO::FETCH_COLUMN);
    $q = filterText($_GET, 'q', 150);
    $district = filterText($_GET, 'district', 100);
    $sort = filterText($_GET, 'sort', 16);
    $filters = marketFilters($_GET);
    $initial = catalogue($_GET, $db, true);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $message = $error->getMessage();
} catch (Throwable $error) {
    http_response_code(503);
    error_log('Marketplace error ' . $error->getCode());
    $message = 'Listings are temporarily unavailable.';
}
$districts = $initial['districts'] ?: ['Badulla','Kandy','Nuwara Eliya','Ratnapura','Jaffna','Kurunegala'];
if ($district !== '' && !in_array($district, $districts, true)) $districts[] = $district;
$categories = array_unique(array_merge($categories, $filters['categories']));
$total = $initial['total'];
$page = $initial['page'];
$pages = $initial['pages'];
$first = ($page - 1) * $initial['pageSize'] + 1;
$last = $first + count($initial['products']) - 1;

// The empty version is the template for subsequent live results.
function listing(array $item = []): void
{
    $price = $item ? 'LKR ' . number_format((float)$item['price'], 2) . '/' . $item['unit'] : '';
    $stock = $item ? (float)$item['quantity'] . ' ' . $item['unit'] . ' available' : '';
    ?>
    <article class="product">
      <div class="photo"><img <?php if ($item): ?>src="<?= h($item['image_path']) ?>"<?php endif; ?> alt="" width="480" height="360"></div>
      <div class="info">
        <div class="line"><h3><?= h($item['name'] ?? '') ?></h3><b><?= h($price) ?></b></div>
        <p class="origin"><?= h($item ? $item['farm'] . ' • ' . $item['district'] : '') ?></p>
        <span class="stock"><?= h($stock) ?></span>
        <button class="details" type="button" aria-haspopup="dialog" aria-label="View product <?= h($item['name'] ?? '') ?>"
          data-id="<?= (int)($item['product_id'] ?? 0) ?>" data-note="<?= h($item['description'] ?? '') ?>">View product <span aria-hidden="true">→</span></button>
      </div>
    </article>
    <?php
}
require __DIR__ . '/includes/header.php';
?>
<main class="container catalog" id="main">
  <nav aria-label="Breadcrumb"><a href="index.php">Home</a> / Marketplace</nav>
  <h1>Marketplace</h1>
  <p>Browse verified farm-gate produce across Sri Lankan districts with transparent unit pricing.</p>
  <form id="marketplace-catalog" action="marketplace.php" method="get">
    <div class="catalog-tools">
      <div class="search">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
        <input name="q" maxlength="150" aria-label="Search produce, farms, or districts" placeholder="Search produce, farms, or districts..." value="<?= h($q) ?>">
        <button type="button" id="erase" aria-label="Clear search" hidden>×</button>
      </div>
      <span id="count" aria-live="polite"><?= $total ? "Showing {$first}–{$last} of $total " . ($total === 1 ? 'listing' : 'listings') : '0 listings' ?></span>
      <button type="button" id="filter-toggle" aria-controls="facets" aria-expanded="false" data-bs-toggle="collapse" data-bs-target="#facets">Filters (0)</button>
      <label>Sort by <select name="sort">
        <?php foreach ($sorts as $key => $label): ?>
          <option value="<?= h($key) ?>" <?= $sort === $key ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
      </select></label>
    </div>
    <div id="chips"></div>
    <div class="catalog-layout">
      <aside class="collapse" id="facets" aria-label="Listing filters">
        <div class="facet-panel">
          <div class="line"><h2>Filters</h2><a href="marketplace.php" data-clear>Clear filters</a></div>
          <fieldset><legend>Category</legend>
            <?php foreach ($categories as $name): ?>
              <label><input type="checkbox" name="categories[]" value="<?= h($name) ?>" <?= in_array($name, $filters['categories'], true) ? 'checked' : '' ?>><?= h($name) ?></label>
            <?php endforeach; ?>
          </fieldset>
          <label class="district">District
            <select name="district"><option value="">All districts</option>
              <?php foreach ($districts as $name): ?>
                <option <?= $district === $name ? 'selected' : '' ?>><?= h($name) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <fieldset><legend>Price range</legend>
            <div class="prices">
              <?php foreach (['min_price' => 'Min LKR', 'max_price' => 'Max LKR'] as $key => $label): ?>
                <label><?= $label ?><input type="number" name="<?= h($key) ?>" step="0.01" inputmode="decimal" value="<?= h($filters[$key]) ?>" aria-describedby="filter-note"></label>
              <?php endforeach; ?>
            </div>
            <p id="filter-note" aria-live="polite"></p>
          </fieldset>
          <fieldset><legend>Availability</legend>
            <label><input type="radio" name="availability" value="all" <?= $filters['availability'] === 'all' ? 'checked' : '' ?>>All available lots</label>
            <label><input type="radio" name="availability" value="80" <?= $filters['availability'] === '80' ? 'checked' : '' ?>>80 kg or more</label>
          </fieldset>
          <button class="button apply">Show results</button>
        </div>
      </aside>
      <section aria-label="Produce listings">
        <div id="failure" role="alert" <?= isset($message) ? '' : 'hidden' ?>><span><?= h($message ?? '') ?></span> <button type="button">Retry</button></div>
        <div id="lots"><?php foreach ($initial['products'] as $item) listing($item); ?></div>
        <div id="no-lots" <?= $total || isset($message) ? 'hidden' : '' ?>>
          <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M7 10h6"/></svg>
          <h2>No matching produce listings</h2><a data-clear href="marketplace.php">Clear filters</a>
        </div>
        <nav id="pages" aria-label="Listing pages" <?= !$total ? 'hidden' : '' ?>>
          <?php
          $links = [[$page-1, 'Previous']];
          for ($n = max(1, $page-2); $n <= min($pages, $page+2); $n++) $links[] = [$n, (string)$n];
          $links[] = [$page+1, 'Next'];
          foreach ($links as [$n, $label]): ?>
            <?php if ($n < 1 || $n > $pages): ?><span aria-disabled="true"><?= h($label) ?></span>
            <?php else: ?><a href="?<?= h(http_build_query(array_replace($_GET, ['page' => $n]))) ?>" data-page="<?= $n ?>" <?= $n === $page ? 'aria-current="page"' : '' ?>><?= h($label) ?></a><?php endif; ?>
          <?php endforeach; ?>
          <small>Page <?= $page ?> of <?= $pages ?></small>
        </nav>
      </section>
    </div>
  </form>
  <template id="listing"><?php listing(); ?></template>
  <dialog id="quick" aria-labelledby="quick-title" aria-modal="true">
    <form method="dialog"><button aria-label="Close product details">×</button></form>
    <img alt="">
    <h2 id="quick-title"></h2><p class="origin"></p>
    <div class="line"><b></b><span class="stock"></span></div>
    <p class="note"></p>
    <div class="actions">
      <?php if (!$user): ?>
        <a class="button" href="login.php">Log in as a buyer</a><a href="register.php">Register</a>
      <?php else: ?>
        <a class="button" href="dashboard.php">Dashboard</a>
      <?php endif; ?>
      <button type="button" id="save" data-user="<?= (int)($user['user_id'] ?? 0) ?>">Save listing</button>
    </div>
  </dialog>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
