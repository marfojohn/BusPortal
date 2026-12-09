<?php $f = flash(); ?>
</main>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<?php if ($f): ?>
<div id="flashData" data-msg="<?= e($f['msg']) ?>" data-type="<?= e($f['type']) ?>" hidden></div>
<?php endif; ?>

<p class="muted small" style="text-align:center; margin:24px 0 8px; opacity:0.7;">
  Build <?= e(APP_BUILD) ?>
</p>

<script src="../assets/js/app.js?v=<?= asset_version('assets/js/app.js') ?>"></script>
</body>
</html>
