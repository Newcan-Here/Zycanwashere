<?php
require_once __DIR__ . '/auth.php';
$currentUser = require_admin();
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17451f">
    <title>Setup | Kalkulator CKPN Pembiayaan Syariah</title>
    <link rel="stylesheet" href="styles.css?v=9">
  </head>
  <body>
    <header class="topbar">
      <a class="brand" href="dashboard.php" aria-label="Saruma Sejahtera - Menu utama">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="topbar-meta">
        <div class="topbar-tools">
          <span class="secure-mark"><span class="status-dot"></span> ADMINISTRASI</span>
          <?= auth_navigation_markup(true, false) ?>
        </div>
        <?= auth_profile_menu_markup($currentUser) ?>
      </div>
    </header>
    <main class="portal-main">
      <section class="portal-intro">
        <span class="section-kicker">ADMINISTRASI INTERNAL</span>
        <h1>Setup</h1>
        <p>Pilih pengaturan akun atau akses menu pengguna.</p>
      </section>
      <nav class="portal-grid" aria-label="Menu Setup">
        <a class="portal-card" href="admin.php">
          <span class="portal-card-icon" aria-hidden="true">♙</span>
          <span class="portal-card-kicker">AKUN</span>
          <h2>Setup User</h2>
          <p>Buat, edit, dan nonaktifkan akun pengguna serta atur akses kantornya.</p>
          <span class="portal-card-action">Kelola pengguna <span aria-hidden="true">→</span></span>
        </a>
        <a class="portal-card" href="setup-facilities.php">
          <span class="portal-card-icon" aria-hidden="true">▦</span>
          <span class="portal-card-kicker">AKSES MENU</span>
          <h2>Setup Fasilitas</h2>
          <p>Tentukan akun mana yang dapat membuka Kalkulator dan Laporan.</p>
          <span class="portal-card-action">Atur akses menu <span aria-hidden="true">→</span></span>
        </a>
      </nav>
    </main>
    <footer class="footer">
      <span>© 2026 Saruma Sejahtera · PT Bank Perekonomian Rakyat Syariah</span>
      <span>Creator: <strong>Zycannn</strong></span>
    </footer>
  </body>
</html>
