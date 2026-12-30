<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/home.php';

$isHome = true;
$title = 'Fresh produce from Sri Lankan farms';
$user = null;
$initial = null;
$stats = null;
$projects = null;
$search = $district = $sort = '';
try {
    $user = currentUser();
    $db = database();
    $stats = platformSnapshot($db);
    $projects = projectSpotlight($db);
    $initial = catalogue($_GET, $db);
    $search = filterText($_GET, 'q', 150);
    $district = filterText($_GET, 'district', 100);
    $sort = filterText($_GET, 'sort', 10);
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    $message = 'Please clear the filters and try again.';
} catch (Throwable $error) {
    error_log('AgroLink home failure, code ' . $error->getCode());
    http_response_code(503);
    $message = 'The catalogue is temporarily unavailable.';
}
$metrics = [
    'listings' => ['Available produce listings', 'M3 9h18l-2 11H5L3 9ZM8 9l3-6m5 6-3-6M9 13v3m6-3v3'],
    'farms' => ['Farms with approved listings', 'M2 10 5 5l7-3 7 3 3 5M4 9v12h16V9L12 5 4 9ZM9 21v-8h6v8m-6-8 6 8m0-8-6 8'],
    'districts' => ['Sri Lankan districts covered', 'M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z'],
    'projects' => ['Active cultivation projects', 'M12 21v-7C4 14 3 10 3 6c6 0 9 2 9 8Zm0 0c0-8 2-11 10-11 0 6-3 11-10 11ZM5 21h14'],
];
$steps = [
    ['Farmers', 'List & Plan Harvests', 'Plan planting dates and estimate costs. List what is ready to sell and share the expected date and quantity of your next harvest.', 'carrots', 'A bunch of freshly harvested carrots'],
    ['Buyers', 'Buy & Procure Directly', 'Compare available produce by district and price. For a larger order, post the quantity and date you need and review offers from growers.', 'tomatoes', 'Fresh tomatoes on the vine'],
    ['Investors', 'Fund Cultivation Projects', 'Explore published cultivation plans and their timelines. AgroLink records agreed support and project updates without handling payments.', 'beans', 'Freshly picked green beans'],
];
require __DIR__ . '/includes/header.php';
?>
<main class="homepage" id="main">
  <section id="home" class="hero" aria-labelledby="headline">
    <div id="hero-stage">
      <div class="hero-sticky-viewport">
        <div class="hero-copy">
          <h1 id="headline"><span><em>Find fresh</em></span> <span><em>produce from</em></span> <span><em>Sri Lankan farms</em></span></h1>
          <p>Buy directly from local growers, plan your next harvest or find support for a cultivation project.</p>
          <div class="hero-actions">
            <form role="search" action="#market" id="hero-search" class="search">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
              <input name="q" type="search" maxlength="150" aria-label="Search crops, farms or districts"
                     value="<?= h($search) ?>" placeholder="Search crops, farms or districts">
              <button class="button">Search</button>
            </form>
            <div class="actions">
              <a href="#market">Browse marketplace →</a>
              <a class="button outline" href="<?= $user ? 'dashboard.php' : 'register.php' ?>"><?= $user ? 'Dashboard' : 'Create account' ?></a>
            </div>
          </div>
        </div>
        <div class="hero-shadow" aria-hidden="true"></div>
        <div class="hero-frame">
          <div class="hero-reveal">
            <img src="assets/images/hero-farm.jpg" width="2688" height="1512"
                 loading="eager" fetchpriority="high"
                 alt="Farmer tending rows of vegetables below a hillside farmhouse in the morning light">
          </div>
          <div class="hero-blend" aria-hidden="true">
            <div class="cream-fade"></div>
          </div>
        </div>
        <section class="hero-story" aria-labelledby="story-title">
          <p class="eyebrow">AgroLink at a glance</p>
          <h2 id="story-title">From highland fields straight to your table</h2>
          <p>See what local growers have ready today, compare prices and plan your next order directly with a farm.</p>
          <div class="snapshot">
            <?php foreach ($metrics as $key => [$label, $icon]): ?>
              <div class="metric">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-linecap="round" stroke-width="1.6" aria-hidden="true"><path d="<?= h($icon) ?>"/></svg>
                <div>
                  <?php if ($stats): ?>
                    <strong data-target="<?= (int) $stats[$key] ?>"><?= number_format((int) $stats[$key]) ?></strong>
                  <?php else: ?><strong aria-label="Unavailable">—</strong><?php endif; ?>
                  <span><?= h($label) ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <a class="button" href="#how-it-works">How AgroLink works ↓</a>
        </section>
      </div>
    </div>
  </section>

  <section id="how-it-works" class="story section">
    <div class="story-intro">
      <p class="eyebrow">How it works</p>
      <h2>From planting to purchase</h2>
      <nav class="rail" aria-label="How AgroLink works">
        <?php foreach ($steps as $i => $step): ?>
          <a href="#step-<?= $i ?>" <?= $i === 0 ? 'aria-current="step"' : '' ?>><span>0<?= $i + 1 ?></span><?= h($step[1]) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="chapters">
      <?php foreach ($steps as $i => [$role, $heading, $text, $image, $alt]): ?>
        <article id="step-<?= $i ?>" class="chapter">
          <img src="assets/<?= h($image) ?>.jpg" alt="<?= h($alt) ?>" loading="lazy">
          <div>
            <span class="badge"><?= h($role) ?></span>
            <h3><?= h($heading) ?></h3>
            <p><?= h($text) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <?php require __DIR__ . '/includes/market.php'; ?>

  <section class="section" id="projects">
    <p class="eyebrow">Cultivation projects</p>
    <h2>What farmers are planning</h2>
    <?php if (!$projects): ?>
      <p class="notice"><?= $projects === null ? 'Project information is temporarily unavailable.' : 'There are no active projects to show yet. Published cultivation plans will appear here.' ?></p>
    <?php else: ?>
      <div class="projects">
        <?php foreach ($projects as $project):
            $ratio = min(1, (float) $project['agreed'] / (float) $project['requested_amount']);
        ?>
          <article class="project">
            <h3><?= h($project['crop_name']) ?> · <?= h($project['district'] ?: 'Sri Lanka') ?></h3>
            <p>Expected harvest · <?= date('d M Y', strtotime($project['expected_harvest_date'])) ?></p>
            <p>Agreed support <b>LKR <?= number_format((float) $project['agreed'], 2) ?></b></p>
            <div class="meter" aria-hidden="true"><span data-ratio="<?= $ratio ?>"></span></div>
            <p>Target · LKR <?= number_format((float) $project['requested_amount'], 2) ?></p>
            <details><summary>Project details</summary>
              <p><?= h($project['project_description']) ?></p>
              <p><?= h($project['funding_purpose']) ?></p>
            </details>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="join">
    <h2>Join AgroLink as a farmer, buyer or investor</h2>
    <div class="actions">
      <a class="button" href="<?= $user ? 'dashboard.php' : 'register.php' ?>"><?= $user ? 'Dashboard' : 'Create account' ?></a>
      <a class="button outline" href="#market">Browse marketplace</a>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
