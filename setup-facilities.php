<?php
require_once __DIR__ . '/auth.php';
$currentUser = require_admin();
$offices = app_offices();
$errorMessage = '';
$successMessage = '';
$submittedUserId = null;
$submittedAccess = null;

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $successMessage = 'Akses menu berhasil disimpan.';
} elseif (isset($_GET['status']) && $_GET['status'] === 'changed') {
    $successMessage = 'Status akun berhasil diperbarui.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
    $canAccessCalculator = isset($_POST['can_access_calculator']) ? 1 : 0;
    $canAccessReports = isset($_POST['can_access_reports']) ? 1 : 0;
    $canAccessFeedback = isset($_POST['can_access_feedback']) ? 1 : 0;
    if (is_int($userId)) {
        $submittedUserId = $userId;
        $submittedAccess = [
            'calculator' => $canAccessCalculator === 1,
            'reports' => $canAccessReports === 1,
            'feedback' => $canAccessFeedback === 1,
        ];
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (($_POST['action'] ?? '') !== 'save_menu_access') {
        $errorMessage = 'Jenis permintaan tidak valid.';
    } elseif (!is_int($userId) || $userId < 1) {
        $errorMessage = 'Akun yang dipilih tidak valid.';
    } elseif ($canAccessCalculator === 0 && $canAccessReports === 0 && $canAccessFeedback === 0) {
        $errorMessage = 'Pilih minimal satu menu untuk akun ini.';
    } else {
        try {
            $lookup = app_db()->prepare('SELECT role FROM app_users WHERE id = :id');
            $lookup->execute(['id' => $userId]);
            $targetUser = $lookup->fetch();
            if (!$targetUser || $targetUser['role'] !== 'user') {
                $errorMessage = 'Akses menu hanya dapat diatur untuk akun Pengguna.';
            } else {
                $statement = app_db()->prepare(
                    "UPDATE app_users
                     SET can_access_calculator = :calculator, can_access_reports = :reports,
                         can_access_feedback = :feedback
                     WHERE id = :id AND role = 'user'"
                );
                $statement->execute([
                    'calculator' => $canAccessCalculator,
                    'reports' => $canAccessReports,
                    'feedback' => $canAccessFeedback,
                    'id' => $userId,
                ]);
                redirect_to('setup-facilities.php?saved=1');
            }
        } catch (PDOException $error) {
            error_log('Perubahan akses menu pengguna gagal: ' . $error->getMessage());
            $errorMessage = 'Akses menu tidak dapat disimpan. Periksa koneksi database lalu coba kembali.';
        }
    }
}

$users = app_db()->query(
    "SELECT id, username, office_code, is_active, can_access_calculator, can_access_reports, can_access_feedback
     FROM app_users WHERE role = 'user' ORDER BY username"
)->fetchAll();
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17451f">
    <title>Setup Fasilitas | Kalkulator CKPN Pembiayaan Syariah</title>
    <link rel="stylesheet" href="styles.css?v=4">
  </head>
  <body class="auth-page">
    <header class="topbar">
      <a class="brand" href="dashboard.php" aria-label="Saruma Sejahtera - Menu utama">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="account-nav">
        <span><?= h($currentUser['username']) ?></span>
        <?= auth_back_button_markup() ?>
        <a href="setup-menu.php" data-navigation-direction="back">← Kembali ke Setup</a>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <button type="submit">Keluar</button>
        </form>
      </div>
    </header>
    <main class="admin-main">
      <section class="auth-card users-card facility-users-card">
        <span class="section-kicker">ADMINISTRASI INTERNAL</span>
        <h1>Setup Fasilitas</h1>
        <p class="auth-description">Pilih menu yang boleh diakses setiap pengguna. Admin selalu memiliki akses ke semua menu.</p>
        <?php if ($errorMessage !== ''): ?>
          <div class="auth-alert" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>
        <?php if ($successMessage !== ''): ?>
          <div class="auth-success" role="status"><?= h($successMessage) ?></div>
        <?php endif; ?>
        <h2>Daftar akun pengguna</h2>
        <div class="table-scroll">
          <table class="users-table">
            <thead>
              <tr><th scope="col">No.</th><th scope="col">Nama pengguna</th><th scope="col">Kantor</th><th scope="col">Status</th><th scope="col">Akses menu</th><th scope="col">Aksi</th></tr>
            </thead>
            <tbody>
              <?php if (empty($users)): ?>
                <tr class="empty-row"><td colspan="6">Belum ada akun Pengguna.</td></tr>
              <?php else: ?>
                <?php foreach ($users as $index => $user): ?>
                  <?php
                    $calculatorAccess = $submittedUserId === (int) $user['id'] && $submittedAccess !== null
                        ? $submittedAccess['calculator']
                        : (int) $user['can_access_calculator'] === 1;
                    $reportsAccess = $submittedUserId === (int) $user['id'] && $submittedAccess !== null
                        ? $submittedAccess['reports']
                        : (int) $user['can_access_reports'] === 1;
                    $isActive = (int) $user['is_active'] === 1;
                  ?>
                  <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= h($user['username']) ?></td>
                    <td><?= h($offices[$user['office_code']] ?? 'Belum ditetapkan') ?></td>
                    <td><?= $isActive ? 'Aktif' : 'Nonaktif' ?></td>
                    <td>
                      <form method="post" action="setup-facilities.php" class="menu-access-form">
                        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                        <input type="hidden" name="action" value="save_menu_access">
                        <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                        <div class="menu-access-options">
                          <label>
                            <input type="checkbox" name="can_access_calculator" value="1" <?= $calculatorAccess ? 'checked' : '' ?>>
                            Kalkulator
                          </label>
                          <label>
                            <input type="checkbox" name="can_access_reports" value="1" <?= $reportsAccess ? 'checked' : '' ?>>
                            Laporan
                          </label>
                          <?php
                            $feedbackAccess = $submittedUserId === (int) $user['id'] && $submittedAccess !== null
                                ? $submittedAccess['feedback']
                                : (int) $user['can_access_feedback'] === 1;
                          ?>
                          <label>
                            <input type="checkbox" name="can_access_feedback" value="1" <?= $feedbackAccess ? 'checked' : '' ?>>
                            Respon Nasabah
                          </label>
                        </div>
                        <button class="button button-secondary" type="submit">Simpan</button>
                      </form>
                    </td>
                    <td>
                      <div class="user-actions">
                        <a class="button button-secondary" href="admin.php?edit_id=<?= (int) $user['id'] ?>">Edit</a>
                        <form
                          method="post"
                          action="admin.php"
                          class="user-status-form"
                          onsubmit="return confirm('<?= $isActive ? 'Hapus akun dengan menonaktifkan aksesnya? Riwayat laporan tetap tersimpan.' : 'Aktifkan akun ini kembali?' ?>')"
                        >
                          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                          <input type="hidden" name="action" value="set_active">
                          <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                          <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                          <input type="hidden" name="return_to" value="setup-facilities">
                          <button class="button <?= $isActive ? 'button-danger-quiet' : 'button-secondary' ?>" type="submit"><?= $isActive ? 'Hapus' : 'Aktifkan' ?></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="facility-list-actions">
          <a class="button button-primary" href="admin.php#new-user">Tambah pengguna</a>
        </div>
      </section>
    </main>
  </body>
</html>
