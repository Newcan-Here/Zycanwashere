<?php
require_once __DIR__ . '/auth.php';
$currentUser = require_admin();
$errorMessage = '';
$successMessage = '';
$username = '';
$role = 'user';
$officeCode = '';
$offices = app_offices();
$editUser = null;
$editUsername = '';
$editRole = 'user';
$editOfficeCode = '';
$activeAdminCount = (int) app_db()->query(
    "SELECT COUNT(*) FROM app_users WHERE role = 'admin' AND is_active = 1"
)->fetchColumn();

if (isset($_GET['created']) && $_GET['created'] === '1') {
    $successMessage = 'Akun berhasil dibuat. Sampaikan nama pengguna dan kata sandi awal dengan aman.';
} elseif (isset($_GET['updated']) && $_GET['updated'] === '1') {
    $successMessage = 'Data akun berhasil diperbarui.';
} elseif (isset($_GET['status']) && $_GET['status'] === 'changed') {
    $successMessage = 'Status akun berhasil diperbarui.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (($_POST['action'] ?? '') === 'create') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? 'user');
        $officeCode = (string) ($_POST['office_code'] ?? '');

        if (!preg_match('/^[A-Za-z0-9._-]{3,64}$/D', $username)) {
            $errorMessage = 'Nama pengguna harus 3–64 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.';
        } elseif (strlen($password) < 8) {
            $errorMessage = 'Kata sandi minimal 8 karakter.';
        } elseif (!in_array($role, ['admin', 'user'], true)) {
            $errorMessage = 'Peran akun tidak valid.';
        } elseif ($role === 'user' && !array_key_exists($officeCode, $offices)) {
            $errorMessage = 'Pilih kantor akses untuk akun Pengguna.';
        } else {
            try {
                $statement = app_db()->prepare(
                    'INSERT INTO app_users (username, password_hash, role, office_code)
                     VALUES (:username, :password_hash, :role, :office_code)'
                );
                $statement->execute([
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => $role,
                    'office_code' => $role === 'admin' ? null : $officeCode,
                ]);
                redirect_to('admin.php?created=1');
            } catch (PDOException $error) {
                if ($error->getCode() === '23000') {
                    $errorMessage = 'Nama pengguna tersebut sudah digunakan.';
                } else {
                    error_log('Pembuatan akun oleh admin gagal: ' . $error->getMessage());
                    $errorMessage = 'Akun tidak dapat dibuat. Periksa koneksi database lalu coba kembali.';
                }
            }
        }
    } elseif (($_POST['action'] ?? '') === 'edit_user') {
        $editUserId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $editUsername = trim((string) ($_POST['username'] ?? ''));
        $editPassword = (string) ($_POST['password'] ?? '');
        $editRole = (string) ($_POST['role'] ?? 'user');
        $editOfficeCode = (string) ($_POST['office_code'] ?? '');

        if (!is_int($editUserId) || $editUserId < 1) {
            $errorMessage = 'Akun yang dipilih tidak valid.';
        } else {
            $lookup = app_db()->prepare(
                'SELECT id, username, role, office_code, is_active FROM app_users WHERE id = :id'
            );
            $lookup->execute(['id' => $editUserId]);
            $editUser = $lookup->fetch() ?: null;

            if ($editUser === null) {
                $errorMessage = 'Akun yang akan diedit tidak ditemukan.';
            } elseif (!preg_match('/^[A-Za-z0-9._-]{3,64}$/D', $editUsername)) {
                $errorMessage = 'Nama pengguna harus 3–64 karakter: huruf, angka, titik, garis bawah, atau tanda hubung.';
            } elseif ($editPassword !== '' && strlen($editPassword) < 8) {
                $errorMessage = 'Kata sandi baru minimal 8 karakter.';
            } elseif (!in_array($editRole, ['admin', 'user'], true)) {
                $errorMessage = 'Peran akun tidak valid.';
            } elseif ($editRole === 'user' && !array_key_exists($editOfficeCode, $offices)) {
                $errorMessage = 'Pilih kantor akses untuk akun Pengguna.';
            } elseif (
                $editUser['role'] === 'admin'
                && (int) $editUser['is_active'] === 1
                && $editRole !== 'admin'
                && (int) $editUser['id'] === (int) $currentUser['id']
            ) {
                $errorMessage = 'Admin yang sedang digunakan tidak dapat mengubah perannya sendiri.';
            } elseif (
                $editUser['role'] === 'admin'
                && (int) $editUser['is_active'] === 1
                && $editRole !== 'admin'
                && $activeAdminCount <= 1
            ) {
                $errorMessage = 'Peran admin terakhir tidak dapat diubah. Buat admin aktif lain terlebih dahulu.';
            } else {
                try {
                    $sql = 'UPDATE app_users SET username = :username, role = :role, office_code = :office_code';
                    $parameters = [
                        'username' => $editUsername,
                        'role' => $editRole,
                        'office_code' => $editRole === 'admin' ? null : $editOfficeCode,
                        'id' => $editUserId,
                    ];
                    if ($editPassword !== '') {
                        $sql .= ', password_hash = :password_hash';
                        $parameters['password_hash'] = password_hash($editPassword, PASSWORD_DEFAULT);
                    }
                    $sql .= ' WHERE id = :id';
                    $statement = app_db()->prepare($sql);
                    $statement->execute($parameters);
                    redirect_to('admin.php?updated=1');
                } catch (PDOException $error) {
                    if ($error->getCode() === '23000') {
                        $errorMessage = 'Nama pengguna tersebut sudah digunakan.';
                    } else {
                        error_log('Perubahan akun gagal: ' . $error->getMessage());
                        $errorMessage = 'Akun tidak dapat diperbarui. Periksa koneksi database lalu coba kembali.';
                    }
                }
            }
        }
    } elseif (($_POST['action'] ?? '') === 'set_active') {
        $targetUserId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
        $newActiveStatus = filter_var($_POST['is_active'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($targetUserId) || $targetUserId < 1 || !in_array($newActiveStatus, [0, 1], true)) {
            $errorMessage = 'Permintaan perubahan status akun tidak valid.';
        } else {
            $lookup = app_db()->prepare(
                'SELECT id, role, is_active FROM app_users WHERE id = :id'
            );
            $lookup->execute(['id' => $targetUserId]);
            $targetUser = $lookup->fetch();
            if (!$targetUser) {
                $errorMessage = 'Akun yang dipilih tidak ditemukan.';
            } elseif ($newActiveStatus === 0 && $targetUserId === (int) $currentUser['id']) {
                $errorMessage = 'Akun yang sedang digunakan tidak dapat dinonaktifkan.';
            } elseif (
                $newActiveStatus === 0
                && $targetUser['role'] === 'admin'
                && (int) $targetUser['is_active'] === 1
                && $activeAdminCount <= 1
            ) {
                $errorMessage = 'Admin aktif terakhir tidak dapat dinonaktifkan.';
            } else {
                $statement = app_db()->prepare('UPDATE app_users SET is_active = :is_active WHERE id = :id');
                $statement->execute([
                    'is_active' => $newActiveStatus,
                    'id' => $targetUserId,
                ]);
                redirect_to(
                    ($_POST['return_to'] ?? '') === 'setup-facilities'
                        ? 'setup-facilities.php?status=changed'
                        : 'admin.php?status=changed'
                );
            }
        }
    } else {
        $errorMessage = 'Jenis permintaan tidak valid.';
    }
}

$requestedEditId = filter_var($_GET['edit_id'] ?? null, FILTER_VALIDATE_INT);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit_id'])) {
    if (!is_int($requestedEditId) || $requestedEditId < 1) {
        $errorMessage = 'Akun yang dipilih tidak valid.';
    } else {
        $lookup = app_db()->prepare(
            'SELECT id, username, role, office_code, is_active FROM app_users WHERE id = :id'
        );
        $lookup->execute(['id' => $requestedEditId]);
        $editUser = $lookup->fetch() ?: null;
        if ($editUser === null) {
            $errorMessage = 'Akun yang akan diedit tidak ditemukan.';
        } else {
            $editUsername = (string) $editUser['username'];
            $editRole = (string) $editUser['role'];
            $editOfficeCode = (string) ($editUser['office_code'] ?? '');
        }
    }
}

$users = app_db()->query(
    'SELECT id, username, role, office_code, is_active, created_at FROM app_users ORDER BY username'
)->fetchAll();
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17451f">
    <title>Setup User | Saruma Sejahtera</title>
    <link rel="stylesheet" href="styles.css?v=4">
  </head>
  <body class="auth-page">
    <header class="topbar">
      <a class="brand" href="setup-menu.php" aria-label="Saruma Sejahtera - Setup">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="account-nav">
        <span><?= h($currentUser['username']) ?></span>
        <?= auth_back_button_markup() ?>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <button type="submit">Keluar</button>
        </form>
      </div>
    </header>
    <main class="admin-main">
      <?php if ($errorMessage !== ''): ?>
        <div class="auth-alert" role="alert"><?= h($errorMessage) ?></div>
      <?php endif; ?>
      <?php if ($successMessage !== ''): ?>
        <div class="auth-success" role="status"><?= h($successMessage) ?></div>
      <?php endif; ?>
      <section class="auth-card admin-card">
        <span class="section-kicker">ADMINISTRASI INTERNAL</span>
        <h1>Setup User</h1>
        <p class="auth-description">Buat akun, atur akses kantor, atau nonaktifkan akun tanpa menghapus riwayat laporannya.</p>
        <h2 id="new-user">Buat akun baru</h2>
        <form method="post" action="admin.php" class="auth-form">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="create">
          <label class="field">
            <span>Nama pengguna</span>
            <input type="text" name="username" value="<?= h($username) ?>" required minlength="3" maxlength="64" pattern="[A-Za-z0-9._\-]+" autocomplete="off">
          </label>
          <label class="field">
            <span>Kata sandi awal (minimal 8 karakter)</span>
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
          </label>
          <label class="field">
            <span>Peran</span>
            <select name="role" id="new-user-role">
              <option value="user" <?= $role === 'user' ? 'selected' : '' ?>>Pengguna</option>
              <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
          </label>
          <label class="field" id="new-user-office-field">
            <span>Kantor akses</span>
            <select name="office_code" id="new-user-office">
              <option value="">Pilih kantor</option>
              <?php foreach ($offices as $officeKey => $officeName): ?>
                <option value="<?= h($officeKey) ?>" <?= $officeCode === $officeKey ? 'selected' : '' ?>><?= h($officeName) ?></option>
              <?php endforeach; ?>
            </select>
            <small>Akun Pengguna hanya dapat mengakses laporan kantor yang ditetapkan. Admin otomatis memiliki akses semua kantor.</small>
          </label>
          <button class="button button-primary button-full" type="submit">Buat akun</button>
        </form>
      </section>
      <?php if ($editUser !== null): ?>
        <section class="auth-card admin-card user-edit-card">
          <span class="section-kicker">UBAH DATA AKUN</span>
          <h2>Edit akun: <?= h($editUser['username']) ?></h2>
          <p class="auth-description">Kosongkan kata sandi baru jika tidak ingin mengubahnya.</p>
          <form method="post" action="admin.php" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="edit_user">
            <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>">
            <label class="field">
              <span>Nama pengguna</span>
              <input type="text" name="username" value="<?= h($editUsername) ?>" required minlength="3" maxlength="64" pattern="[A-Za-z0-9._\-]+" autocomplete="off">
            </label>
            <label class="field">
              <span>Kata sandi baru (opsional, minimal 8 karakter)</span>
              <input type="password" name="password" minlength="8" autocomplete="new-password">
            </label>
            <label class="field">
              <span>Peran</span>
              <select name="role" id="edit-user-role">
                <option value="user" <?= $editRole === 'user' ? 'selected' : '' ?>>Pengguna</option>
                <option value="admin" <?= $editRole === 'admin' ? 'selected' : '' ?>>Admin</option>
              </select>
            </label>
            <label class="field" id="edit-user-office-field">
              <span>Kantor akses</span>
              <select name="office_code" id="edit-user-office">
                <option value="">Pilih kantor</option>
                <?php foreach ($offices as $officeKey => $officeName): ?>
                  <option value="<?= h($officeKey) ?>" <?= $editOfficeCode === $officeKey ? 'selected' : '' ?>><?= h($officeName) ?></option>
                <?php endforeach; ?>
              </select>
              <small>Pengguna hanya dapat mengakses laporan kantor yang ditetapkan. Admin otomatis memiliki akses semua kantor.</small>
            </label>
            <button class="button button-primary button-full" type="submit">Simpan perubahan</button>
            <a class="button button-secondary button-full" href="admin.php">Batal</a>
          </form>
          <?php
            $editIsActive = (int) $editUser['is_active'] === 1;
            $editIsCurrentUser = (int) $editUser['id'] === (int) $currentUser['id'];
            $editIsLastActiveAdmin = $editUser['role'] === 'admin' && $editIsActive && $activeAdminCount <= 1;
            $editCannotDeactivate = $editIsCurrentUser || $editIsLastActiveAdmin;
          ?>
          <div class="user-edit-danger-zone">
            <p>Hapus akun akan menonaktifkan akses login dan tetap menyimpan riwayat laporan.</p>
            <?php if ($editCannotDeactivate && $editIsActive): ?>
              <button
                class="button button-danger-quiet"
                type="button"
                disabled
                title="<?= $editIsCurrentUser ? 'Akun yang sedang digunakan tidak dapat dinonaktifkan.' : 'Admin aktif terakhir harus tetap aktif.' ?>"
              >Hapus akun</button>
            <?php else: ?>
              <form method="post" action="admin.php" onsubmit="return confirm('<?= $editIsActive ? 'Hapus akun dengan menonaktifkan aksesnya? Riwayat laporan tetap tersimpan.' : 'Aktifkan akun ini kembali?' ?>')">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="set_active">
                <input type="hidden" name="user_id" value="<?= (int) $editUser['id'] ?>">
                <input type="hidden" name="is_active" value="<?= $editIsActive ? '0' : '1' ?>">
                <button class="button <?= $editIsActive ? 'button-danger-quiet' : 'button-secondary' ?>" type="submit"><?= $editIsActive ? 'Hapus akun' : 'Aktifkan akun' ?></button>
              </form>
            <?php endif; ?>
          </div>
        </section>
      <?php endif; ?>
      <section class="auth-card users-card">
        <h2>Akun terdaftar</h2>
        <div class="table-scroll">
          <table class="users-table">
            <thead><tr><th>Nama pengguna</th><th>Peran</th><th>Akses kantor</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($users as $user): ?>
                <tr>
                  <td><?= h($user['username']) ?></td>
                  <td><?= $user['role'] === 'admin' ? 'Admin' : 'Pengguna' ?></td>
                  <td><?= $user['role'] === 'admin' ? 'Semua kantor' : h($offices[$user['office_code']] ?? 'Belum ditetapkan') ?></td>
                  <td><?= (int) $user['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?></td>
                  <td><?= h($user['created_at']) ?></td>
                  <td>
                    <div class="user-actions">
                      <a class="button button-secondary" href="admin.php?edit_id=<?= (int) $user['id'] ?>">Edit</a>
                      <?php
                        $isActive = (int) $user['is_active'] === 1;
                        $isCurrentUser = (int) $user['id'] === (int) $currentUser['id'];
                        $isLastActiveAdmin = $user['role'] === 'admin' && $isActive && $activeAdminCount <= 1;
                        $cannotDeactivate = $isCurrentUser || $isLastActiveAdmin;
                      ?>
                      <?php if ($cannotDeactivate): ?>
                        <button
                          class="button <?= $isActive ? 'button-danger-quiet' : 'button-secondary' ?>"
                          type="button"
                          disabled
                          title="<?= $isCurrentUser ? 'Akun yang sedang digunakan tidak dapat dinonaktifkan.' : 'Admin aktif terakhir harus tetap aktif.' ?>"
                        ><?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                      <?php else: ?>
                        <form method="post" action="admin.php" class="user-status-form" onsubmit="return confirm('<?= $isActive ? 'Nonaktifkan akun ini? Riwayat laporan tetap tersimpan.' : 'Aktifkan akun ini kembali?' ?>')">
                          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                          <input type="hidden" name="action" value="set_active">
                          <input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>">
                          <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                          <button class="button <?= $isActive ? 'button-danger-quiet' : 'button-secondary' ?>" type="submit"><?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
    <script>
      const updateOfficeRequirement = (roleId, fieldId, officeId) => {
        const role = document.getElementById(roleId);
        const field = document.getElementById(fieldId);
        const office = document.getElementById(officeId);
        if (!role || !field || !office) return;
        const requiresOffice = role.value === 'user';
        field.hidden = !requiresOffice;
        office.required = requiresOffice;
        role.addEventListener('change', () => {
          const requiresOffice = role.value === 'user';
          field.hidden = !requiresOffice;
          office.required = requiresOffice;
        });
      };
      updateOfficeRequirement('new-user-role', 'new-user-office-field', 'new-user-office');
      updateOfficeRequirement('edit-user-role', 'edit-user-office-field', 'edit-user-office');
    </script>
  </body>
</html>
