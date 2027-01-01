<footer>
  <div class="container">
    <div class="footer-grid">
      <section>
        <h2>AgroLink</h2>
        <p>Farm-gate produce, harvest planning and cultivation support across Sri Lanka.</p>
      </section>
      <section>
        <h3>Explore</h3>
        <a href="marketplace.php">Marketplace</a>
        <a href="<?= $base ?>#how-it-works">How it works</a>
        <a href="<?= $base ?>#projects">Projects</a>
      </section>
      <?php if (!empty($initial['districts'])): ?>
        <section>
          <h3>Browse by district</h3>
          <?php foreach (array_slice($initial['districts'], 0, 5) as $district): ?>
            <a href="marketplace.php?district=<?= rawurlencode($district) ?>"><?= h($district) ?></a>
          <?php endforeach; ?>
        </section>
      <?php endif; ?>
      <section>
        <h3>Contact</h3>
        <a href="https://github.com/eranda555/AgroLink/issues">AgroLink on GitHub ↗</a>
        <button id="watch" type="button">Watch the AgroLink tour</button>
      </section>
    </div>
    <div class="copyright">© <?= date('Y') ?> AgroLink <a href="#main">Back to top ↑</a></div>
  </div>
</footer>
<dialog id="tour" aria-label="AgroLink introduction">
  <form method="dialog"><button aria-label="Close video">×</button></form>
  <video controls playsinline preload="none" poster="assets/farm.jpg" aria-label="AgroLink introduction">
    <source src="assets/tour.mp4" type="video/mp4">
    <track src="assets/tour.vtt" kind="captions" srclang="en" label="English" default>
  </video>
</dialog>
<script src="assets/bootstrap.min.js"></script>
<script type="module" src="assets/js/navbar-glass.js"></script>
<script src="assets/jquery.min.js"></script>
<?php if ($isHome): ?><script src="assets/js/home-market.js"></script><?php endif; ?>
<?php if (!empty($isMarketplace)): ?><script type="module" src="assets/js/marketplace.js"></script><?php endif; ?>
<?php if (!empty($isProduct)): ?><script type="module" src="assets/js/product.js"></script><?php endif; ?>
<?php if (!empty($isLogin)): ?><script type="module" src="assets/js/auth.js"></script><?php endif; ?>
</body>
</html>
