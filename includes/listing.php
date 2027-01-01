<?php
declare(strict_types=1);

// The empty version is the template for subsequent live results.
function listing(array $item = [], bool $preview = true): void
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
        <a class="details" href="product.php?id=<?= (int)($item['product_id'] ?? 0) ?>"
           aria-label="View product <?= h($item['name'] ?? '') ?>">View product <span aria-hidden="true">→</span></a>
        <?php if ($preview): ?>
          <button class="preview" hidden type="button" aria-haspopup="dialog" aria-label="Quick view <?= h($item['name'] ?? '') ?>"
            data-id="<?= (int)($item['product_id'] ?? 0) ?>" data-note="<?= h($item['description'] ?? '') ?>">Quick view</button>
        <?php endif; ?>
      </div>
    </article>
    <?php
}
