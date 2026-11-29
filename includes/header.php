<?php
/**
 * Layout atas: <head>, sidebar, dan topbar.
 * Variabel yang dipakai: $pageTitle (string), $activeMenu (string), $extraHead (string, opsional)
 */
$u = user();
$pageTitle = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? '';

// ---- Notifikasi (lonceng) ----
$notifications = [];
$today = date('Y-m-d');
if ($u['employee_id']) {
    $todayRec = fetch_one('SELECT status, check_in, check_out FROM attendance WHERE employee_id = ? AND date = ?', [$u['employee_id'], $today]);
    if (!$todayRec) {
        $notifications[] = ['icon' => 'bi-alarm', 'tone' => 'warn', 'text' => 'Anda belum melakukan absen masuk hari ini.', 'link' => 'attendance.php'];
    } elseif ($todayRec['check_in'] && !$todayRec['check_out']) {
        $notifications[] = ['icon' => 'bi-box-arrow-right', 'tone' => 'info', 'text' => 'Jangan lupa absen pulang setelah jam kerja.', 'link' => 'attendance.php'];
    }
}
if (is_admin() || is_kepala()) {
    $dep = scope_department_id();
    $depSql = $dep ? ' AND e.department_id = ' . (int)$dep : '';
    $belum = (int)fetch_value("SELECT COUNT(*) FROM employees e WHERE e.status='Aktif' $depSql
        AND NOT EXISTS (SELECT 1 FROM attendance a WHERE a.employee_id=e.id AND a.date=?)", [$today]);
    $telat = (int)fetch_value("SELECT COUNT(*) FROM attendance a JOIN employees e ON e.id=a.employee_id
        WHERE a.date=? AND a.status='Terlambat' $depSql", [$today]);
    if ($belum) $notifications[] = ['icon' => 'bi-person-dash', 'tone' => 'warn', 'text' => "$belum karyawan belum absen hari ini.", 'link' => 'history.php?date_from=' . $today . '&date_to=' . $today];
    if ($telat) $notifications[] = ['icon' => 'bi-clock-history', 'tone' => 'danger', 'text' => "$telat karyawan terlambat hari ini.", 'link' => 'history.php?status=Terlambat&date_from=' . $today . '&date_to=' . $today];
}

function nav_item(string $href, string $icon, string $label, string $key, string $active): string
{
    $cls = $key === $active ? ' active' : '';
    return '<a class="nav-item' . $cls . '" href="' . e($href) . '"' . ($cls ? ' aria-current="page"' : '') . '><i class="bi ' . $icon . '"></i><span>' . e($label) . '</span></a>';
}
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="assets/css/style.css?v=2" rel="stylesheet">
<?= $extraHead ?? '' ?>
</head>
<body>
<div class="app">
  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="brand">
           <img src="assets/logo-siak.png" alt="Logo SIAK" class="brand-logo">
      <div>
        <div class="brand-name"><?= e(APP_NAME) ?></div>
        <div class="brand-sub">Absensi Karyawan</div>
      </div>
    </div>

    <nav class="nav-group">
      <div class="nav-label">Menu Utama</div>
      <?= nav_item('dashboard.php', 'bi-grid-1x2', 'Dashboard', 'dashboard', $activeMenu) ?>
      <?php if ($u['employee_id']): ?>
        <?= nav_item('attendance.php', 'bi-fingerprint', 'Absensi Saya', 'attendance', $activeMenu) ?>
      <?php endif; ?>
      <?= nav_item('history.php', 'bi-calendar2-week', is_karyawan() ? 'Riwayat Saya' : 'Riwayat Absensi', 'history', $activeMenu) ?>
      <?php if (!is_karyawan()): ?>
        <?= nav_item('recap.php', 'bi-clipboard-data', 'Rekap Kehadiran', 'recap', $activeMenu) ?>
        <?= nav_item('reports.php', 'bi-file-earmark-bar-graph', 'Laporan Absensi', 'reports', $activeMenu) ?>
      <?php endif; ?>
    </nav>

    <?php if (!is_karyawan()): ?>
    <nav class="nav-group">
      <div class="nav-label">Master Data</div>
      <?= nav_item('employees.php', 'bi-people', 'Data Karyawan', 'employees', $activeMenu) ?>
      <?php if (is_admin()): ?>
        <?= nav_item('departments.php', 'bi-diagram-3', 'Departemen', 'departments', $activeMenu) ?>
        <?= nav_item('positions.php', 'bi-briefcase', 'Jabatan', 'positions', $activeMenu) ?>
        <?= nav_item('schedules.php', 'bi-clock', 'Jadwal Kerja', 'schedules', $activeMenu) ?>
      <?php endif; ?>
    </nav>
    <?php endif; ?>

    <nav class="nav-group">
      <div class="nav-label">Akun</div>
      <?= nav_item('profile.php', 'bi-person-circle', 'Profil Saya', 'profile', $activeMenu) ?>
      <a class="nav-item" href="logout.php" data-confirm="Keluar dari aplikasi?" data-confirm-btn="Logout"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a>
    </nav>

    <!-- Widget Jam Kerja (desain baru) -->
    <div class="wk-wrap" style="margin-top:auto">
      <!-- =====================================================================
           WIDGET JAM KERJA (sidebar) — pengganti kotak "Jam kerja" lama
           Cara pakai: hapus kotak lama, tempel SELURUH potongan ini di tempatnya.
           Ubah jam & toleransi lewat atribut data-start / data-end / data-tol.
           ===================================================================== -->
      <div class="wk-card" data-start="08:00" data-end="17:00" data-tol="15">
        <div class="wk-top">
          <span class="wk-ic" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>
          </span>
          <div class="wk-head">
            <div class="wk-label">Jam Kerja</div>
            <div class="wk-range"><span class="wk-s">08:00</span> – <span class="wk-e">17:00</span> <small>WIB</small></div>
          </div>
        </div>

        <div class="wk-status" aria-live="polite"><i></i><span class="wk-status-t">Memuat…</span></div>

        <div class="wk-bar" aria-hidden="true">
          <span class="wk-tol"></span>
          <span class="wk-fill"></span>
          <span class="wk-knob"></span>
        </div>

        <div class="wk-foot">
          <span class="wk-chip">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/><circle cx="12" cy="12" r="4"/></svg>
            Toleransi <b class="wk-t">15</b> mnt
          </span>
          <span class="wk-now">--:--:--</span>
        </div>
      </div>

      <style>
        .wk-card{
          --em4:#34d399;--em5:#10b981;--em7:#0b7a5c;
          position:relative;overflow:hidden;
          margin:14px 16px;padding:14px 14px 12px;border-radius:18px;
          font-family:"Plus Jakarta Sans",Inter,system-ui,sans-serif;color:#fff;
          background:
            radial-gradient(160px 90px at 100% 0%,rgba(16,185,129,.28),transparent 70%),
            linear-gradient(160deg,rgba(255,255,255,.09),rgba(255,255,255,.03));
          border:1px solid rgba(255,255,255,.10);
          box-shadow:
            inset 0 1px 0 rgba(255,255,255,.12),
            0 10px 24px -10px rgba(0,0,0,.55),
            0 0 0 1px rgba(16,185,129,.08);
          transition:transform .35s cubic-bezier(.22,1,.36,1),box-shadow .35s;
        }
        .wk-card:hover{transform:translateY(-3px);
          box-shadow:inset 0 1px 0 rgba(255,255,255,.14),0 16px 30px -12px rgba(0,0,0,.6),0 0 24px -6px rgba(16,185,129,.45)}
        .wk-card::after{ /* garis kilau emerald di atas */
          content:"";position:absolute;left:18px;right:18px;top:0;height:2px;
          background:linear-gradient(90deg,transparent,var(--em4),transparent);opacity:.8}

        .wk-top{display:flex;align-items:center;gap:11px}
        .wk-ic{width:38px;height:38px;flex:none;border-radius:12px;display:grid;place-items:center;
          background:radial-gradient(circle at 30% 25%,#6ee7b7,var(--em5) 45%,var(--em7));
          box-shadow:inset 0 1px 0 rgba(255,255,255,.45),0 4px 0 #065a43,0 8px 14px -4px rgba(16,185,129,.6)}
        .wk-label{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:rgba(255,255,255,.6)}
        .wk-range{font-size:16px;font-weight:800;letter-spacing:-.01em;margin-top:1px;white-space:nowrap}
        .wk-range small{font-size:10.5px;font-weight:700;color:var(--em4);margin-left:2px}

        .wk-status{display:inline-flex;align-items:center;gap:7px;margin:11px 0 9px;padding:4px 10px;border-radius:999px;
          font-size:11.5px;font-weight:700;background:rgba(255,255,255,.07);color:rgba(255,255,255,.75)}
        .wk-status i{width:7px;height:7px;border-radius:50%;background:#94a3b8}
        .wk-status.is-on{background:rgba(16,185,129,.16);color:#a7f3d0}
        .wk-status.is-on i{background:var(--em4);animation:wk-ping 1.8s infinite}
        .wk-status.is-tol{background:rgba(245,197,66,.16);color:#fde68a}
        .wk-status.is-tol i{background:#f5c542;animation:wk-ping-y 1.8s infinite}
        @keyframes wk-ping{70%{box-shadow:0 0 0 7px rgba(52,211,153,0)}0%{box-shadow:0 0 0 0 rgba(52,211,153,.6)}}
        @keyframes wk-ping-y{70%{box-shadow:0 0 0 7px rgba(245,197,66,0)}0%{box-shadow:0 0 0 0 rgba(245,197,66,.6)}}

        .wk-bar{position:relative;height:7px;border-radius:99px;background:rgba(255,255,255,.09);
          box-shadow:inset 0 1px 2px rgba(0,0,0,.4)}
        .wk-tol{position:absolute;top:0;bottom:0;left:0;border-radius:99px 0 0 99px;background:rgba(245,197,66,.35)}
        .wk-fill{position:absolute;top:0;bottom:0;left:0;width:0;border-radius:99px;
          background:linear-gradient(90deg,var(--em7),var(--em4));transition:width .8s ease}
        .wk-knob{position:absolute;top:50%;left:0;width:13px;height:13px;margin:-6.5px 0 0 -6.5px;border-radius:50%;
          background:#fff;box-shadow:0 0 0 3px rgba(16,185,129,.5),0 0 12px rgba(52,211,153,.9);transition:left .8s ease}

        .wk-foot{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:11px}
        .wk-chip{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;color:rgba(255,255,255,.65)}
        .wk-chip b{color:#fde68a}
        .wk-now{font-family:"JetBrains Mono",ui-monospace,Consolas,monospace;font-size:12.5px;font-weight:700;color:#a7f3d0;
          text-shadow:0 0 10px rgba(52,211,153,.6)}

        @media (prefers-reduced-motion:reduce){.wk-card,.wk-fill,.wk-knob{transition:none}.wk-status i{animation:none!important}}
      </style>

      <script>
      (function () {
        document.querySelectorAll('.wk-card').forEach(function (card) {
          function toMin(t) { var p = t.split(':'); return (+p[0]) * 60 + (+p[1]); }
          var start = toMin(card.dataset.start || '08:00'),
              end   = toMin(card.dataset.end   || '17:00'),
              tol   = parseInt(card.dataset.tol || '15', 10),
              span  = end - start;

          card.querySelector('.wk-s').textContent = card.dataset.start;
          card.querySelector('.wk-e').textContent = card.dataset.end;
          card.querySelector('.wk-t').textContent = tol;
          card.querySelector('.wk-tol').style.width = (tol / span * 100) + '%';

          var st = card.querySelector('.wk-status'), stT = card.querySelector('.wk-status-t'),
              fill = card.querySelector('.wk-fill'), knob = card.querySelector('.wk-knob'),
              now = card.querySelector('.wk-now');
          function pad(n) { return (n < 10 ? '0' : '') + n; }
          function fmt(m) { return Math.floor(m / 60) + ' j ' + (m % 60) + ' m'; }

          function tick() {
            var d = new Date(), m = d.getHours() * 60 + d.getMinutes();
            now.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
            var pct = Math.max(0, Math.min(1, (m - start) / span)) * 100;
            fill.style.width = pct + '%'; knob.style.left = pct + '%';
            st.className = 'wk-status';
            if (m < start)            { stT.textContent = 'Belum mulai · ' + fmt(start - m) + ' lagi'; }
            else if (m <= start + tol){ st.classList.add('is-tol'); stT.textContent = 'Masa toleransi absen masuk'; }
            else if (m < end)         { st.classList.add('is-on');  stT.textContent = 'Berlangsung · sisa ' + fmt(end - m); }
            else                      { stT.textContent = 'Jam kerja selesai'; }
          }
          tick(); setInterval(tick, 1000);
        });
      })();
      </script>
      <!-- ======================= AKHIR WIDGET JAM KERJA ======================= -->
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

  <!-- MAIN -->
  <div class="main">
    <header class="topbar">
      <button class="btn btn-icon d-lg-none" id="sidebarToggle" aria-label="Buka menu"><i class="bi bi-list"></i></button>
      <div class="topbar-title">
        <h1><?= e($pageTitle) ?></h1>
        <div class="topbar-date"><i class="bi bi-calendar3"></i> <?= e(tgl_indo($today, true)) ?> · <span id="liveClock"><?= date('H:i:s') ?></span> WIB</div>
      </div>
      <div class="topbar-actions">
        <div class="dropdown">
          <button class="btn btn-icon position-relative" data-bs-toggle="dropdown" aria-label="Notifikasi">
            <i class="bi bi-bell"></i>
            <?php if ($notifications): ?><span class="notif-dot"><?= count($notifications) ?></span><?php endif; ?>
          </button>
          <div class="dropdown-menu dropdown-menu-end notif-menu shadow-sm">
            <div class="notif-head">Notifikasi</div>
            <?php if (!$notifications): ?>
              <div class="notif-empty"><i class="bi bi-check2-circle"></i> Tidak ada notifikasi baru.</div>
            <?php else: foreach ($notifications as $n): ?>
              <a class="notif-item" href="<?= e($n['link']) ?>">
                <span class="notif-ic tone-<?= e($n['tone']) ?>"><i class="bi <?= e($n['icon']) ?>"></i></span>
                <span><?= e($n['text']) ?></span>
              </a>
            <?php endforeach; endif; ?>
          </div>
        </div>
        <div class="dropdown">
          <button class="user-chip" data-bs-toggle="dropdown" aria-label="Menu pengguna">
            <span class="avatar"><?= e(initials($u['name'])) ?></span>
            <span class="d-none d-md-block text-start">
              <span class="user-name"><?= e($u['name']) ?></span>
              <span class="user-role"><?= e(role_label($u['role'])) ?><?= $u['department_code'] ? ' · ' . e($u['department_code']) : '' ?></span>
            </span>
            <i class="bi bi-chevron-down small d-none d-md-inline"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end shadow-sm">
            <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person me-2"></i>Profil Saya</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-left me-2"></i>Logout</a></li>
          </ul>
        </div>
      </div>
    </header>
    <main class="content">
