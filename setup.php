<?php
require_once __DIR__ . '/auth.php';
app_start_session();

$errorMessage = '';
$success = false;
$username = '';
$setupAvailable = false;

try {
    $setupAvailable = app_db()->query('SELECT id FROM app_users LIMIT 1')->fetch() === false;
} catch (PDOException | RuntimeException $error) {
    error_log('Setup admin tidak dapat memeriksa database: ' . $error->getMessage());
    $errorMessage = 'Setup belum dapat dijalankan. Periksa config.php dan pastikan database/schema.sql sudah diimpor.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errorMessage === '') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (!$setupAvailable) {
        $errorMessage = 'Setup awal sudah digunakan. Hubungi administrator untuk membuat akun.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,64}$/D', $username)) {
        $errorMessage = 'Nama pengguna harus 3–64 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.';
    } elseif (strlen($password) < 8) {
        $errorMessage = 'Kata sandi admin minimal 8 karakter.';
    } else {
        try {
            $db = app_db();
            $db->beginTransaction();
            $hasAccount = $db->query('SELECT id FROM app_users LIMIT 1 FOR UPDATE')->fetch();
            if ($hasAccount) {
                $db->rollBack();
                $setupAvailable = false;
                $errorMessage = 'Setup awal sudah digunakan. Hubungi administrator untuk membuat akun.';
            } else {
                $statement = $db->prepare(
                    "INSERT INTO app_users (username, password_hash, role) VALUES (:username, :password_hash, 'admin')"
                );
                $statement->execute([
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                $db->commit();
                $success = true;
            }
        } catch (PDOException $error) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Pembuatan admin awal gagal: ' . $error->getMessage());
            $errorMessage = 'Akun admin tidak dapat dibuat. Pastikan nama pengguna belum digunakan dan coba kembali.';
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
    <title>Setup Admin | Saruma Sejahtera</title>
    <link rel="stylesheet" href="styles.css?v=4">
  </head>
  <body class="auth-page">
    <header class="topbar">
      <a class="brand" href="login.php" aria-label="Saruma Sejahtera">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="setup-header-actions">
        <?= auth_back_button_markup() ?>
        <span class="secure-mark"><span class="status-dot"></span> SETUP ADMIN</span>
      </div>
    </header>
    <main class="auth-main">
      <section class="auth-card" aria-labelledby="setup-title">
        <div class="auth-mark" aria-hidden="true">✳</div>
        <span class="section-kicker">PENGATURAN AWAL</span>
        <h1 id="setup-title">Buat admin pertama</h1>
        <p class="auth-description">Halaman ini hanya dapat digunakan sekali untuk membuat admin pertama.</p>
        <?php if ($errorMessage !== ''): ?>
          <div class="auth-alert" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
          <div class="auth-success" role="status">Akun admin berhasil dibuat. Silakan masuk.</div>
          <a class="button button-primary button-full auth-link-button" href="login.php">Ke halaman masuk</a>
        <?php elseif ($setupAvailable): ?>
          <form method="post" action="setup.php" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <label class="field">
              <span>Nama pengguna admin</span>
              <input type="text" name="username" value="<?= h($username) ?>" required minlength="3" maxlength="64" pattern="[A-Za-z0-9._\-]+" autocomplete="username">
            </label>
            <label class="field">
              <span>Kata sandi admin (minimal 8 karakter)</span>
              <input type="password" name="password" required minlength="8" autocomplete="new-password">
            </label>
            <button class="button button-primary button-full" type="submit">Buat akun admin</button>
          </form>
        <?php elseif (!$setupAvailable && $errorMessage === ''): ?>
          <div class="auth-success" role="status">Admin awal sudah dibuat. Silakan masuk atau hubungi admin yang ada.</div>
          <a class="button button-primary button-full auth-link-button" href="login.php">Ke halaman masuk</a>
        <?php endif; ?>
      </section>
    </main>
    <footer class="auth-footer">© 2026 Saruma Sejahtera · PT Bank Perekonomian Rakyat Syariah</footer>
  </body>
</html>
