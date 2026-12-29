<?php
require_once __DIR__ . '/auth.php';
$currentUser = require_login();
require_menu_access($currentUser, 'feedback');

$config = app_config();
$publicUrl = trim((string) ($config['feedback_public_url'] ?? 'https://reaksi-nasabah-saruma/customer-feedback.php'));
$urlParts = parse_url($publicUrl);
if (
    !is_array($urlParts)
    || strtolower((string) ($urlParts['scheme'] ?? '')) !== 'https'
    || empty($urlParts['host'])
) {
    http_response_code(500);
    error_log('URL publik Respon Nasabah harus berupa URL HTTPS yang valid.');
    exit('Alamat QR belum valid. Atur feedback_public_url di config.php.');
}

$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (!is_file($autoloadPath) || !is_readable($autoloadPath)) {
    http_response_code(503);
    error_log('Pustaka QR belum terpasang. Jalankan composer install.');
    exit('QR belum tersedia. Jalankan composer install pada server aplikasi.');
}
require_once $autoloadPath;

$qrCode = (new chillerlan\QRCode\QRCode())->render($publicUrl);
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17451f">
    <title>QR Respon Nasabah | Saruma Sejahtera</title>
    <link rel="stylesheet" href="styles.css?v=12">
  </head>
  <body>
    <header class="topbar">
      <a class="brand" href="dashboard.php" aria-label="Saruma Sejahtera - Menu utama">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="topbar-meta">
        <div class="topbar-tools">
          <span class="secure-mark"><span class="status-dot"></span> QR RESPON NASABAH</span>
          <?= auth_navigation_markup() ?>
        </div>
        <?= auth_profile_menu_markup($currentUser) ?>
      </div>
    </header>
    <main class="portal-main">
      <section class="portal-intro">
        <span class="section-kicker">LAYANAN NASABAH</span>
        <h1>QR Respon Nasabah</h1>
        <p>Nasabah dapat memindai QR ini untuk memberi satu reaksi tanpa login.</p>
      </section>
      <section class="feedback-qr-card">
        <img class="feedback-qr-image" src="<?= h($qrCode) ?>" alt="QR code menuju halaman Respon Nasabah">
        <p class="feedback-qr-url"><?= h($publicUrl) ?></p>
        <p class="feedback-description">Pastikan alamat tersebut dapat dibuka dari ponsel nasabah sebelum QR dicetak atau dibagikan.</p>
        <div class="feedback-qr-actions">
          <button class="button button-primary" type="button" data-print-qr>Cetak QR</button>
          <a class="button button-secondary" href="customer-feedback.php">Buka halaman respon</a>
        </div>
      </section>
    </main>
    <footer class="footer">
      <span>© 2026 Saruma Sejahtera · PT Bank Perekonomian Rakyat Syariah</span>
    </footer>
    <script>
      document.querySelector('[data-print-qr]').addEventListener('click', () => window.print());
    </script>
  </body>
</html>
