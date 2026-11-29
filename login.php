<?php
require __DIR__ . '/includes/auth.php';

if (user()) redirect('dashboard.php');

$error = '';
$username = '';

// Batasi percobaan login: 5 kali gagal → tunggu 5 menit
$_SESSION['login_attempts'] = $_SESSION['login_attempts'] ?? 0;
$lockedUntil = $_SESSION['login_locked_until'] ?? 0;

if (is_post()) {
    $username = post('username');
    $password = (string)($_POST['password'] ?? '');

    if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
        $error = 'Sesi formulir kedaluwarsa, silakan coba lagi.';
    } elseif ($lockedUntil > time()) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . ceil(($lockedUntil - time()) / 60) . ' menit.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (strlen($username) > 50 || strlen($password) > 100) {
        $error = 'Username atau password tidak valid.';
    } else {
        $row = fetch_one(
            'SELECT u.id, u.password, u.role, e.status AS emp_status
             FROM users u LEFT JOIN employees e ON e.id = u.employee_id
             WHERE u.username = ?',
            [$username]
        );
        if ($row && password_verify($password, $row['password'])) {
            if ($row['role'] !== 'admin' && $row['emp_status'] !== 'Aktif') {
                $error = 'Akun Anda dinonaktifkan. Hubungi bagian HR.';
            } else {
                session_regenerate_id(true);
                if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                    q('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
                }
                q('UPDATE users SET last_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), $row['id']]);
                load_user_session((int)$row['id']);
                $_SESSION['login_attempts'] = 0;
                unset($_SESSION['login_locked_until']);
                flash('success', 'Selamat datang, ' . user()['name'] . '!');
                redirect('dashboard.php');
            }
        } else {
            $_SESSION['login_attempts']++;
            if ($_SESSION['login_attempts'] >= 5) {
                $_SESSION['login_locked_until'] = time() + 300;
                $_SESSION['login_attempts'] = 0;
            }
            $error = 'Username atau password salah.';
        }
    }
}
$flashes = get_flashes();
?><!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login · <?= e(APP_NAME) ?></title>
  <meta name="theme-color" content="#0b1f2e">

  <!-- Font (opsional — ada fallback system font bila offline) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

  <style>
    /* ============================================================
       DESIGN TOKENS
       Semua class memakai prefix "lg-" agar tidak bentrok dengan
       Bootstrap / CSS lain yang mungkin dipakai di project.
       ============================================================ */
    :root{
      --navy-950:#06141f;
      --navy-900:#0b1f2e;
      --navy-800:#11293b;
      --navy-700:#183850;
      --emerald-300:#6ee7b7;
      --emerald-400:#34d399;
      --emerald-500:#10b981;
      --emerald-600:#0f8f6c;
      --emerald-700:#0b7a5c;
      --emerald-800:#086149;
      --gold:#f5c542;
      --ink:#0f1f2c;
      --muted:#5b6b78;
      --line:#dbe4ea;
      --white:#ffffff;
      --radius-lg:28px;
      --radius-md:16px;
      --font:"Plus Jakarta Sans",Inter,system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;
      --mono:"JetBrains Mono",ui-monospace,"SFMono-Regular",Consolas,monospace;
      --ease:cubic-bezier(.22,1,.36,1);
    }
    *,*::before,*::after{box-sizing:border-box}
    html,body{height:100%}
    body{
      margin:0;font-family:var(--font);color:var(--ink);
      background:var(--navy-950);
      -webkit-font-smoothing:antialiased;
    }

    .lg-shell{
      min-height:100vh;min-height:100dvh;
      display:grid;grid-template-columns:minmax(0,1.12fr) minmax(0,1fr);
    }
    @media (min-width:992px){
      .lg-shell{height:100vh;height:100dvh;min-height:540px}
      .lg-hero,.lg-side{min-height:0}
    }

    /* ============================================================
       PANEL KIRI — HERO 3D
       ============================================================ */
    .lg-hero{
      position:relative;overflow:hidden;isolation:isolate;
      display:flex;flex-direction:column;
      padding:clamp(20px,5vh,64px) clamp(28px,5vw,80px);
      color:var(--white);
      background:
        radial-gradient(900px 600px at 78% 62%, rgba(16,185,129,.22), transparent 60%),
        radial-gradient(600px 420px at 10% 0%, rgba(52,211,153,.12), transparent 60%),
        linear-gradient(160deg,var(--navy-800) 0%,var(--navy-900) 45%,var(--navy-950) 100%);
    }
    /* grid lantai perspektif */
    .lg-hero::before{
      content:"";position:absolute;left:-30%;right:-30%;bottom:-8%;height:58%;z-index:-1;
      background-image:
        linear-gradient(rgba(110,231,183,.16) 1px,transparent 1px),
        linear-gradient(90deg,rgba(110,231,183,.16) 1px,transparent 1px);
      background-size:56px 56px;
      transform:perspective(700px) rotateX(64deg);transform-origin:center top;
      -webkit-mask-image:linear-gradient(to bottom,transparent 0%,#000 30%,#000 60%,transparent 100%);
              mask-image:linear-gradient(to bottom,transparent 0%,#000 30%,#000 60%,transparent 100%);
    }
    /* cincin dekoratif (dari desain lama) */
    .lg-hero::after{
      content:"";position:absolute;z-index:-1;
      width:720px;height:720px;right:-260px;bottom:-300px;border-radius:50%;
      border:90px solid rgba(255,255,255,.035);
    }
    .lg-glow{position:absolute;z-index:-1;border-radius:50%;filter:blur(60px);pointer-events:none}
    .lg-glow--a{width:340px;height:340px;background:rgba(16,185,129,.28);right:12%;top:30%;animation:lg-breathe 9s ease-in-out infinite}
    .lg-glow--b{width:220px;height:220px;background:rgba(56,189,248,.12);left:6%;bottom:12%;animation:lg-breathe 11s ease-in-out infinite reverse}
    @keyframes lg-breathe{50%{transform:scale(1.18) translate(10px,-14px);opacity:.75}}

    /* --- Brand --- */
    .lg-brand{display:flex;align-items:center;gap:16px;position:relative;z-index:2}
    .lg-logo{
      width:64px;height:64px;flex:none;object-fit:contain;
      filter:drop-shadow(0 10px 18px rgba(16,185,129,.35)) drop-shadow(0 2px 0 rgba(0,0,0,.25));
      transition:transform .6s var(--ease);
    }
    .lg-brand:hover .lg-logo{transform:rotate(-6deg) scale(1.05)}
    .lg-brand-name{font-size:24px;font-weight:800;letter-spacing:.04em;line-height:1.1}
    .lg-brand-sub{font-size:14.5px;color:rgba(255,255,255,.66);font-weight:500;margin-top:3px}

    .lg-headline{
      position:relative;z-index:2;
      margin:clamp(14px,4vh,48px) 0 0;
      font-size:clamp(26px,min(3.2vw,5.6vh),52px);line-height:1.08;font-weight:800;letter-spacing:-.025em;
      max-width:14ch;
    }
    .lg-headline span{
      background:linear-gradient(100deg,var(--emerald-300),var(--emerald-500) 60%,#5eead4);
      -webkit-background-clip:text;background-clip:text;color:transparent;
    }

    .lg-info{
      position:relative;z-index:2;margin-top:auto;
      display:flex;gap:14px;align-items:flex-start;max-width:560px;
      padding:16px 18px;border-radius:var(--radius-md);
      background:rgba(255,255,255,.045);border:1px solid rgba(255,255,255,.08);
      backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);
      font-size:14.5px;line-height:1.6;color:rgba(255,255,255,.74);
    }
    .lg-info svg{flex:none;margin-top:2px;color:var(--emerald-400)}
    .lg-info b{color:#fff;font-weight:600}

    /* ============================================================
       SCENE 3D (CSS 3D Transform + Perspective)
       ============================================================ */
    .lg-scene{
      position:relative;flex:1;min-height:0;
      display:grid;place-items:center;
      perspective:1400px;perspective-origin:50% 35%;
      pointer-events:none;
    }
    .lg-stage{
      --rx:10deg;--ry:-16deg;--s:1;
      position:absolute;left:50%;top:50%;margin:-235px 0 0 -280px;
      width:560px;height:470px;
      transform-style:preserve-3d;
      transform:translate(var(--sx,0px),var(--sy,0px)) scale3d(var(--s),var(--s),var(--s)) rotateX(var(--rx)) rotateY(var(--ry));
      will-change:transform;
    }
    .lg-stage *{transform-style:preserve-3d}
    .lg-obj{position:absolute;left:0;top:0}
    .lg-floater{animation:lg-float var(--dur,7s) ease-in-out var(--delay,0s) infinite;will-change:transform}
    @keyframes lg-float{
      0%,100%{transform:translate3d(0,0,0) rotateX(0) rotateZ(0)}
      50%{transform:translate3d(0,var(--amp,-16px),0) rotateX(4deg) rotateZ(var(--tilt,1deg))}
    }

    /* Cuboid generik: front face dari HTML, sisi lain dibuat JS */
    .lg-cube{position:relative;width:var(--w);height:var(--h)}
    .lg-face{position:absolute;backface-visibility:hidden}
    .lg-face--front{inset:0;transform:translateZ(calc(var(--d) / 2));border-radius:var(--r,10px);overflow:hidden}
    .lg-face--back {inset:0;transform:rotateY(180deg) translateZ(calc(var(--d) / 2));background:var(--c-back,#0b2a3b);border-radius:var(--r,10px)}
    .lg-face--right,.lg-face--left{width:var(--d);height:calc(var(--h) - var(--r,10px)*1.2);top:calc(var(--r,10px)*.6);left:calc(var(--w) / 2 - var(--d) / 2)}
    .lg-face--right{transform:rotateY(90deg) translateZ(calc(var(--w) / 2 - 1px));background:var(--c-r,#063f30)}
    .lg-face--left {transform:rotateY(-90deg) translateZ(calc(var(--w) / 2 - 1px));background:var(--c-l,#0a5a44)}
    .lg-face--top,.lg-face--bottom{height:var(--d);width:calc(var(--w) - var(--r,10px)*1.2);left:calc(var(--r,10px)*.6);top:calc(var(--h) / 2 - var(--d) / 2)}
    .lg-face--top   {transform:rotateX(90deg) translateZ(calc(var(--h) / 2 - 1px));background:var(--c-t,#1fb488)}
    .lg-face--bottom{transform:rotateX(-90deg) translateZ(calc(var(--h) / 2 - 1px));background:var(--c-b,#042c22)}

    /* Bayangan lantai */
    .lg-shadow{
      position:absolute;border-radius:50%;
      background:radial-gradient(closest-side,rgba(0,0,0,.55),rgba(0,0,0,0));
      transform:translateZ(-60px) rotateX(70deg);
      animation:lg-shadow var(--dur,7s) ease-in-out var(--delay,0s) infinite;
    }
    @keyframes lg-shadow{50%{opacity:.55;scale:.86}}

    /* --- 1. Kalender 3D --- */
    .lg-cal{--w:270px;--h:250px;--d:26px;--r:22px;
      --c-r:#d3dde4;--c-l:#e7eef2;--c-t:#f4f8fa;--c-b:#9fb0bc;--c-back:#c9d5dd}
    .lg-cal .lg-face--front{
      background:linear-gradient(160deg,#ffffff 0%,#eef4f7 70%,#e1eaf0 100%);
      box-shadow:inset 0 1px 0 #fff,inset 0 -6px 14px rgba(15,31,44,.06);
      color:var(--ink);
    }
    .lg-cal-head{
      height:62px;padding:0 18px;display:flex;align-items:center;justify-content:space-between;
      background:linear-gradient(135deg,var(--emerald-500),var(--emerald-700));
      color:#fff;position:relative;
      box-shadow:inset 0 -3px 0 rgba(0,0,0,.12),inset 0 1px 0 rgba(255,255,255,.3);
    }
    .lg-cal-head::after{ /* gloss */
      content:"";position:absolute;inset:0 0 50% 0;background:linear-gradient(rgba(255,255,255,.22),transparent)}
    .lg-cal-month{font-weight:800;font-size:17px;letter-spacing:.06em;text-transform:uppercase}
    .lg-cal-year{font-family:var(--mono);font-size:13px;opacity:.85}
    .lg-cal-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;padding:12px 14px 14px;font-size:11px;text-align:center}
    .lg-cal-grid .dow{font-weight:700;color:#8a9aa6;font-size:9.5px;letter-spacing:.04em;padding-bottom:2px}
    .lg-cal-grid .d{height:22px;display:grid;place-items:center;border-radius:7px;font-weight:600;color:#33475a;position:relative}
    .lg-cal-grid .d.off{color:#c3ced6}
    .lg-cal-grid .d.wk{color:#e05d5d}
    .lg-cal-grid .d.ok::after{content:"";position:absolute;bottom:1px;width:4px;height:4px;border-radius:50%;background:var(--emerald-500)}
    .lg-cal-grid .d.today{
      background:linear-gradient(135deg,var(--emerald-400),var(--emerald-700));color:#fff;
      box-shadow:0 4px 10px rgba(16,185,129,.45),inset 0 1px 0 rgba(255,255,255,.4);
    }
    .lg-ring{position:absolute;top:-16px;--w:14px;--h:36px;--d:14px;--r:7px;
      --c-r:#b8870f;--c-l:#d9a520;--c-t:#ffe08a;--c-b:#8a650a;--c-back:#c99716}
    .lg-ring .lg-face--front{background:linear-gradient(90deg,#e0aa1d,#ffd866 45%,#d19b14)}
    .lg-ring--a{left:62px;transform:translateZ(6px)}
    .lg-ring--b{right:62px;transform:translateZ(6px)}

    /* --- 2. Jam Digital 3D --- */
    .lg-clock{--w:214px;--h:96px;--d:34px;--r:18px;
      --c-r:#071a26;--c-l:#0d2a3c;--c-t:#1e4560;--c-b:#030c12;--c-back:#0a2230}
    .lg-clock .lg-face--front{
      background:linear-gradient(160deg,#143246,#0a1d2a 70%);
      border:1px solid rgba(110,231,183,.22);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.12),inset 0 0 30px rgba(16,185,129,.12);
      display:flex;flex-direction:column;justify-content:center;padding:0 18px;
    }
    .lg-clock-time{font-family:var(--mono);font-weight:700;font-size:34px;letter-spacing:.02em;color:#a7f3d0;
      text-shadow:0 0 12px rgba(52,211,153,.75),0 0 28px rgba(16,185,129,.45);line-height:1}
    .lg-clock-time small{font-size:18px;opacity:.7}
    .lg-clock-meta{display:flex;justify-content:space-between;margin-top:8px;font-size:10.5px;letter-spacing:.08em;color:rgba(255,255,255,.55);text-transform:uppercase;font-weight:600}
    .lg-clock-meta i{font-style:normal;color:var(--emerald-400)}
    .lg-blink{animation:lg-blink 1s steps(1) infinite}
    @keyframes lg-blink{50%{opacity:.25}}

    /* --- 3. Kartu ID Karyawan --- */
    .lg-idcard{--w:168px;--h:236px;--d:6px;--r:16px;
      --c-r:#cfd9e0;--c-l:#e6edf1;--c-t:#f3f7f9;--c-b:#aebdc8;--c-back:#0b7a5c}
    .lg-idcard .lg-face--front{
      background:linear-gradient(165deg,#ffffff,#eef3f6);
      display:flex;flex-direction:column;align-items:center;padding:0 0 14px;
      box-shadow:inset 0 1px 0 #fff;
    }
    .lg-id-top{width:100%;height:72px;background:linear-gradient(135deg,var(--navy-700),var(--navy-900));position:relative}
    .lg-id-top::before{content:"";position:absolute;left:50%;top:9px;width:38px;height:7px;margin-left:-19px;border-radius:6px;background:rgba(255,255,255,.18);box-shadow:inset 0 1px 2px rgba(0,0,0,.5)}
    .lg-id-top::after{content:"PT PELITA BANGSA INDONESIA";position:absolute;left:0;right:0;top:22px;text-align:center;font-size:7px;letter-spacing:.14em;color:rgba(255,255,255,.7);font-weight:700}
    .lg-id-photo{width:62px;height:62px;margin-top:-26px;border-radius:18px;border:3px solid #fff;
      background:linear-gradient(160deg,var(--emerald-300),var(--emerald-600));
      display:grid;place-items:center;box-shadow:0 6px 14px rgba(15,31,44,.25)}
    .lg-id-name{margin-top:9px;font-weight:800;font-size:13px;color:var(--ink)}
    .lg-id-role{font-size:9.5px;color:#7a8b97;font-weight:600;letter-spacing:.04em}
    .lg-id-no{margin-top:8px;font-family:var(--mono);font-size:9.5px;color:var(--emerald-700);background:#e3f6ee;padding:3px 8px;border-radius:6px;font-weight:700}
    .lg-id-bar{margin-top:10px;width:118px;height:24px;
      background:repeating-linear-gradient(90deg,#1b2c38 0 2px,transparent 2px 4px,#1b2c38 4px 5px,transparent 5px 8px,#1b2c38 8px 11px,transparent 11px 12px)}
    .lg-lanyard{position:absolute;left:50%;top:-118px;width:26px;height:122px;margin-left:-13px;
      background:linear-gradient(90deg,var(--emerald-800),var(--emerald-500),var(--emerald-800));
      transform:translateZ(-2px);border-radius:4px;opacity:.95}
    .lg-lanyard::after{content:"";position:absolute;left:50%;bottom:-6px;width:20px;height:14px;margin-left:-10px;border-radius:4px;
      background:linear-gradient(#e5edf2,#9fb0bc);box-shadow:0 2px 3px rgba(0,0,0,.3)}

    /* --- 4. Badge absensi (check) --- */
    .lg-badge{--w:104px;--h:104px;--d:26px;--r:30px;
      --c-r:#065a43;--c-l:#08795a;--c-t:#34d399;--c-b:#04392b;--c-back:#086149}
    .lg-badge .lg-face--front{
      display:grid;place-items:center;
      background:radial-gradient(circle at 30% 25%,#6ee7b7 0%,var(--emerald-500) 38%,var(--emerald-700) 100%);
      box-shadow:inset 0 2px 0 rgba(255,255,255,.45),inset 0 -8px 16px rgba(0,0,0,.18);
    }
    .lg-badge svg{filter:drop-shadow(0 3px 2px rgba(0,0,0,.25))}

    /* --- 5. Fingerprint tile --- */
    .lg-finger{--w:78px;--h:78px;--d:18px;--r:20px;
      --c-r:#0b2232;--c-l:#11324a;--c-t:#2a5677;--c-b:#05121b;--c-back:#0d2637}
    .lg-finger .lg-face--front{display:grid;place-items:center;
      background:linear-gradient(160deg,#1d4561,#0d2637);border:1px solid rgba(110,231,183,.25);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.15)}
    .lg-scan{position:absolute;left:12%;right:12%;height:2px;top:20%;background:var(--emerald-400);
      box-shadow:0 0 10px 2px rgba(52,211,153,.8);animation:lg-scan 2.6s ease-in-out infinite}
    @keyframes lg-scan{50%{top:78%}}

    /* --- 6. Status chip --- */
    .lg-chip{--w:236px;--h:66px;--d:10px;--r:18px;
      --c-r:#cad6de;--c-l:#e3ebf0;--c-t:#f5f9fb;--c-b:#a7b7c2;--c-back:#dfe8ee}
    .lg-chip .lg-face--front{
      background:linear-gradient(160deg,rgba(255,255,255,.98),rgba(236,243,247,.98));
      display:flex;align-items:center;gap:12px;padding:0 14px;
      box-shadow:inset 0 1px 0 #fff;
    }
    .lg-chip-ic{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;flex:none;
      background:linear-gradient(135deg,var(--emerald-400),var(--emerald-700));box-shadow:0 4px 10px rgba(16,185,129,.4)}
    .lg-chip-t{font-size:12.5px;font-weight:800;color:var(--ink)}
    .lg-chip-s{font-size:10.5px;color:#6b7c88;font-weight:600;margin-top:2px}
    .lg-chip-s b{color:var(--emerald-600)}

    /* partikel kecil */
    .lg-dot{position:absolute;width:8px;height:8px;border-radius:50%;background:var(--emerald-400);
      box-shadow:0 0 12px 2px rgba(52,211,153,.7);animation:lg-float var(--dur,6s) ease-in-out var(--delay,0s) infinite}

    /* ============================================================
       PANEL KANAN — FORM GLASSMORPHISM
       ============================================================ */
    .lg-side{
      position:relative;overflow:hidden;isolation:isolate;
      display:grid;place-items:center;grid-template-columns:minmax(0,1fr);
      padding:clamp(24px,4vw,56px);
      background:
        radial-gradient(520px 420px at 92% 6%, rgba(16,185,129,.20), transparent 60%),
        radial-gradient(480px 420px at 0% 100%, rgba(24,56,80,.18), transparent 60%),
        linear-gradient(180deg,#f7fafb,#eef3f6);
    }
    .lg-blob{position:absolute;z-index:-1;border-radius:50%;filter:blur(40px);opacity:.75;pointer-events:none}
    .lg-blob--a{width:260px;height:260px;right:-60px;top:12%;background:linear-gradient(135deg,#6ee7b7,#10b981);animation:lg-breathe 12s ease-in-out infinite}
    .lg-blob--b{width:220px;height:220px;left:-50px;bottom:8%;background:linear-gradient(135deg,#183850,#3b82a6);opacity:.35;animation:lg-breathe 14s ease-in-out infinite reverse}

    .lg-card-wrap{width:100%;max-width:470px;perspective:1200px}
    .lg-card{
      --tx:0deg;--ty:0deg;--gx:50%;--gy:0%;
      position:relative;
      padding:clamp(22px,min(3.4vw,5vh),44px) clamp(24px,3.4vw,44px);
      border-radius:var(--radius-lg);
      background:linear-gradient(155deg,rgba(255,255,255,.82),rgba(255,255,255,.58));
      border:1px solid rgba(255,255,255,.9);
      backdrop-filter:blur(22px) saturate(160%);-webkit-backdrop-filter:blur(22px) saturate(160%);
      box-shadow:
        0 1px 0 rgba(255,255,255,.9) inset,
        0 -1px 0 rgba(15,31,44,.04) inset,
        0 2px 4px rgba(15,31,44,.04),
        0 12px 24px -6px rgba(15,31,44,.10),
        0 40px 80px -24px rgba(11,31,46,.28);
      transform:rotateX(var(--tx)) rotateY(var(--ty));
      transition:transform .5s var(--ease),box-shadow .5s var(--ease);
      animation:lg-in .9s var(--ease) both;
    }
    .lg-card::before{ /* glare yang mengikuti kursor */
      content:"";position:absolute;inset:0;border-radius:inherit;pointer-events:none;
      background:radial-gradient(420px circle at var(--gx) var(--gy),rgba(255,255,255,.55),transparent 45%);
      opacity:.7;mix-blend-mode:soft-light;
    }
    .lg-card::after{ /* aksen garis emerald di atas */
      content:"";position:absolute;left:36px;right:36px;top:-1px;height:3px;border-radius:0 0 4px 4px;
      background:linear-gradient(90deg,transparent,var(--emerald-500),transparent);
    }
    @keyframes lg-in{from{opacity:0;transform:translateY(24px) rotateX(8deg)}to{opacity:1}}

    .lg-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
      color:var(--emerald-700);background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.2);padding:6px 12px;border-radius:999px}
    .lg-eyebrow i{width:7px;height:7px;border-radius:50%;background:var(--emerald-500);box-shadow:0 0 0 0 rgba(16,185,129,.6);animation:lg-ping 2s infinite}
    @keyframes lg-ping{70%{box-shadow:0 0 0 8px rgba(16,185,129,0)}100%{box-shadow:0 0 0 0 rgba(16,185,129,0)}}
    .lg-title{margin:16px 0 8px;font-size:clamp(26px,2.5vw,34px);line-height:1.15;font-weight:800;letter-spacing:-.02em;color:var(--navy-900)}
    .lg-sub{margin:0 0 28px;color:var(--muted);font-size:15px;line-height:1.6}

    /* Alert error (opsional) */
    .lg-alert{display:flex;gap:10px;align-items:flex-start;margin:-8px 0 20px;padding:12px 14px;border-radius:14px;
      background:#fff1f1;border:1px solid #fecaca;color:#b42318;font-size:14px;font-weight:500;
      animation:lg-shake .5s var(--ease)}
    .lg-alert--success{background:#ecfdf5;border-color:#a7f3d0;color:#047857;animation:none}
    .lg-alert--info{background:#eff8ff;border-color:#bfdbfe;color:#1d4ed8;animation:none}
    .lg-alert--warning{background:#fffbeb;border-color:#fde68a;color:#b45309;animation:none}
    .lg-alert--danger,.lg-alert--error{background:#fff1f1;border-color:#fecaca;color:#b42318}
    .was-validated .lg-field:has(.lg-input:invalid){border-color:#ef4444;box-shadow:0 0 0 4px rgba(239,68,68,.12)}
    .was-validated .lg-field:has(.lg-input:invalid) .lg-ic{color:#ef4444}
    .lg-invalid{display:none;margin-top:6px;font-size:12.5px;font-weight:600;color:#dc2626}
    .was-validated .lg-group:has(.lg-input:invalid) .lg-invalid{display:block}
    @keyframes lg-shake{20%,60%{transform:translateX(-6px)}40%,80%{transform:translateX(6px)}}

    /* Field */
    .lg-group{margin-bottom:20px}
    .lg-label{display:block;margin-bottom:8px;font-size:14px;font-weight:700;color:var(--navy-800);transition:color .25s}
    .lg-field{
      position:relative;display:flex;align-items:stretch;height:56px;
      border-radius:16px;background:rgba(255,255,255,.85);
      border:1.5px solid var(--line);
      box-shadow:0 1px 2px rgba(15,31,44,.04),inset 0 1px 2px rgba(15,31,44,.03);
      transition:border-color .25s,box-shadow .35s var(--ease),transform .35s var(--ease),background .25s;
    }
    .lg-field:hover{border-color:#c2d1da}
    .lg-field:focus-within{
      border-color:var(--emerald-500);background:#fff;transform:translateY(-2px);
      box-shadow:0 0 0 4px rgba(16,185,129,.14),0 10px 22px -10px rgba(16,185,129,.45);
    }
    .lg-group:focus-within .lg-label{color:var(--emerald-700)}
    .lg-ic{
      width:54px;flex:none;display:grid;place-items:center;color:#71828e;
      border-right:1.5px solid var(--line);border-radius:14px 0 0 14px;
      transition:color .25s,background .3s,border-color .25s;
    }
    .lg-field:focus-within .lg-ic{color:#fff;border-color:transparent;
      background:linear-gradient(135deg,var(--emerald-500),var(--emerald-700))}
    .lg-ic svg{transition:transform .35s var(--ease)}
    .lg-field:focus-within .lg-ic svg{transform:scale(1.1)}
    .lg-input{
      flex:1;min-width:0;border:0;outline:0;background:transparent;
      padding:0 16px;font:500 16px/1 var(--font);color:var(--ink);
    }
    .lg-input::placeholder{color:#9aa8b2}
    .lg-input:-webkit-autofill{-webkit-box-shadow:0 0 0 40px #fff inset;-webkit-text-fill-color:var(--ink)}
    .lg-eye{
      width:54px;flex:none;border:0;background:transparent;cursor:pointer;color:#71828e;
      display:grid;place-items:center;border-left:1.5px solid var(--line);border-radius:0 14px 14px 0;
      transition:color .2s,background .2s;
    }
    .lg-eye:hover{color:var(--emerald-700);background:rgba(16,185,129,.07)}
    .lg-eye:focus-visible{outline:2px solid var(--emerald-500);outline-offset:-4px}
    .lg-eye .i-off{display:none}
    .lg-eye[aria-pressed="true"] .i-on{display:none}
    .lg-eye[aria-pressed="true"] .i-off{display:block}
    .lg-caps{display:none;align-items:center;gap:6px;margin-top:8px;font-size:12.5px;color:#b45309;font-weight:600}
    .lg-caps.show{display:flex}

    /* Tombol 3D */
    .lg-btn{
      position:relative;overflow:hidden;width:100%;height:58px;margin-top:8px;
      border:0;border-radius:16px;cursor:pointer;
      font:700 17px/1 var(--font);letter-spacing:.01em;color:#fff;
      display:flex;align-items:center;justify-content:center;gap:10px;
      background:linear-gradient(135deg,var(--emerald-500) 0%,var(--emerald-600) 55%,var(--emerald-700) 100%);
      box-shadow:
        inset 0 1px 0 rgba(255,255,255,.35),
        0 5px 0 var(--emerald-800),
        0 12px 24px -6px rgba(16,185,129,.55);
      transform:translateY(0);
      transition:transform .25s var(--ease),box-shadow .25s var(--ease),filter .25s;
    }
    .lg-btn::before{ /* kilau menyapu */
      content:"";position:absolute;top:0;bottom:0;left:-60%;width:45%;
      background:linear-gradient(100deg,transparent,rgba(255,255,255,.35),transparent);
      transform:skewX(-20deg);transition:left .7s var(--ease);
    }
    .lg-btn:hover{
      transform:translateY(-3px);filter:brightness(1.05);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.35),0 8px 0 var(--emerald-800),0 22px 34px -8px rgba(16,185,129,.6);
    }
    .lg-btn:hover::before{left:120%}
    .lg-btn:active{transform:translateY(4px);
      box-shadow:inset 0 1px 0 rgba(255,255,255,.25),0 1px 0 var(--emerald-800),0 6px 12px -4px rgba(53, 11, 135, 0.5)}
    .lg-btn:focus-visible{outline:3px solid rgba(16, 22, 185, 0.45);outline-offset:3px}
    .lg-btn svg{transition:transform .35s var(--ease)}
    .lg-btn:hover svg{transform:translateX(4px)}
    .lg-spin{display:none;width:20px;height:20px;border-radius:50%;border:2.5px solid rgba(255,255,255,.35);border-top-color:#fff;animation:lg-rot .7s linear infinite}
    @keyframes lg-rot{to{transform:rotate(360deg)}}
    .lg-btn.is-loading .lg-spin{display:block}
    .lg-btn.is-loading .lg-btn-ic{display:none}

    .lg-foot{margin-top:26px;padding-top:20px;border-top:1px dashed #d5dfe5;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;font-size:12.5px;color:#7a8b97}
    .lg-secure{display:inline-flex;align-items:center;gap:6px;font-weight:600;color:var(--emerald-700)}

    .lg-mobile-brand{display:none}

    /* ============================================================
       RESPONSIF
       ============================================================ */

    /* Tablet & bawah: satu kolom, hero di atas */
    @media (max-width:991.98px){
      .lg-shell{grid-template-columns:minmax(0,1fr)}
      .lg-hero{padding:28px 28px 0;min-height:auto}
      .lg-headline{font-size:clamp(26px,5vw,38px);max-width:18ch;margin-top:22px}
      .lg-scene{min-height:330px;flex:none;height:330px;margin-top:-10px}
      .lg-stage{--s:.66}
      .lg-info{display:none}
      .lg-side{padding:0 20px 40px;background:linear-gradient(180deg,var(--navy-950) 0,var(--navy-950) 70px,#eef3f6 70px)}
      .lg-card-wrap{margin-top:-40px;max-width:560px}
      .lg-blob--a{top:auto;bottom:20%}
    }
    @media (max-width:575.98px){
      .lg-hero{padding:22px 20px 0}
      .lg-logo{width:50px;height:50px}
      .lg-brand-name{font-size:20px}
      .lg-brand-sub{font-size:13px}
      .lg-headline{font-size:24px;margin-top:16px}
      .lg-scene{height:280px;min-height:280px;margin-top:-6px}
      .lg-stage{--s:.5;--sx:-34px;--sy:-30px}
      .lg-card-wrap{margin-top:-14px}
      .lg-side{padding:0 14px 28px}
      .lg-card{padding:26px 20px;border-radius:22px}
      .lg-sub{font-size:14px;margin-bottom:22px}
      .lg-field{height:54px}
    }
    @media (max-width:374px){
      .lg-stage{--s:.44;--sx:-40px}
      .lg-scene{height:220px;min-height:220px}
    }
    /* Layar pendek (laptop 768px tinggi) */
    @media (min-width:992px) and (max-height:760px){
      .lg-headline{font-size:clamp(28px,2.8vw,40px);margin-top:24px}
      .lg-card{padding:30px 34px}
      .lg-title{margin-top:12px}
      .lg-sub{margin-bottom:20px}
      .lg-group{margin-bottom:16px}
      .lg-foot{margin-top:20px;padding-top:16px}
      .lg-info{padding:12px 16px;font-size:13.5px}
    }
    @media (min-width:992px) and (max-height:640px){
      .lg-side{padding-top:16px;padding-bottom:16px}
      .lg-card{padding:20px 30px}
      .lg-eyebrow{display:none}
      .lg-title{margin:0 0 4px;font-size:24px}
      .lg-sub{font-size:13.5px;margin-bottom:14px}
      .lg-label{margin-bottom:5px;font-size:13px}
      .lg-field{height:46px;border-radius:13px}
      .lg-group{margin-bottom:12px}
      .lg-btn{height:48px;font-size:16px}
      .lg-foot{margin-top:14px;padding-top:12px}
      .lg-alert{margin:-4px 0 12px;padding:9px 12px;font-size:13px}
      .lg-logo{width:48px;height:48px}
      .lg-brand-name{font-size:20px}
      .lg-info{display:none}
    }

    /* Hormati preferensi "kurangi animasi" */
    @media (prefers-reduced-motion:reduce){
      *,*::before,*::after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important}
    }
    /* =========================================================
       FIT 1 LAYAR (tanpa scroll) - HP & Desktop
       Tempel di paling bawah tag style (sebelum tag penutupnya)
       ========================================================= */

    /* Kunci tinggi halaman = tinggi layar di semua perangkat */
    html,body{height:100%;overflow:hidden}
    .lg-shell{height:100vh;height:100dvh;min-height:0}

    /* ---------- HP & Tablet (< 992px) ---------- */
    @media (max-width:991.98px){
      /* baris atas (hero 3D) mengisi sisa ruang, baris bawah (form) setinggi isinya */
      .lg-shell{grid-template-rows:minmax(0,1fr) auto}
      .lg-hero{padding:14px 20px 0;min-height:0}
      .lg-logo{width:40px;height:40px}
      .lg-brand{gap:12px}
      .lg-brand-name{font-size:18px}
      .lg-brand-sub{font-size:12px;margin-top:1px}
      .lg-headline{font-size:clamp(18px,2.8dvh,30px);margin-top:10px;max-width:none}
      .lg-scene{flex:1;height:auto;min-height:0;margin:0}
      .lg-stage{--s:.32;--sx:0px;--sy:0px}

      .lg-side{padding:0 14px 14px;overflow:visible;z-index:2;
        background:linear-gradient(180deg,var(--navy-950) 0,var(--navy-950) 30px,#eef3f6 30px)}
      .lg-card-wrap{margin-top:-30px;max-width:520px}
      .lg-card{padding:18px 20px;border-radius:20px;animation:none}
      .lg-eyebrow{display:none}
      .lg-title{font-size:22px;margin:0 0 4px}
      .lg-sub{font-size:13px;margin-bottom:12px;line-height:1.45}
      .lg-alert{margin:0 0 10px;padding:8px 12px;font-size:13px}
      .lg-group{margin-bottom:10px}
      .lg-label{font-size:13px;margin-bottom:5px}
      .lg-field{height:46px;border-radius:13px}
      .lg-ic,.lg-eye{width:46px}
      .lg-btn{height:48px;margin-top:6px;font-size:16px}
      .lg-foot{margin-top:12px;padding-top:10px;font-size:11.5px}
    }
    /* Skala ilustrasi 3D mengikuti tinggi layar HP */
    @media (max-width:991.98px) and (min-height:770px){ .lg-stage{--s:.42} }
    @media (max-width:991.98px) and (min-height:840px){ .lg-stage{--s:.52} }
    @media (max-width:991.98px) and (min-height:900px){ .lg-stage{--s:.58} }
    @media (min-width:600px) and (max-width:991.98px) and (min-height:900px){ .lg-stage{--s:.85} }
    /* HP pendek (mis. iPhone SE) */
    @media (max-width:991.98px) and (max-height:700px){
      .lg-headline{font-size:17px;margin-top:8px}
      .lg-foot{display:none}
      .lg-sub{display:none}
    }
    /* HP landscape: sembunyikan scene 3D, fokus ke form */
    @media (max-width:991.98px) and (max-height:500px){
      .lg-shell{grid-template-rows:auto minmax(0,1fr)}
      .lg-scene,.lg-headline{display:none}
      .lg-hero{padding:10px 20px}
      .lg-side{align-items:start;overflow:auto}
      .lg-card-wrap{margin-top:0}
    }
    /* =========================================================
       LAYOUT SATU KOLOM (semua ukuran layar)
       Tempel di paling bawah tag style, SETELAH blok "FIT 1 LAYAR"
       ========================================================= */
    .lg-shell{
      grid-template-columns:minmax(0,1fr);
      grid-template-rows:minmax(0,1fr) auto;   /* atas: hero 3D, bawah: form */
      background:linear-gradient(180deg,var(--navy-900),var(--navy-950));
    }
    .lg-hero{
      align-items:center;text-align:center;
      padding:clamp(14px,3vh,32px) 20px 0;min-height:0;
    }
    .lg-brand{justify-content:center;text-align:left}
    .lg-headline{max-width:none;font-size:clamp(18px,3.2vh,34px);margin-top:clamp(8px,1.6vh,18px)}
    .lg-headline br{display:none}
    .lg-scene{flex:1;width:100%;height:auto;min-height:0;margin:clamp(8px,2.4vh,24px) 0 0}
    .lg-stage{--sx:0px;--sy:clamp(10px,2.5vh,26px)}
    .lg-info{display:none}
    .lg-hero::after{display:none}

    .lg-side{
      overflow:visible;z-index:2;
      padding:0 16px clamp(14px,3vh,32px);
      background:linear-gradient(180deg,transparent 0,transparent 40px,#eef3f6 40px);
    }
    .lg-card-wrap{max-width:460px;margin-top:-40px}
    .lg-card{padding:clamp(18px,2.6vh,30px) clamp(20px,3vw,32px);border-radius:22px}
    .lg-eyebrow{display:none}
    .lg-title{text-align:center;font-size:clamp(20px,2.8vh,26px);margin:0 0 4px}
    .lg-sub{text-align:center;font-size:13.5px;margin-bottom:clamp(10px,2vh,20px)}
    .lg-group{margin-bottom:clamp(8px,1.6vh,16px)}
    .lg-field{height:clamp(44px,5.6vh,52px)}
    .lg-btn{height:clamp(46px,5.8vh,54px)}
    .lg-foot{margin-top:clamp(10px,1.8vh,18px);padding-top:clamp(8px,1.4vh,14px)}
    .lg-blob{display:none}

    /* Layar pendek: sembunyikan elemen tambahan agar tetap 1 layar */
    @media (max-height:700px){
      .lg-foot,.lg-sub{display:none}
    }
    /* HP landscape / layar sangat pendek: tanpa ilustrasi 3D */
    @media (max-height:500px){
      .lg-shell{grid-template-rows:auto minmax(0,1fr)}
      .lg-scene,.lg-headline{display:none}
      .lg-hero{padding:10px 20px}
      .lg-side{align-items:start;overflow:auto;background:#eef3f6}
      .lg-card-wrap{margin-top:0}
    }
    /* =========================================================
       LATAR GELAP PENUH (bagian bawah ikut gelap seperti atas)
       Tempel di paling bawah tag style, SETELAH blok "LAYOUT SATU KOLOM"
       ========================================================= */
    .lg-shell{
      position:relative;isolation:isolate;overflow:hidden;
      background:
        radial-gradient(900px 520px at 80% 45%, rgba(16,185,129,.22), transparent 60%),
        radial-gradient(700px 480px at 12% 30%, rgba(56,189,248,.08), transparent 60%),
        radial-gradient(800px 420px at 50% 100%, rgba(16,185,129,.18), transparent 65%),
        linear-gradient(170deg,var(--navy-800) 0%,var(--navy-900) 45%,var(--navy-950) 100%);
    }
    /* grid lantai 3D membentang sampai bawah layar */
    .lg-shell::before{
      content:"";position:absolute;z-index:-1;pointer-events:none;
      left:-40%;right:-40%;bottom:-6%;height:62%;
      background-image:
        linear-gradient(rgba(110,231,183,.14) 1px,transparent 1px),
        linear-gradient(90deg,rgba(110,231,183,.14) 1px,transparent 1px);
      background-size:60px 60px;
      transform:perspective(760px) rotateX(62deg);transform-origin:center top;
      -webkit-mask-image:linear-gradient(to bottom,transparent 0%,#000 25%,#000 70%,transparent 100%);
              mask-image:linear-gradient(to bottom,transparent 0%,#000 25%,#000 70%,transparent 100%);
    }
    .lg-hero{background:transparent;overflow:visible}
    .lg-hero::before{display:none}
    .lg-side{background:transparent !important}

    /* kartu form "melayang" di atas latar gelap */
    .lg-card-wrap{position:relative}
    .lg-card-wrap::before{           /* cahaya emerald di belakang kartu */
      content:"";position:absolute;z-index:-1;inset:10% -8% -12%;
      border-radius:50%;filter:blur(50px);
      background:radial-gradient(closest-side,rgba(16,185,129,.45),transparent);
      pointer-events:none;
    }
    .lg-card{
      background:linear-gradient(155deg,rgba(255,255,255,.96),rgba(236,244,247,.90));
      border:1px solid rgba(255,255,255,.65);
      box-shadow:
        inset 0 1px 0 #fff,
        0 0 0 1px rgba(110,231,183,.12),
        0 24px 50px -12px rgba(0,0,0,.55),
        0 50px 100px -30px rgba(0,0,0,.6),
        0 0 70px -20px rgba(16,185,129,.45);
    }
    .lg-card::after{left:28px;right:28px;height:3px;
      background:linear-gradient(90deg,transparent,var(--emerald-400),transparent);
      box-shadow:0 0 14px rgba(52,211,153,.8)}
    /* =========================================================
       OBJEK 3D MELAYANG DI BELAKANG KARTU FORM
       Tempel di paling bawah tag style, SETELAH blok "LATAR GELAP PENUH"
       ========================================================= */
    .lg-shell{grid-template-rows:auto minmax(0,1fr)}
    .lg-side{overflow:visible !important;align-items:center}
    .lg-hero{position:relative;z-index:5}            /* logo & judul selalu di atas objek */
    .lg-card-wrap{position:relative;isolation:isolate;margin-top:0;perspective:none}
    .lg-card-wrap::before{z-index:-2}
    .lg-card{position:relative;z-index:1}

    /* titik pusat scene = titik tengah kartu */
    .lg-card-wrap .lg-scene{
      position:absolute;left:50%;top:50%;width:0;height:0;min-height:0;margin:0;
      z-index:-1;display:block;perspective:1400px;perspective-origin:50% 50%;
    }
    .lg-stage{--s:1 !important;--sx:0px !important;--sy:0px !important}
    .lg-shadow{display:none}

    /* posisi tiap objek di sekeliling kartu (koordinat panggung 560x470, pusat = 280,235) */
    .lg-obj:has(.lg-cal)   {transform:translate3d(-190px,-70px,-60px) rotateY(10deg) rotateZ(-4deg) !important}
    .lg-obj:has(.lg-finger){transform:translate3d(-40px,-120px,20px) rotateY(14deg) !important}
    .lg-obj:has(.lg-idcard){transform:translate3d(-270px,215px,40px) rotateY(20deg) rotateZ(-8deg) !important}
    .lg-obj:has(.lg-clock) {transform:translate3d(440px,-20px,40px) rotateY(-14deg) rotateX(4deg) !important}
    .lg-obj:has(.lg-badge) {transform:translate3d(590px,150px,90px) rotateY(-24deg) rotateX(8deg) !important}
    .lg-obj:has(.lg-chip)  {transform:translate3d(450px,340px,70px) rotateY(-12deg) rotateX(6deg) !important}

    /* gerakan melayang JAUH: atur besarnya lewat --jarak (1 = sedang, 2 = jauh, 3 = sangat jauh) */
    .lg-stage{--jarak:2.4}
    .lg-floater{
      animation-name:lg-drift !important;
      animation-duration:calc(var(--dur,7s) * 1.5) !important;   /* lebih lambat agar tetap halus */
      animation-timing-function:ease-in-out !important;
    }
    @keyframes lg-drift{
      0%,100%{transform:translate3d(0,0,0) rotateX(0) rotateY(0) rotateZ(0)}
      20%{transform:translate3d(calc(22px * var(--jarak)),calc(-14px * var(--jarak)),calc(14px * var(--jarak))) rotateY(8deg) rotateZ(var(--tilt,1deg))}
      45%{transform:translate3d(calc(8px * var(--jarak)),calc(-34px * var(--jarak)),calc(-10px * var(--jarak))) rotateX(10deg) rotateY(-6deg)}
      70%{transform:translate3d(calc(-24px * var(--jarak)),calc(-16px * var(--jarak)),calc(18px * var(--jarak))) rotateY(-10deg) rotateZ(calc(var(--tilt,1deg) * -2))}
      85%{transform:translate3d(calc(-12px * var(--jarak)),calc(6px * var(--jarak)),0) rotateX(-4deg)}
    }

    /* ukuran objek per layar */
    @media (max-width:1300px){ .lg-stage{--s:.85 !important} }
    @media (max-height:700px){ .lg-stage{--s:.8 !important} }
    @media (max-width:991.98px){
      .lg-stage{--s:.55 !important;--jarak:2}
      .lg-card-wrap{margin-top:0}
      .lg-side{padding:0 16px 16px}
    }
    @media (max-width:420px){ .lg-stage{--s:.48 !important} }

    /* HP: objek mengintip dari atas & bawah kartu */
    @media (max-width:767.98px){
      .lg-obj:has(.lg-cal)   {transform:translate3d(150px,-390px,-60px) rotateY(6deg) rotateZ(-3deg) !important}
      .lg-obj:has(.lg-finger){transform:translate3d(40px,-420px,30px) rotateY(14deg) !important}
      .lg-obj:has(.lg-idcard){transform:translate3d(-120px,-320px,40px) rotateY(18deg) rotateZ(-12deg) !important}
      .lg-obj:has(.lg-clock) {transform:translate3d(420px,-350px,50px) rotateY(-14deg) rotateZ(6deg) !important}
      .lg-obj:has(.lg-badge) {transform:translate3d(560px,-250px,90px) rotateY(-24deg) !important}
      .lg-obj:has(.lg-chip)  {transform:translate3d(40px,690px,70px) rotateX(6deg) rotateZ(-3deg) !important}
      .lg-lanyard{display:none}
      .lg-side{align-items:end;padding-bottom:max(48px,7dvh)}
    }
    /* =========================================================
       KOTA INDUSTRI DI BAGIAN BAWAH (gedung, pabrik, asap, truk)
       Tempel di paling bawah tag style
       ========================================================= */
    .lg-city{
      position:absolute;left:0;right:0;bottom:0;z-index:0;pointer-events:none;
      height:clamp(150px,34vh,330px);
    }
    .lg-city svg{display:block;width:100%;height:100%}
    .lg-hero,.lg-side{position:relative}
    .lg-side{z-index:2}
    /* parallax: lapisan bergerak beda kecepatan mengikuti mouse */
    .lg-city-far {transform:translateX(calc(var(--px,0) * -12px));transition:transform .2s linear}
    .lg-city-mid {transform:translateX(calc(var(--px,0) * -26px));transition:transform .2s linear}
    .lg-city-near{transform:translateX(calc(var(--px,0) * -44px));transition:transform .2s linear}
    /* asap cerobong */
    .lg-smoke circle{opacity:0;transform-box:fill-box;transform-origin:center;animation:lg-smoke 5s ease-out infinite}
    @keyframes lg-smoke{
      0%{opacity:0;transform:translate(0,0) scale(.5)}
      15%{opacity:.22}
      100%{opacity:0;transform:translate(26px,-70px) scale(2.6)}
    }
    /* lampu jendela berkedip & lampu merah menara */
    .lg-win{animation:lg-win 6s ease-in-out infinite}
    @keyframes lg-win{0%,100%{opacity:.9}45%{opacity:.15}55%{opacity:.15}}
    .lg-blink-r{animation:lg-blink-r 1.8s steps(1) infinite}
    @keyframes lg-blink-r{50%{opacity:.15}}
    /* truk lewat & marka jalan bergerak */
    .lg-truck{animation:lg-truck 26s linear infinite}
    @keyframes lg-truck{from{transform:translateX(-80px)}to{transform:translateX(1680px)}}
    .lg-road{animation:lg-road 1.4s linear infinite}
    @keyframes lg-road{to{stroke-dashoffset:-32}}
    @media (max-width:991.98px){ .lg-city{height:clamp(110px,22dvh,200px)} }
  </style>
</head>
<body>

<main class="lg-shell">

  <!-- Kota industri: gedung & pabrik di bagian bawah (dekorasi) -->
  <div class="lg-city" aria-hidden="true"><svg viewBox="0 0 1600 260" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg"><defs>
<linearGradient id="cFar" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#173a52"/><stop offset="1" stop-color="#0c2232"/></linearGradient>
<linearGradient id="cFront" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1d4a66"/><stop offset="1" stop-color="#0d2536"/></linearGradient>
<linearGradient id="cSide" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#10293b"/><stop offset="1" stop-color="#071521"/></linearGradient>
<linearGradient id="cRoof" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#2d6a86"/><stop offset="1" stop-color="#1c4a63"/></linearGradient>
<linearGradient id="cNear" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1a4660"/><stop offset="1" stop-color="#0a1e2c"/></linearGradient>
<linearGradient id="cTank" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#0d2536"/><stop offset=".35" stop-color="#3b7f9c"/><stop offset=".6" stop-color="#1d4a66"/><stop offset="1" stop-color="#081a27"/></linearGradient>
<linearGradient id="cChim" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#0d2536"/><stop offset=".45" stop-color="#2f6f8c"/><stop offset="1" stop-color="#081a27"/></linearGradient>
<linearGradient id="cGround" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0b2030" stop-opacity="0"/><stop offset=".55" stop-color="#081824" stop-opacity=".85"/><stop offset="1" stop-color="#06141f"/></linearGradient>
<radialGradient id="cGlow" cx=".5" cy="1" r=".6"><stop offset="0" stop-color="#10b981" stop-opacity=".35"/><stop offset="1" stop-color="#10b981" stop-opacity="0"/></radialGradient>
</defs><rect x="0" y="80" width="1600" height="180" fill="url(#cGlow)"/><g class="lg-city-far" opacity=".55"><rect x="-20" y="171" width="58" height="89" fill="url(#cFar)"/><rect x="0" y="181" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="26" y="181" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="26" y="197" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="26" y="213" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="-13" y="245" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="13" y="245" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="34" y="137" width="56" height="123" fill="url(#cFar)"/><rect x="41" y="147" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="54" y="147" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="54" y="179" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="67" y="179" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="80" y="243" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="96" y="171" width="59" height="89" fill="url(#cFar)"/><rect x="142" y="181" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="142" y="213" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="103" y="229" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="142" y="229" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="160" y="77" width="62" height="183" fill="url(#cFar)"/><rect x="180" y="87" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="206" y="87" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="167" y="103" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="180" y="103" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="206" y="103" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="206" y="119" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="193" y="167" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="206" y="167" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="180" y="199" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="193" y="231" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="217" y="109" width="68" height="151" fill="url(#cFar)"/><rect x="276" y="119" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="237" y="135" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="237" y="151" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="263" y="167" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="263" y="183" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="250" y="231" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="288" y="90" width="89" height="170" fill="url(#cFar)"/><rect x="321" y="116" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="334" y="116" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="360" y="164" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="360" y="180" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="321" y="212" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="334" y="212" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="347" y="212" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="308" y="228" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="308" y="244" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="321" y="244" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="377" y="85" width="50" height="175" fill="url(#cFar)"/><rect x="397" y="95" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="410" y="127" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="397" y="175" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="410" y="175" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="410" y="207" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="384" y="223" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="410" y="223" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="384" y="239" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="433" y="77" width="44" height="183" fill="url(#cFar)"/><rect x="440" y="215" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="453" y="215" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="440" y="231" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="466" y="231" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="454" y="55" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="455" cy="54" r="2.4" fill="#f87171"/><rect x="482" y="106" width="79" height="154" fill="url(#cFar)"/><rect x="515" y="116" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="489" y="132" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="515" y="132" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="489" y="164" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="541" y="180" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="528" y="196" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="559" y="109" width="39" height="151" fill="url(#cFar)"/><rect x="566" y="119" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="579" y="151" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="566" y="167" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="579" y="199" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="600" y="164" width="86" height="96" fill="url(#cFar)"/><rect x="633" y="174" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="659" y="174" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="607" y="190" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="607" y="206" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="646" y="238" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="659" y="238" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="672" y="238" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="684" y="170" width="65" height="90" fill="url(#cFar)"/><rect x="691" y="180" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="730" y="196" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="717" y="212" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="730" y="228" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="715" y="148" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="716" cy="147" r="2.4" fill="#f87171"/><rect x="747" y="107" width="70" height="153" fill="url(#cFar)"/><rect x="780" y="117" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="806" y="117" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="767" y="133" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="780" y="133" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="806" y="165" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="780" y="181" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="793" y="197" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="806" y="229" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="754" y="245" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="780" y="245" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="821" y="103" width="72" height="157" fill="url(#cFar)"/><rect x="867" y="113" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="841" y="129" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="867" y="161" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="841" y="177" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="880" y="193" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="867" y="209" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="867" y="241" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="888" y="126" width="90" height="134" fill="url(#cFar)"/><rect x="908" y="152" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="947" y="152" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="895" y="184" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="908" y="184" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="960" y="184" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="934" y="200" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="895" y="216" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="932" y="104" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="933" cy="103" r="2.4" fill="#f87171"/><rect x="973" y="84" width="41" height="176" fill="url(#cFar)"/><rect x="980" y="110" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="993" y="158" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="993" y="206" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="993" y="238" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1015" y="74" width="41" height="186" fill="url(#cFar)"/><rect x="1035" y="84" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1022" y="180" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1035" y="180" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1035" y="244" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1034" y="52" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="1035" cy="51" r="2.4" fill="#f87171"/><rect x="1051" y="147" width="49" height="113" fill="url(#cFar)"/><rect x="1084" y="173" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1095" y="76" width="55" height="184" fill="url(#cFar)"/><rect x="1128" y="102" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1141" y="102" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1102" y="134" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1141" y="150" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1102" y="166" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1115" y="198" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1141" y="214" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1141" y="230" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1102" y="246" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1121" y="54" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="1122" cy="53" r="2.4" fill="#f87171"/><rect x="1153" y="189" width="38" height="71" fill="url(#cFar)"/><rect x="1171" y="167" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="1172" cy="166" r="2.4" fill="#f87171"/><rect x="1191" y="107" width="83" height="153" fill="url(#cFar)"/><rect x="1211" y="117" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1237" y="133" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1224" y="197" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1198" y="213" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1211" y="213" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1224" y="213" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1211" y="245" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1231" y="85" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="1232" cy="84" r="2.4" fill="#f87171"/><rect x="1268" y="155" width="43" height="105" fill="url(#cFar)"/><rect x="1275" y="165" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1275" y="213" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1288" y="133" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="1289" cy="132" r="2.4" fill="#f87171"/><rect x="1315" y="139" width="87" height="121" fill="url(#cFar)"/><rect x="1322" y="149" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1335" y="149" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1348" y="149" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1361" y="181" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1348" y="197" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1374" y="245" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1399" y="182" width="64" height="78" fill="url(#cFar)"/><rect x="1445" y="192" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1419" y="208" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1432" y="208" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1406" y="240" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1419" y="240" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1430" y="160" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="1431" cy="159" r="2.4" fill="#f87171"/><rect x="1465" y="105" width="87" height="155" fill="url(#cFar)"/><rect x="1485" y="147" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1472" y="163" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1498" y="163" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1511" y="163" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1524" y="179" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1498" y="195" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1524" y="195" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1498" y="211" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1472" y="227" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1498" y="227" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1524" y="227" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1507" y="83" width="2" height="22" fill="#173a52"/><circle class="lg-blink-r" cx="1508" cy="82" r="2.4" fill="#f87171"/><rect x="1546" y="127" width="88" height="133" fill="url(#cFar)"/><rect x="1566" y="137" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1579" y="137" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1553" y="153" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1566" y="153" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1618" y="185" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1553" y="217" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1566" y="217" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1618" y="217" width="5" height="7" fill="#6ee7b7" opacity=".35"/><rect x="1592" y="233" width="5" height="7" fill="#6ee7b7" opacity=".35"/></g><g class="lg-city-mid"><polygon points="320,110 338,100 338,260 320,260" fill="url(#cSide)"/><polygon points="250,110 268,100 338,100 320,110" fill="url(#cRoof)"/><rect x="250" y="110" width="70" height="150" fill="url(#cFront)"/><rect x="250" y="110" width="70" height="2" fill="#6ee7b7" opacity=".35"/><rect x="258" y="122" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="270" y="122" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-0s"/><rect x="282" y="122" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="294" y="122" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-6s"/><rect x="306" y="122" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-2s"/><rect x="258" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="270" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="282" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="294" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="306" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><polygon points="325,134 332,130 332,138 325,142" fill="#6ee7b7" opacity=".18"/><rect class="lg-win" x="258" y="152" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-3s"/><rect x="270" y="152" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect x="282" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="294" y="152" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-8s"/><rect x="306" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="258" y="167" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-6s"/><rect x="270" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="282" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="294" y="167" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="306" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="258" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="270" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="282" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="294" y="182" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="306" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="258" y="197" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="270" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="282" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="294" y="197" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-6s"/><rect x="306" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><polygon points="325,194 332,190 332,198 325,202" fill="#6ee7b7" opacity=".18"/><rect x="258" y="212" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="270" y="212" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="282" y="212" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-2s"/><rect x="294" y="212" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="306" y="212" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-4s"/><polygon points="325,209 332,205 332,213 325,217" fill="#6ee7b7" opacity=".18"/><rect x="258" y="227" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="270" y="227" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="282" y="227" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="294" y="227" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-8s"/><rect x="306" y="227" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-3s"/><polygon points="325,224 332,220 332,228 325,232" fill="#6ee7b7" opacity=".18"/><rect x="258" y="242" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="270" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="282" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="294" y="242" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="306" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><polygon points="384,145 402,135 402,260 384,260" fill="url(#cSide)"/><polygon points="330,145 348,135 402,135 384,145" fill="url(#cRoof)"/><rect x="330" y="145" width="54" height="115" fill="url(#cFront)"/><rect x="330" y="145" width="54" height="2" fill="#6ee7b7" opacity=".35"/><rect x="338" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="350" y="157" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-6s"/><rect x="362" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="374" y="157" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-9s"/><polygon points="389,154 396,150 396,158 389,162" fill="#6ee7b7" opacity=".18"/><rect class="lg-win" x="338" y="172" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-3s"/><rect x="350" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect x="362" y="172" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-4s"/><rect x="374" y="172" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="338" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="350" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="362" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-6s"/><rect x="374" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="338" y="202" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect class="lg-win" x="350" y="202" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="362" y="202" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-8s"/><rect x="374" y="202" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-9s"/><polygon points="389,199 396,195 396,203 389,207" fill="#6ee7b7" opacity=".18"/><rect x="338" y="217" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-2s"/><rect x="350" y="217" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><rect x="362" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="374" y="217" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-4s"/><polygon points="389,214 396,210 396,218 389,222" fill="#6ee7b7" opacity=".18"/><rect class="lg-win" x="338" y="232" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-8s"/><rect x="350" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="362" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="374" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><polygon points="770,85 788,75 788,260 770,260" fill="url(#cSide)"/><polygon points="690,85 708,75 788,75 770,85" fill="url(#cRoof)"/><rect x="690" y="85" width="80" height="175" fill="url(#cFront)"/><rect x="690" y="85" width="80" height="2" fill="#6ee7b7" opacity=".35"/><rect x="698" y="97" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-0s"/><rect class="lg-win" x="710" y="97" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-2s"/><rect class="lg-win" x="722" y="97" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-1s"/><rect x="734" y="97" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><rect x="746" y="97" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><rect x="758" y="97" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="698" y="112" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-4s"/><rect x="710" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="722" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="734" y="112" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><rect x="746" y="112" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-2s"/><rect class="lg-win" x="758" y="112" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-3s"/><rect x="698" y="127" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-4s"/><rect x="710" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="722" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="734" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="746" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="758" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><polygon points="775,124 782,120 782,128 775,132" fill="#6ee7b7" opacity=".18"/><rect x="698" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="710" y="142" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-3s"/><rect x="722" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="734" y="142" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><rect x="746" y="142" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-8s"/><rect x="758" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="698" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="710" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="722" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="734" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="746" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="758" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><polygon points="775,154 782,150 782,158 775,162" fill="#6ee7b7" opacity=".18"/><rect class="lg-win" x="698" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-2s"/><rect class="lg-win" x="710" y="172" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-0s"/><rect class="lg-win" x="722" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect x="734" y="172" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="746" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="758" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-8s"/><rect x="698" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-6s"/><rect x="710" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="722" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="734" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="746" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="758" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><polygon points="775,184 782,180 782,188 775,192" fill="#6ee7b7" opacity=".18"/><rect x="698" y="202" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-5s"/><rect x="710" y="202" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-5s"/><rect x="722" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="734" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="746" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="758" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><polygon points="775,199 782,195 782,203 775,207" fill="#6ee7b7" opacity=".18"/><rect x="698" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="710" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="722" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="734" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="746" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect class="lg-win" x="758" y="217" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><polygon points="775,214 782,210 782,218 775,222" fill="#6ee7b7" opacity=".18"/><rect x="698" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="710" y="232" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="722" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="734" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="746" y="232" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-4s"/><rect x="758" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><polygon points="775,229 782,225 782,233 775,237" fill="#6ee7b7" opacity=".18"/><polygon points="840,140 858,130 858,260 840,260" fill="url(#cSide)"/><polygon points="780,140 798,130 858,130 840,140" fill="url(#cRoof)"/><rect x="780" y="140" width="60" height="120" fill="url(#cFront)"/><rect x="780" y="140" width="60" height="2" fill="#6ee7b7" opacity=".35"/><rect x="788" y="152" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="800" y="152" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="812" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="824" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><polygon points="845,149 852,145 852,153 845,157" fill="#6ee7b7" opacity=".18"/><rect x="788" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="800" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="812" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="824" y="167" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-6s"/><rect x="788" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="800" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="812" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="824" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="788" y="197" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-2s"/><rect x="800" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="812" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="824" y="197" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-4s"/><rect x="788" y="212" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><rect x="800" y="212" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="812" y="212" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-9s"/><rect x="824" y="212" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><rect x="788" y="227" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="800" y="227" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><rect x="812" y="227" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-1s"/><rect x="824" y="227" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><polygon points="845,224 852,220 852,228 845,232" fill="#6ee7b7" opacity=".18"/><rect x="788" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="800" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect class="lg-win" x="812" y="242" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-1s"/><rect x="824" y="242" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><polygon points="845,239 852,235 852,243 845,247" fill="#6ee7b7" opacity=".18"/><polygon points="952,55 970,45 970,260 952,260" fill="url(#cSide)"/><polygon points="860,55 878,45 970,45 952,55" fill="url(#cRoof)"/><rect x="860" y="55" width="92" height="205" fill="url(#cFront)"/><rect x="860" y="55" width="92" height="2" fill="#6ee7b7" opacity=".35"/><rect x="868" y="67" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="880" y="67" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="892" y="67" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="904" y="67" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="916" y="67" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-0s"/><rect x="928" y="67" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="940" y="67" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="868" y="82" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="880" y="82" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="892" y="82" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="904" y="82" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="916" y="82" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="928" y="82" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="940" y="82" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="868" y="97" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="880" y="97" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><rect x="892" y="97" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-8s"/><rect x="904" y="97" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="916" y="97" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="928" y="97" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="940" y="97" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><polygon points="957,94 964,90 964,98 957,102" fill="#6ee7b7" opacity=".18"/><rect x="868" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="880" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="892" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="904" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="916" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="928" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="940" y="112" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="868" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="880" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="892" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect class="lg-win" x="904" y="127" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-4s"/><rect x="916" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="928" y="127" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-6s"/><rect x="940" y="127" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="868" y="142" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-6s"/><rect x="880" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="892" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="904" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="916" y="142" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-3s"/><rect x="928" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="940" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><polygon points="957,139 964,135 964,143 957,147" fill="#6ee7b7" opacity=".18"/><rect x="868" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="880" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="892" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="904" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="916" y="157" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-4s"/><rect x="928" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="940" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><polygon points="957,154 964,150 964,158 957,162" fill="#6ee7b7" opacity=".18"/><rect x="868" y="172" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="880" y="172" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-5s"/><rect x="892" y="172" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="904" y="172" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="916" y="172" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="928" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-6s"/><rect x="940" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="868" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><rect class="lg-win" x="880" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="892" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="904" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="916" y="187" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="928" y="187" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-6s"/><rect x="940" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="868" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="880" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="892" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="904" y="202" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-8s"/><rect x="916" y="202" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="928" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="940" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><polygon points="957,199 964,195 964,203 957,207" fill="#6ee7b7" opacity=".18"/><rect x="868" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="880" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="892" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="904" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="916" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="928" y="217" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><rect x="940" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="868" y="232" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-1s"/><rect x="880" y="232" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect class="lg-win" x="892" y="232" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="904" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="916" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="928" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="940" y="232" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-2s"/><polygon points="957,229 964,225 964,233 957,237" fill="#6ee7b7" opacity=".18"/><polygon points="1023,120 1041,110 1041,260 1023,260" fill="url(#cSide)"/><polygon points="965,120 983,110 1041,110 1023,120" fill="url(#cRoof)"/><rect x="965" y="120" width="58" height="140" fill="url(#cFront)"/><rect x="965" y="120" width="58" height="2" fill="#6ee7b7" opacity=".35"/><rect x="973" y="132" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="985" y="132" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-8s"/><rect x="997" y="132" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="1009" y="132" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-4s"/><rect x="973" y="147" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="985" y="147" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-5s"/><rect x="997" y="147" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="1009" y="147" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="973" y="162" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="985" y="162" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-4s"/><rect x="997" y="162" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="1009" y="162" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><polygon points="1028,159 1035,155 1035,163 1028,167" fill="#6ee7b7" opacity=".18"/><rect x="973" y="177" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="985" y="177" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="997" y="177" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="1009" y="177" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="973" y="192" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="985" y="192" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect class="lg-win" x="997" y="192" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-9s"/><rect x="1009" y="192" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><polygon points="1028,189 1035,185 1035,193 1028,197" fill="#6ee7b7" opacity=".18"/><rect x="973" y="207" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="985" y="207" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="997" y="207" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect x="1009" y="207" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="973" y="222" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="985" y="222" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="997" y="222" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="1009" y="222" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><polygon points="1028,219 1035,215 1035,223 1028,227" fill="#6ee7b7" opacity=".18"/><rect class="lg-win" x="973" y="237" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><rect x="985" y="237" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="997" y="237" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect class="lg-win" x="1009" y="237" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-6s"/><polygon points="1114,95 1132,85 1132,260 1114,260" fill="url(#cSide)"/><polygon points="1040,95 1058,85 1132,85 1114,95" fill="url(#cRoof)"/><rect x="1040" y="95" width="74" height="165" fill="url(#cFront)"/><rect x="1040" y="95" width="74" height="2" fill="#6ee7b7" opacity=".35"/><rect x="1048" y="107" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="1060" y="107" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><rect x="1072" y="107" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="1084" y="107" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="1096" y="107" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="1048" y="122" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect x="1060" y="122" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="1072" y="122" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="1084" y="122" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect class="lg-win" x="1096" y="122" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><polygon points="1119,119 1126,115 1126,123 1119,127" fill="#6ee7b7" opacity=".18"/><rect x="1048" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="1060" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="1072" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="1084" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="1096" y="137" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><polygon points="1119,134 1126,130 1126,138 1119,142" fill="#6ee7b7" opacity=".18"/><rect x="1048" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="1060" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="1072" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="1084" y="152" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="1096" y="152" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><polygon points="1119,149 1126,145 1126,153 1119,157" fill="#6ee7b7" opacity=".18"/><rect x="1048" y="167" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-2s"/><rect x="1060" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="1072" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="1084" y="167" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><rect x="1096" y="167" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><polygon points="1119,164 1126,160 1126,168 1119,172" fill="#6ee7b7" opacity=".18"/><rect x="1048" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="1060" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="1072" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="1084" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="1096" y="182" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><polygon points="1119,179 1126,175 1126,183 1119,187" fill="#6ee7b7" opacity=".18"/><rect x="1048" y="197" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-9s"/><rect x="1060" y="197" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-0s"/><rect x="1072" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="1084" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="1096" y="197" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><polygon points="1119,194 1126,190 1126,198 1119,202" fill="#6ee7b7" opacity=".18"/><rect x="1048" y="212" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="1060" y="212" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="1072" y="212" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="1084" y="212" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="1096" y="212" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-9s"/><rect x="1048" y="227" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect class="lg-win" x="1060" y="227" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-9s"/><rect x="1072" y="227" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-8s"/><rect x="1084" y="227" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect class="lg-win" x="1096" y="227" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-8s"/><polygon points="1119,224 1126,220 1126,228 1119,232" fill="#6ee7b7" opacity=".18"/><rect x="1048" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect class="lg-win" x="1060" y="242" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-6s"/><rect x="1072" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="1084" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect x="1096" y="242" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><polygon points="1119,239 1126,235 1126,243 1119,247" fill="#6ee7b7" opacity=".18"/><polygon points="1640,130 1658,120 1658,260 1640,260" fill="url(#cSide)"/><polygon points="1580,130 1598,120 1658,120 1640,130" fill="url(#cRoof)"/><rect x="1580" y="130" width="60" height="130" fill="url(#cFront)"/><rect x="1580" y="130" width="60" height="2" fill="#6ee7b7" opacity=".35"/><rect x="1588" y="142" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="1600" y="142" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-4s"/><rect x="1612" y="142" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-8s"/><rect x="1624" y="142" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-3s"/><polygon points="1645,139 1652,135 1652,143 1645,147" fill="#6ee7b7" opacity=".18"/><rect x="1588" y="157" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-4s"/><rect x="1600" y="157" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-6s"/><rect x="1612" y="157" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="1624" y="157" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><polygon points="1645,154 1652,150 1652,158 1645,162" fill="#6ee7b7" opacity=".18"/><rect x="1588" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="1600" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="1612" y="172" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-1s"/><rect x="1624" y="172" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-9s"/><polygon points="1645,169 1652,165 1652,173 1645,177" fill="#6ee7b7" opacity=".18"/><rect x="1588" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="1600" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="1612" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="1624" y="187" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-9s"/><rect class="lg-win" x="1588" y="202" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-3s"/><rect x="1600" y="202" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect class="lg-win" x="1612" y="202" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-8s"/><rect x="1624" y="202" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><rect x="1588" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="1600" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="1612" y="217" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="1624" y="217" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-1s"/><rect x="1588" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-6s"/><rect x="1600" y="232" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><rect x="1612" y="232" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="1624" y="232" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-5s"/><polygon points="1645,229 1652,225 1652,233 1645,237" fill="#6ee7b7" opacity=".18"/><polygon points="54,135 72,125 72,260 54,260" fill="url(#cSide)"/><polygon points="-10,135 8,125 72,125 54,135" fill="url(#cRoof)"/><rect x="-10" y="135" width="64" height="125" fill="url(#cFront)"/><rect x="-10" y="135" width="64" height="2" fill="#6ee7b7" opacity=".35"/><rect x="-2" y="147" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="10" y="147" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="22" y="147" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><rect class="lg-win" x="34" y="147" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect x="-2" y="162" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="10" y="162" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="22" y="162" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="34" y="162" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><polygon points="59,159 66,155 66,163 59,167" fill="#6ee7b7" opacity=".18"/><rect x="-2" y="177" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-2s"/><rect x="10" y="177" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="22" y="177" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="34" y="177" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-3s"/><rect x="-2" y="192" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-1s"/><rect x="10" y="192" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="22" y="192" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="34" y="192" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-1s"/><rect x="-2" y="207" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-0s"/><rect x="10" y="207" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><rect x="22" y="207" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-5s"/><rect x="34" y="207" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-7s"/><polygon points="59,204 66,200 66,208 59,212" fill="#6ee7b7" opacity=".18"/><rect x="-2" y="222" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-0s"/><rect x="10" y="222" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-2s"/><rect x="22" y="222" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-2s"/><rect x="34" y="222" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-2s"/><polygon points="59,219 66,215 66,223 59,227" fill="#6ee7b7" opacity=".18"/><rect x="-2" y="237" width="6" height="8" rx="1" fill="#0a1c29" opacity="1" style="animation-delay:-4s"/><rect x="10" y="237" width="6" height="8" rx="1" fill="#6ee7b7" opacity=".85" style="animation-delay:-7s"/><rect x="22" y="237" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-7s"/><rect x="34" y="237" width="6" height="8" rx="1" fill="#fde68a" opacity=".9" style="animation-delay:-0s"/><rect x="905" y="7" width="3" height="38" fill="#2d6a86"/><circle class="lg-blink-r" cx="906.5" cy="6" r="3" fill="#f87171"/></g><g class="lg-city-near"><polygon points="370,182 394,170 394,260 370,260" fill="url(#cSide)"/><polygon points="40,182 40,152 95,182 95,152 150,182 150,152 205,182 205,152 260,182 260,152 315,182 315,152 370,182 370,260 40,260" fill="url(#cNear)"/><polygon points="42,155 47,155 47,178 42,181" fill="#6ee7b7" opacity=".55"/><polygon points="97,155 102,155 102,178 97,181" fill="#6ee7b7" opacity=".55"/><polygon points="152,155 157,155 157,178 152,181" fill="#6ee7b7" opacity=".55"/><polygon points="207,155 212,155 212,178 207,181" fill="#6ee7b7" opacity=".55"/><polygon points="262,155 267,155 267,178 262,181" fill="#6ee7b7" opacity=".55"/><polygon points="317,155 322,155 322,178 317,181" fill="#6ee7b7" opacity=".55"/><rect x="54" y="196" width="302" height="12" rx="2" fill="#34d399" opacity=".55"/><rect x="54" y="196" width="302" height="12" rx="2" fill="#a7f3d0" opacity=".25" class="lg-win" /><text x="205.0" y="230" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,Arial,sans-serif" font-weight="800" font-size="13" letter-spacing="3" fill="#e2f5ee" opacity=".85">PT PELITA BANGSA INDONESIA</text><rect x="70" y="236" width="34" height="24" fill="#0a1c29" stroke="#2d6a86" stroke-width="1.5"/><rect x="72" y="239" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="72" y="244" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="72" y="249" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="72" y="254" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="140" y="236" width="34" height="24" fill="#0a1c29" stroke="#2d6a86" stroke-width="1.5"/><rect x="142" y="239" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="142" y="244" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="142" y="249" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="142" y="254" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="210" y="236" width="34" height="24" fill="#0a1c29" stroke="#2d6a86" stroke-width="1.5"/><rect x="212" y="239" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="212" y="244" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="212" y="249" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="212" y="254" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="280" y="236" width="34" height="24" fill="#0a1c29" stroke="#2d6a86" stroke-width="1.5"/><rect x="282" y="239" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="282" y="244" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="282" y="249" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="282" y="254" width="30" height="1.5" fill="#2d6a86" opacity=".6"/><rect x="95" y="110" width="18" height="102" fill="url(#cChim)"/><rect x="93" y="110" width="22" height="6" fill="#2f6f8c"/><rect x="95" y="126" width="18" height="5" fill="#10b981" opacity=".8"/><rect x="95" y="138" width="18" height="5" fill="#10b981" opacity=".55"/><g class="lg-smoke" transform="translate(104,106)"><circle r="7" fill="#cfe9f1" style="animation-delay:-0.00s"/><circle r="8" fill="#cfe9f1" style="animation-delay:-1.25s"/><circle r="9" fill="#cfe9f1" style="animation-delay:-2.50s"/><circle r="10" fill="#cfe9f1" style="animation-delay:-3.75s"/></g><rect x="150" y="140" width="18" height="72" fill="url(#cChim)"/><rect x="148" y="140" width="22" height="6" fill="#2f6f8c"/><rect x="150" y="156" width="18" height="5" fill="#10b981" opacity=".8"/><rect x="150" y="168" width="18" height="5" fill="#10b981" opacity=".55"/><g class="lg-smoke" transform="translate(159,136)"><circle r="7" fill="#cfe9f1" style="animation-delay:-0.00s"/><circle r="8" fill="#cfe9f1" style="animation-delay:-1.25s"/><circle r="9" fill="#cfe9f1" style="animation-delay:-2.50s"/><circle r="10" fill="#cfe9f1" style="animation-delay:-3.75s"/></g><rect x="300" y="125" width="18" height="87" fill="url(#cChim)"/><rect x="298" y="125" width="22" height="6" fill="#2f6f8c"/><rect x="300" y="141" width="18" height="5" fill="#10b981" opacity=".8"/><rect x="300" y="153" width="18" height="5" fill="#10b981" opacity=".55"/><g class="lg-smoke" transform="translate(309,121)"><circle r="7" fill="#cfe9f1" style="animation-delay:-0.00s"/><circle r="8" fill="#cfe9f1" style="animation-delay:-1.25s"/><circle r="9" fill="#cfe9f1" style="animation-delay:-2.50s"/><circle r="10" fill="#cfe9f1" style="animation-delay:-3.75s"/></g><rect x="1150" y="182" width="62" height="78" fill="url(#cTank)"/><ellipse cx="1181.0" cy="182" rx="31.0" ry="8" fill="#3b7f9c"/><ellipse cx="1181.0" cy="182" rx="25.0" ry="5" fill="#1d4a66"/><rect x="1150" y="204" width="62" height="3" fill="#10b981" opacity=".7"/><rect x="1200" y="182" width="2" height="78" fill="#6ee7b7" opacity=".25"/><rect x="1222" y="168" width="62" height="92" fill="url(#cTank)"/><ellipse cx="1253.0" cy="168" rx="31.0" ry="8" fill="#3b7f9c"/><ellipse cx="1253.0" cy="168" rx="25.0" ry="5" fill="#1d4a66"/><rect x="1222" y="190" width="62" height="3" fill="#10b981" opacity=".7"/><rect x="1272" y="168" width="2" height="92" fill="#6ee7b7" opacity=".25"/><rect x="1294" y="196" width="50" height="64" fill="url(#cTank)"/><ellipse cx="1319.0" cy="196" rx="25.0" ry="8" fill="#3b7f9c"/><ellipse cx="1319.0" cy="196" rx="19.0" ry="5" fill="#1d4a66"/><rect x="1294" y="218" width="50" height="3" fill="#10b981" opacity=".7"/><rect x="1332" y="196" width="2" height="64" fill="#6ee7b7" opacity=".25"/><rect x="1140" y="220" width="230" height="5" fill="#2d6a86"/><rect x="1205" y="200" width="5" height="60" fill="#2d6a86"/><polygon points="1580,164 1602,152 1602,260 1580,260" fill="url(#cSide)"/><polygon points="1380,164 1480.0,134 1580,164 1580,260 1380,260" fill="url(#cNear)"/><polygon points="1480.0,134 1502.0,122 1602,152 1580,164" fill="url(#cRoof)"/><rect class="" x="1396" y="182" width="24" height="16" rx="2" fill="#fde68a" opacity=".75" style="animation-delay:-0s"/><rect class="lg-win" x="1432" y="182" width="24" height="16" rx="2" fill="#fde68a" opacity=".75" style="animation-delay:-1s"/><rect class="" x="1468" y="182" width="24" height="16" rx="2" fill="#fde68a" opacity=".75" style="animation-delay:-2s"/><rect class="lg-win" x="1504" y="182" width="24" height="16" rx="2" fill="#fde68a" opacity=".75" style="animation-delay:-3s"/><rect class="" x="1540" y="182" width="24" height="16" rx="2" fill="#fde68a" opacity=".75" style="animation-delay:-4s"/><rect x="1450" y="226" width="60" height="34" fill="#0a1c29" stroke="#2d6a86" stroke-width="1.5"/><rect x="1545" y="90" width="20" height="170" fill="url(#cChim)"/><rect x="1543" y="90" width="24" height="6" fill="#2f6f8c"/><rect x="1545" y="108" width="20" height="5" fill="#10b981" opacity=".8"/><circle class="lg-blink-r" cx="1555" cy="86" r="3" fill="#f87171"/><g class="lg-smoke" transform="translate(1555,84)"><circle r="8" fill="#cfe9f1" style="animation-delay:-0.00s"/><circle r="9" fill="#cfe9f1" style="animation-delay:-1.25s"/><circle r="10" fill="#cfe9f1" style="animation-delay:-2.50s"/><circle r="11" fill="#cfe9f1" style="animation-delay:-3.75s"/></g></g><rect x="0" y="190" width="1600" height="70" fill="url(#cGround)"/><rect x="0" y="251" width="1600" height="9" fill="#06141f"/><line class="lg-road" x1="0" y1="255.5" x2="1600" y2="255.5" stroke="#34d399" stroke-opacity=".5" stroke-width="1.5" stroke-dasharray="18 14"/><g class="lg-truck"><g transform="translate(0,236)">
<rect x="0" y="0" width="44" height="17" rx="2" fill="#e8f1f5"/><rect x="0" y="0" width="44" height="4" fill="#10b981"/>
<text x="22" y="13" text-anchor="middle" font-family="Arial,sans-serif" font-weight="700" font-size="6.5" fill="#0b7a5c">PBI</text>
<path d="M44 5h9l6 6v6H44z" fill="#10b981"/><rect x="47" y="7" width="6" height="4" fill="#a7f3d0"/>
<circle cx="10" cy="18" r="3.3" fill="#081a27"/><circle cx="50" cy="18" r="3.3" fill="#081a27"/>
<circle cx="60" cy="13" r="1.6" fill="#fde68a"/></g></g></svg></div>

  <!-- ===================== PANEL KIRI : HERO 3D ===================== -->
  <section class="lg-hero" aria-label="SIAK PT Pelita Bangsa Indonesia">
    <span class="lg-glow lg-glow--a"></span>
    <span class="lg-glow lg-glow--b"></span>

    <div class="lg-brand">
      <img src="assets/logo-siak.png" alt="Logo SIAK" class="lg-logo">
      <div>
        <div class="lg-brand-name"><?= e(APP_NAME) ?></div>
        <div class="lg-brand-sub"><?= e(COMPANY_NAME) ?></div>
      </div>
    </div>

    <h1 class="lg-headline">Setiap Kehadiran, Selangkah Menuju <span>Keunggulan.</span></h1>

    <div class="lg-info">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      <p style="margin:0">Absen masuk dan pulang, status otomatis berdasarkan jam kerja <b>08:00–17:00</b> dengan toleransi <b>15 menit</b>. Datang tepat waktu, pulang lembur dulu.</p>
    </div>
  </section>

  <!-- ===================== PANEL KANAN : FORM ===================== -->
  <section class="lg-side">
    <span class="lg-blob lg-blob--a"></span>
    <span class="lg-blob lg-blob--b"></span>

    <div class="lg-card-wrap">
    <!-- Scene 3D (melayang di belakang kartu form) -->
    <div class="lg-scene" aria-hidden="true">
      <div class="lg-stage" id="lgStage">

        <!-- bayangan -->
        <span class="lg-shadow" style="left:150px;top:360px;width:280px;height:70px;--dur:8s"></span>
        <span class="lg-shadow" style="left:10px;top:380px;width:170px;height:46px;--dur:7s;--delay:-2s"></span>
        <span class="lg-shadow" style="left:400px;top:380px;width:130px;height:40px;--dur:6s;--delay:-1s"></span>

        <!-- Kalender -->
        <div class="lg-obj" style="transform:translate3d(150px,96px,0) rotateY(-4deg)">
          <div class="lg-floater" style="--dur:8s;--amp:-14px;--tilt:.6deg">
            <div class="lg-cube lg-cal" data-cube>
              <div class="lg-face lg-face--front">
                <div class="lg-cal-head">
                  <span class="lg-cal-month" id="lgCalMonth">November</span>
                  <span class="lg-cal-year" id="lgCalYear">2026</span>
                </div>
                <div class="lg-cal-grid" id="lgCalGrid"></div>
              </div>
              <div class="lg-cube lg-ring lg-ring--a" data-cube><div class="lg-face lg-face--front"></div></div>
              <div class="lg-cube lg-ring lg-ring--b" data-cube><div class="lg-face lg-face--front"></div></div>
            </div>
          </div>
        </div>

        <!-- Jam digital -->
        <div class="lg-obj" style="transform:translate3d(320px,8px,90px) rotateY(-10deg) rotateX(4deg)">
          <div class="lg-floater" style="--dur:6.5s;--amp:-18px;--delay:-1.5s;--tilt:-1.2deg">
            <div class="lg-cube lg-clock" data-cube>
              <div class="lg-face lg-face--front">
                <div class="lg-clock-time"><span id="lgHH">08</span><span class="lg-blink">:</span><span id="lgMM">00</span><small>:<span id="lgSS">00</span></small></div>
                <div class="lg-clock-meta"><span id="lgDay">Minggu, 8 Nov</span><i>WIB</i></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Kartu ID Karyawan -->
        <div class="lg-obj" style="transform:translate3d(6px,160px,70px) rotateY(18deg) rotateZ(-7deg)">
          <div class="lg-floater" style="--dur:7s;--amp:-20px;--delay:-2s;--tilt:2deg">
            <div class="lg-cube lg-idcard" data-cube>
              <span class="lg-lanyard"></span>
              <div class="lg-face lg-face--front">
                <div class="lg-id-top"></div>
                <div class="lg-id-photo">
                  <svg width="34" height="34" viewBox="0 0 24 24" fill="#fff"><circle cx="12" cy="8.5" r="4.2"/><path d="M3.8 21c.8-4.4 4.1-6.8 8.2-6.8s7.4 2.4 8.2 6.8z"/></svg>
                </div>
                <div class="lg-id-name">Karyawan</div>
                <div class="lg-id-role">STAFF · OPERASIONAL</div>
                <div class="lg-id-no">PBI-2026-0142</div>
                <div class="lg-id-bar"></div>
              </div>
            </div>
          </div>
        </div>

        <!-- Badge absensi -->
        <div class="lg-obj" style="transform:translate3d(420px,210px,150px) rotateY(-22deg) rotateX(8deg)">
          <div class="lg-floater" style="--dur:6s;--amp:-22px;--delay:-1s;--tilt:-3deg">
            <div class="lg-cube lg-badge" data-cube>
              <div class="lg-face lg-face--front">
                <svg width="54" height="54" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
              </div>
            </div>
          </div>
        </div>

        <!-- Fingerprint -->
        <div class="lg-obj" style="transform:translate3d(64px,40px,-40px) rotateY(14deg)">
          <div class="lg-floater" style="--dur:9s;--amp:-12px;--delay:-4s">
            <div class="lg-cube lg-finger" data-cube>
              <div class="lg-face lg-face--front">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#6ee7b7" stroke-width="1.6" stroke-linecap="round"><path d="M12 11v3.5c0 2-.6 3.9-1.7 5.5"/><path d="M8.6 7.8A5 5 0 0 1 17 11.5v1c0 2.6-.5 5-1.4 7"/><path d="M7 11.4v1.1c0 1.8-.4 3.5-1.1 5"/><path d="M5 8.2A8 8 0 0 1 19.6 9"/><path d="M15 15.6c-.2 1.3-.5 2.5-1 3.7"/><path d="M9.9 11.5a2.1 2.1 0 0 1 4.2 0v1.2"/></svg>
                <span class="lg-scan"></span>
              </div>
            </div>
          </div>
        </div>

        <!-- Status chip -->
        <div class="lg-obj" style="transform:translate3d(214px,346px,170px) rotateX(6deg) rotateY(-8deg)">
          <div class="lg-floater" style="--dur:7.5s;--amp:-12px;--delay:-3s;--tilt:-.8deg">
            <div class="lg-cube lg-chip" data-cube>
              <div class="lg-face lg-face--front">
                <span class="lg-chip-ic">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>
                </span>
                <div>
                  <div class="lg-chip-t">Absen Masuk · 08:00</div>
                  <div class="lg-chip-s">Status: <b>Tepat Waktu</b></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- partikel -->
        <span class="lg-dot" style="left:300px;top:150px;transform:translateZ(200px);--dur:5s"></span>
        <span class="lg-dot" style="left:110px;top:330px;transform:translateZ(120px);--dur:7s;--delay:-2s;width:6px;height:6px"></span>
        <span class="lg-dot" style="left:520px;top:120px;transform:translateZ(40px);--dur:6s;--delay:-3s;width:5px;height:5px"></span>
      </div>
    </div>

      <div class="lg-card" id="lgCard">
        <span class="lg-eyebrow"><i></i> Portal Karyawan</span>
        <h2 class="lg-title">Masuk ke akun Anda</h2>
        <p class="lg-sub">Gunakan username dan password yang diberikan oleh admin.</p>

        <?php foreach ($flashes as $f): ?>
          <div class="lg-alert lg-alert--<?= e($f['type']) ?>" role="status">
            <i class="bi bi-info-circle" style="flex:none"></i>
            <span><?= e($f['message']) ?></span>
          </div>
        <?php endforeach; ?>
        <?php if ($error): ?>
          <div class="lg-alert" role="alert">
            <i class="bi bi-exclamation-circle" style="flex:none"></i>
            <span><?= e($error) ?></span>
          </div>
        <?php endif; ?>

        <form method="post" class="needs-validation" id="lgForm" novalidate autocomplete="off">
          <?= csrf_field() ?>
          <div class="lg-group">
            <label class="lg-label" for="username">Username</label>
            <div class="lg-field">
              <span class="lg-ic">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.9-3.9 3.8-6 7.5-6s6.6 2.1 7.5 6"/></svg>
              </span>
              <input class="lg-input" type="text" id="username" name="username" maxlength="50" required value="<?= e($username) ?>" placeholder="username" autofocus>
            </div>
            <div class="lg-invalid">Username wajib diisi.</div>
          </div>

          <div class="lg-group">
            <label class="lg-label" for="password">Password</label>
            <div class="lg-field">
              <span class="lg-ic">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2"/></svg>
              </span>
              <input class="lg-input" type="password" id="password" name="password" maxlength="100" required placeholder="••••••••">
              <button type="button" class="lg-eye" id="togglePass" aria-label="Tampilkan password" aria-pressed="false" aria-controls="password">
                <svg class="i-on" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg class="i-off" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1.1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
              </button>
            </div>
            <div class="lg-invalid">Password wajib diisi.</div>
            <div class="lg-caps" id="lgCaps">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 3l8 9h-4.5v5h-7v-5H4z"/><path d="M8.5 21h7"/></svg>
              Caps Lock aktif
            </div>
          </div>

          <button type="submit" class="lg-btn" id="lgBtn">
            <span class="lg-spin" aria-hidden="true"></span>
            <svg class="lg-btn-ic" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h4a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-4"/><path d="M10 16l4-4-4-4"/><path d="M14 12H3"/></svg>
            <span>Masuk</span>
          </button>
        </form>

        <div class="lg-foot">
          <span class="lg-secure">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v6c0 4.4-3 7.8-7 9-4-1.2-7-4.6-7-9V6z"/><path d="M9 12l2 2 4-4"/></svg>
            Koneksi aman
          </span>
          <span>&copy; <?= date('Y') ?> <?= e(COMPANY_NAME) ?></span>
        </div>
      </div>
    </div>
  </section>
</main>

<script>
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- 1. Bangun sisi-sisi cuboid 3D ---------- */
  document.querySelectorAll('[data-cube]').forEach(function (el) {
    ['back', 'right', 'left', 'top', 'bottom'].forEach(function (s) {
      var f = document.createElement('div');
      f.className = 'lg-face lg-face--' + s;
      el.insertBefore(f, el.firstChild);
    });
  });

  /* ---------- 1b. Skala scene 3D otomatis sesuai ruang ---------- */
  var sceneEl = document.querySelector('.lg-scene'), stageEl = document.getElementById('lgStage');
  function fitScene() {
    var w = sceneEl.clientWidth, h = sceneEl.clientHeight;
    var s = Math.min(w / 600, h / 500, 1.15);
    stageEl.style.setProperty('--s', Math.max(s, 0.35).toFixed(3));
  }
  fitScene();
  if ('ResizeObserver' in window) new ResizeObserver(fitScene).observe(sceneEl);
  else window.addEventListener('resize', fitScene);

  /* ---------- 2. Kalender & jam realtime ---------- */
  var BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  var HARI  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  var now = new Date();
  document.getElementById('lgCalMonth').textContent = BULAN[now.getMonth()];
  document.getElementById('lgCalYear').textContent  = now.getFullYear();

  (function buildCalendar() {
    var g = document.getElementById('lgCalGrid'), html = '';
    ['SEN','SEL','RAB','KAM','JUM','SAB','MIN'].forEach(function (d) { html += '<span class="dow">' + d + '</span>'; });
    var y = now.getFullYear(), m = now.getMonth();
    var first = (new Date(y, m, 1).getDay() + 6) % 7;      // Senin = 0
    var days  = new Date(y, m + 1, 0).getDate();
    var prev  = new Date(y, m, 0).getDate();
    var cells = 0;
    for (var i = first - 1; i >= 0; i--, cells++) html += '<span class="d off">' + (prev - i) + '</span>';
    for (var d = 1; d <= days; d++, cells++) {
      var dow = (first + d - 1) % 7, cls = 'd';
      if (dow >= 5) cls += ' wk';
      if (d === now.getDate()) cls += ' today';
      else if (d < now.getDate() && dow < 5) cls += ' ok';
      html += '<span class="' + cls + '">' + d + '</span>';
    }
    for (var n = 1; cells < 35 || cells % 7; n++, cells++) { if (cells >= 42) break; html += '<span class="d off">' + n + '</span>'; }
    g.innerHTML = html;
  })();

  var hh = document.getElementById('lgHH'), mm = document.getElementById('lgMM'),
      ss = document.getElementById('lgSS'), dy = document.getElementById('lgDay');
  function pad(v) { return (v < 10 ? '0' : '') + v; }
  function tick() {
    var t = new Date();
    hh.textContent = pad(t.getHours()); mm.textContent = pad(t.getMinutes()); ss.textContent = pad(t.getSeconds());
    dy.textContent = HARI[t.getDay()] + ', ' + t.getDate() + ' ' + BULAN[t.getMonth()].slice(0, 3);
  }
  tick(); setInterval(tick, 1000);

  /* ---------- 3. Parallax scene & tilt kartu (desktop saja) ---------- */
  var stage = document.getElementById('lgStage'), card = document.getElementById('lgCard');
  var fine = window.matchMedia('(pointer: fine) and (min-width: 992px)');
  if (!reduce) {
    var tx = 0, ty = 0, cx = 0, cy = 0, raf = null;
    function loop() {
      cx += (tx - cx) * 0.06; cy += (ty - cy) * 0.06;
      stage.style.setProperty('--ry', (-16 + cx * 12).toFixed(2) + 'deg');
      stage.style.setProperty('--rx', (10 - cy * 8).toFixed(2) + 'deg');
      document.documentElement.style.setProperty('--px', cx.toFixed(3));
      if (Math.abs(tx - cx) > 0.001 || Math.abs(ty - cy) > 0.001) raf = requestAnimationFrame(loop); else raf = null;
    }
    window.addEventListener('pointermove', function (e) {
      if (!fine.matches) return;
      tx = e.clientX / window.innerWidth - 0.5;
      ty = e.clientY / window.innerHeight - 0.5;
      if (!raf) raf = requestAnimationFrame(loop);
    }, { passive: true });

    card.addEventListener('pointermove', function (e) {
      if (!fine.matches) return;
      var r = card.getBoundingClientRect();
      var x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
      card.style.setProperty('--ty', ((x - 0.5) * 5).toFixed(2) + 'deg');
      card.style.setProperty('--tx', ((0.5 - y) * 5).toFixed(2) + 'deg');
      card.style.setProperty('--gx', (x * 100).toFixed(1) + '%');
      card.style.setProperty('--gy', (y * 100).toFixed(1) + '%');
    });
    card.addEventListener('pointerleave', function () {
      card.style.setProperty('--tx', '0deg'); card.style.setProperty('--ty', '0deg');
    });
  }

  /* ---------- 4. Show / hide password ---------- */
  var pw = document.getElementById('password'), eye = document.getElementById('togglePass');
  eye.addEventListener('click', function () {
    var show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    eye.setAttribute('aria-pressed', show);
    eye.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    pw.focus({ preventScroll: true });
    var v = pw.value.length; try { pw.setSelectionRange(v, v); } catch (e) {}
  });

  /* ---------- 5. Peringatan Caps Lock ---------- */
  var caps = document.getElementById('lgCaps');
  ['keydown', 'keyup'].forEach(function (ev) {
    pw.addEventListener(ev, function (e) {
      if (e.getModifierState) caps.classList.toggle('show', e.getModifierState('CapsLock'));
    });
  });
  pw.addEventListener('blur', function () { caps.classList.remove('show'); });

  /* ---------- 6. Validasi (sama seperti versi lama) + loading state ---------- */
  var form = document.getElementById('lgForm'), btn = document.getElementById('lgBtn'), sent = false;
  form.addEventListener('submit', function (e) {
    if (!this.checkValidity()) { e.preventDefault(); this.classList.add('was-validated'); return; }
    if (sent) { e.preventDefault(); return; }
    sent = true;
    btn.classList.add('is-loading');
    btn.setAttribute('aria-busy', 'true');
  });
  // reset bila user kembali via tombol back (bfcache)
  window.addEventListener('pageshow', function () { sent = false; btn.classList.remove('is-loading'); btn.removeAttribute('aria-busy'); pw.type = 'password'; eye.setAttribute('aria-pressed', 'false'); });
})();
</script>
</body>
</html>
