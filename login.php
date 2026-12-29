<?php
require_once __DIR__ . '/auth.php';
app_start_session();

$errorMessage = '';
$username = '';
try {
    if (app_user() !== null) {
        redirect_to('dashboard.php');
    }
} catch (PDOException | RuntimeException $error) {
    error_log('Halaman login tidak dapat memeriksa akun: ' . $error->getMessage());
    $errorMessage = 'Layanan login belum siap. Periksa konfigurasi database dan tabel akun.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorMessage === '') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif ($username === '' || $password === '') {
        $errorMessage = 'Nama pengguna dan kata sandi wajib diisi.';
    } else {
        try {
            $statement = app_db()->prepare(
                'SELECT id, password_hash FROM app_users WHERE username = :username AND is_active = 1'
            );
            $statement->execute(['username' => $username]);
            $account = $statement->fetch();

            if ($account && password_verify($password, $account['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $account['id'];
              $_SESSION['show_release_notice'] = true;
                redirect_to('dashboard.php');
            }

            $errorMessage = 'Nama pengguna atau kata sandi salah.';
        } catch (PDOException | RuntimeException $error) {
            error_log('Proses login gagal: ' . $error->getMessage());
            $errorMessage = 'Login belum dapat diproses. Periksa koneksi database.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17451f">
    <title>Masuk | Kalkulator CKPN Pembiayaan Syariah | Saruma Sejahtera</title>
    <link rel="stylesheet" href="styles.css?v=4">
  </head>
  <body class="auth-page">
    <header class="topbar">
      <a class="brand" href="login.php" aria-label="Saruma Sejahtera">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <span class="secure-mark"><span class="status-dot"></span> AKSES INTERNAL</span>
    </header>
    <main class="auth-main">
      <section class="auth-card" aria-labelledby="login-title">
        <span class="section-kicker">INTERNAL WEBSITE</span>
        <h1 id="login-title">Selamat datang</h1>
        <p class="auth-description">Masuk menggunakan akun internal Anda untuk melanjutkan.</p>
        <?php if ($errorMessage !== ''): ?>
          <div class="auth-alert" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>
        <form method="post" action="login.php" class="auth-form" data-login-form>
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <label class="field">
            <span>Nama pengguna</span>
            <input type="text" name="username" value="<?= h($username) ?>" required maxlength="64" autocomplete="username" autofocus>
          </label>
          <label class="field">
            <span>Kata sandi</span>
            <input type="password" name="password" required autocomplete="current-password">
          </label>
          <button class="button button-primary button-full" type="submit">Masuk <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-footnote">Jika belum memiliki akun, hubungi administrator.</p>
        <p class="auth-creator">Creator : <strong>Zycannn</strong></p>
      </section>
    </main>
    <footer class="auth-footer">© 2026 Saruma Sejahtera · PT Bank Perekonomian Rakyat Syariah</footer>
    <div class="login-loading" data-login-loading aria-hidden="true">
      <div class="login-loading-content" role="status" aria-live="polite" aria-atomic="true">
        <span class="login-loading-eyebrow">AKSES INTERNAL SARUMA</span>
        <div class="login-loading-logo">
          <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera">
        </div>
        <div class="login-loading-spinner" aria-hidden="true"></div>
        <p class="login-loading-caption">Kamu hanya bisa Sabar, Sabar dan Sabar</p>
        <div class="login-loading-progress" aria-hidden="true"><span></span></div>
        <span class="login-loading-note">SEDANG MEMERIKSA AKUN</span>
      </div>
    </div>
    <script src="public/js/login-loading.js?v=2" defer></script>
  </body>
</html>
