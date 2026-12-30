<?php
declare(strict_types=1);

require_once __DIR__ . '/products.php';

// A public project is a published proposal for an active plan owned by an active farmer.
const PUBLIC_PROJECTS = "
    FROM funding_proposals fp
    JOIN cultivation_plans cp ON cp.plan_id = fp.plan_id AND cp.farmer_id = fp.farmer_id
    JOIN farms f ON f.farm_id = cp.farm_id AND f.farmer_id = cp.farmer_id
    JOIN users u ON u.user_id = fp.farmer_id
    WHERE fp.proposal_status = 'published' AND cp.plan_status = 'active'
      AND u.role = 'farmer' AND u.account_status = 'active'";

function platformSnapshot(PDO $db): array
{
    $query = $db->prepare("SELECT COUNT(*) AS listings,
        COUNT(DISTINCT f.farm_id) AS farms,
        COUNT(DISTINCT NULLIF(TRIM(f.district), '')) AS districts,
        (SELECT COUNT(DISTINCT cp.plan_id) " . PUBLIC_PROJECTS . ") AS projects"
        . PUBLIC_PRODUCTS);
    $query->execute();
    return $query->fetch();
}

function projectSpotlight(PDO $db): array
{
    // Only active agreements count. Pending offers and transfers are never included.
    $query = $db->prepare("SELECT fp.proposal_id, fp.crop_name, f.district,
        fp.project_description, fp.funding_purpose, fp.requested_amount, cp.expected_harvest_date,
        (SELECT COALESCE(SUM(a.agreed_amount), 0)
         FROM funding_offers o
         JOIN funding_agreements a ON a.funding_offer_id = o.funding_offer_id
         WHERE o.proposal_id = fp.proposal_id AND o.offer_status = 'accepted'
           AND a.agreement_status = 'active') AS agreed"
        . PUBLIC_PROJECTS . ' ORDER BY fp.proposal_id DESC LIMIT 3');
    $query->execute();
    return $query->fetchAll();
}

function productCard(array $product): void
{
    $origin = implode(' · ', array_filter([$product['farm'], $product['district']]));
    $price = number_format((float) $product['price'], 2);
    $quantity = rtrim(rtrim(number_format((float) $product['quantity'], 3), '0'), '.');
    ?>
    <article class="product">
      <div class="photo"><img loading="lazy" src="<?= h($product['image_path']) ?>" alt=""></div>
      <div class="info">
        <div class="line">
          <h3><?= h($product['name']) ?></h3>
          <b>LKR <?= rtrim(rtrim($price, '0'), '.') ?>/<?= h($product['unit']) ?></b>
        </div>
        <p class="origin"><?= h($origin) ?></p>
        <div class="line">
          <span class="stock"><?= $quantity ?> <?= h($product['unit']) ?> available</span>
          <button type="button" class="details" aria-haspopup="dialog"
                  aria-label="Details for <?= h($product['name']) ?>"
                  data-description="<?= h($product['description']) ?>">Details <span>→</span></button>
        </div>
      </div>
    </article>
    <?php
}
