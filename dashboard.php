<?php
require_once __DIR__ . '/auth.php';
app_start_session();

try {
    $currentUser = require_login();
} catch (PDOException | RuntimeException $error) {
    error_log('Beranda tidak dapat memeriksa autentikasi: ' . $error->getMessage());
    redirect_to('login.php');
}

$canAccessCalculator = user_can_access_menu($currentUser, 'calculator');
$canAccessReports = user_can_access_menu($currentUser, 'reports');
$canAccessFeedback = user_can_access_menu($currentUser, 'feedback');
$showReleaseNotice = !empty($_SESSION['show_release_notice']);
unset($_SESSION['show_release_notice']);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17451f">
    <title>Menu Utama | Kalkulator CKPN Pembiayaan Syariah</title>
    <link rel="stylesheet" href="styles.css?v=9">
  </head>
  <body class="portal-page">
    <header class="topbar">
      <a class="brand" href="dashboard.php" aria-label="Saruma Sejahtera - Menu utama">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="topbar-meta">
        <div class="topbar-tools">
          <span class="secure-mark"><span class="status-dot"></span> AKSES INTERNAL</span>
          <?= auth_navigation_markup(false, false) ?>
        </div>
        <?= auth_profile_menu_markup($currentUser) ?>
      </div>
    </header>
    <main class="portal-main">
      <section class="portal-intro">
        <span class="section-kicker">MENU UTAMA</span>
        <h1 data-profile-greeting>Selamat Datang, <?= h($currentUser['username']) ?></h1>
        <p>Pilih layanan yang ingin Anda gunakan.</p>
      </section>
      <article class="company-slide" aria-label="Part Of Bank Syariah Saruma">
        <img
          class="company-slide-photo"
          src="public/assets/saruma-team.jpg"
          alt="Tim Bank Syariah Saruma"
          fetchpriority="high"
        >
        <div class="company-slide-caption">
          <span class="company-slide-kicker">SARUMA SEJAHTERA</span>
          <h2>Part Of Bank Syariah Saruma</h2>
        </div>
      </article>
      <nav class="portal-grid" aria-label="Pilih layanan">
        <?php if ($canAccessCalculator): ?>
          <a class="portal-card" href="index.php">
            <span class="portal-card-icon" aria-hidden="true">▦</span>
            <span class="portal-card-kicker">PEMBIAYAAN</span>
            <h2>Kalkulator Pembiayaan</h2>
            <p>Hitung margin efektif dan estimasi CKPN pembiayaan.</p>
            <span class="portal-card-action">Buka kalkulator <span aria-hidden="true">→</span></span>
          </a>
        <?php endif; ?>
        <?php if ($canAccessReports): ?>
          <a class="portal-card" href="reports.php">
            <span class="portal-card-icon" aria-hidden="true">▤</span>
            <span class="portal-card-kicker">PELAPORAN</span>
            <h2>Laporan</h2>
            <p>Buka modul laporan pembiayaan dan CKPN.</p>
            <span class="portal-card-action">Buka laporan <span aria-hidden="true">→</span></span>
          </a>
        <?php endif; ?>
        <?php if ($canAccessFeedback): ?>
          <a class="portal-card" href="customer-feedback.php">
            <span class="portal-card-icon" aria-hidden="true">☺</span>
            <span class="portal-card-kicker">LAYANAN NASABAH</span>
            <h2>Respon Nasabah</h2>
            <p>Catat penilaian kepuasan nasabah dan lihat rekap respon.</p>
            <span class="portal-card-action">Buka penilaian <span aria-hidden="true">→</span></span>
          </a>
        <?php endif; ?>
        <?php if (!$canAccessCalculator && !$canAccessReports && !$canAccessFeedback): ?>
          <p class="auth-alert" role="status">Belum ada menu yang diberikan ke akun ini. Hubungi admin.</p>
        <?php endif; ?>
        <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
          <a class="portal-card" href="setup-menu.php">
            <span class="portal-card-icon" aria-hidden="true">♙</span>
            <span class="portal-card-kicker">ADMINISTRASI</span>
            <h2>Setup</h2>
            <p>Kelola akun pengguna dan akses menu aplikasi.</p>
            <span class="portal-card-action">Buka Setup <span aria-hidden="true">→</span></span>
          </a>
        <?php endif; ?>
      </nav>
    </main>
    <footer class="footer">
      <span>© 2026 Saruma Sejahtera · PT Bank Perekonomian Rakyat Syariah</span>
      <span>Creator: <strong>Zycannn</strong></span>
    </footer>
    <?php if ($showReleaseNotice): ?>
      <dialog class="release-dialog" id="release-notice" aria-labelledby="release-notice-title" aria-describedby="release-notice-message">
        <div class="release-notice-layout">
          <div class="release-notice-art" aria-hidden="true">
            <img src="public/assets/agent-zycannn.jpg" alt="">
          </div>
          <div class="release-notice-copy">
            <span class="release-notice-kicker">PESAN DARI AGENT ZYCANNN</span>
            <h2 id="release-notice-title">Perhatian!</h2>
            <p id="release-notice-message">Website ini belum sempurna seperti kita manusia yang tidak sempurna. Masih banyak kekurangan dan kami harap anda menunggu dan bersabar seperti anda menunggu dia yang tidak pasti. Mohon menunggu hingga Website ini rilis secara publik.</p>
            <div class="release-notice-signoff">
              <strong>Sekian, Terimakasih</strong>
              <span>creator : Agent Zycannn</span>
            </div>
            <form method="dialog">
              <button class="button button-primary release-notice-close">Siap, saya tunggu</button>
            </form>
          </div>
        </div>
      </dialog>
      <script>document.getElementById('release-notice').showModal();</script>
    <?php endif; ?>
  </body>
</html>
