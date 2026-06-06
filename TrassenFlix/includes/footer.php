</main>
<?php
$_sf       = getSettings($pdo);
$_fAppName = !empty($_sf['app_name'])   ? $_sf['app_name']   : APP_NAME;
$_fColor   = !empty($_sf['app_color'])  ? $_sf['app_color']  : APP_COLOR;
$_fText    = $_sf['footer_text']  ?? '';
$_hasImp   = !empty($_sf['impressum']);
$_hasDis   = !empty($_sf['disclaimer']);
?>
<footer class="text-white py-3 mt-4" style="background-color: <?= htmlspecialchars($_fColor) ?>;">
  <div class="container text-center">
    <?php if ($_fText !== ''): ?>
      <div class="mb-2 small"><?= nl2br(htmlspecialchars($_fText)) ?></div>
    <?php endif; ?>
    <div class="small">
      &copy; <?= date('Y') ?> <?= htmlspecialchars($_fAppName) ?>
      <?php if ($_hasImp || $_hasDis): ?>
        <span class="mx-2 opacity-50">|</span>
        <?php if ($_hasImp): ?>
          <a href="/impressum.php" class="text-white-50 text-decoration-none me-2">Impressum</a>
        <?php endif; ?>
        <?php if ($_hasDis): ?>
          <a href="/disclaimer.php" class="text-white-50 text-decoration-none">Disclaimer</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
