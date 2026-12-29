<?php
require_once __DIR__ . '/auth.php';
$currentUser = require_login();
$errorMessage = '';
$successMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = (string) ($_POST['current_password'] ?? '');
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (strlen($newPassword) < 8) {
        $errorMessage = 'Kata sandi baru minimal 8 karakter.';
    } elseif ($newPassword !== $confirmPassword) {
        $errorMessage = 'Kata sandi baru dan konfirmasi tidak sama.';
    } else {
        $statement = app_db()->prepare('SELECT password_hash FROM app_users WHERE id = :id');
        $statement->execute(['id' => $currentUser['id']]);
        $account = $statement->fetch();
        if (!$account || !password_verify($currentPassword, $account['password_hash'])) {
            $errorMessage = 'Kata sandi saat ini salah.';
        } else {
            $update = app_db()->prepare('UPDATE app_users SET password_hash = :password_hash WHERE id = :id');
            $update->execute([
                'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                'id' => $currentUser['id'],
            ]);
            session_regenerate_id(true);
            $successMessage = 'Kata sandi berhasil diubah.';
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
    <title>Ubah Kata Sandi | Saruma Sejahtera</title>
    <link rel="stylesheet" href="styles.css?v=4">
  </head>
  <body class="auth-page">
    <header class="topbar">
      <a class="brand" href="index.php" aria-label="Saruma Sejahtera">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <?= auth_back_button_markup() ?>
    </header>
    <main class="auth-main">
      <section class="auth-card" aria-labelledby="password-title">
        <span class="section-kicker">KEAMANAN AKUN</span>
        <h1 id="password-title">Ubah kata sandi</h1>
        <?php if ($errorMessage !== ''): ?>
          <div class="auth-alert" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>
        <?php if ($successMessage !== ''): ?>
          <div class="auth-success" role="status"><?= h($successMessage) ?></div>
        <?php endif; ?>
        <form method="post" action="change-password.php" class="auth-form">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <label class="field">
            <span>Kata sandi saat ini</span>
            <input type="password" name="current_password" required autocomplete="current-password">
          </label>
          <label class="field">
            <span>Kata sandi baru (minimal 8 karakter)</span>
            <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
          </label>
          <label class="field">
            <span>Konfirmasi kata sandi baru</span>
            <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password">
          </label>
          <button class="button button-primary button-full" type="submit">Simpan kata sandi</button>
        </form>
      </section>
    </main>
  </body>
</html>
