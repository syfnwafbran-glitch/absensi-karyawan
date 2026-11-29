    </main>
    <footer class="app-footer">
      © <?= date('Y') ?> <?= e(COMPANY_NAME) ?> · <?= e(APP_FULLNAME) ?>
    </footer>
  </div>
</div>

<!-- Toast notifikasi -->
<div class="toast-container position-fixed top-0 end-0 p-3" id="toastArea">
<?php foreach (get_flashes() as $f):
    $icon = ['success' => 'bi-check-circle-fill', 'danger' => 'bi-x-octagon-fill', 'warning' => 'bi-exclamation-triangle-fill', 'info' => 'bi-info-circle-fill'][$f['type']] ?? 'bi-info-circle-fill'; ?>
  <div class="toast app-toast toast-<?= e($f['type']) ?>" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4500">
    <div class="d-flex align-items-start gap-2 p-3">
      <i class="bi <?= $icon ?> toast-ic"></i>
      <div class="flex-grow-1"><?= e($f['message']) ?></div>
      <button type="button" class="btn-close btn-sm" data-bs-dismiss="toast" aria-label="Tutup"></button>
    </div>
  </div>
<?php endforeach; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
<script src="assets/js/app.js?v=1"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
