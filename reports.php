<?php
require_once __DIR__ . '/auth.php';
app_start_session();

$mainCategories = [
    'teller' => 'Laporan Teller',
    'customer_service' => 'Laporan Customer Service',
    'operational' => 'Laporan Operasional',
    'it' => 'Laporan IT',
];
$menriskCategories = [
    'menrisk_sop' => 'SOP',
    'menrisk_other' => 'Laporan Lainnya',
];
$monthNames = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember',
];
$selectedMonth = null;
$monthInput = $_GET['month'] ?? null;
if (is_string($monthInput) && ctype_digit($monthInput) && (int) $monthInput >= 1 && (int) $monthInput <= 12) {
    $selectedMonth = (int) $monthInput;
}
$selectedYear = null;
$yearInput = $_GET['year'] ?? null;
if (is_string($yearInput) && preg_match('/^\d{4}$/D', $yearInput) === 1 && (int) $yearInput >= 1000 && (int) $yearInput <= 9998) {
    $selectedYear = (int) $yearInput;
}
$categories = $mainCategories + [
    'menrisk_sop' => 'Laporan Menrisk - SOP',
    'menrisk_other' => 'Laporan Menrisk - Laporan Lainnya',
];
$offices = app_offices();
$maxFileSize = 10 * 1024 * 1024;
$errorMessage = '';
$successMessage = '';
$reportName = '';
$requestedCategory = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (string) ($_POST['category'] ?? '')
    : (string) ($_GET['category'] ?? '');
$isMenriskMenu = $_SERVER['REQUEST_METHOD'] !== 'POST' && $requestedCategory === 'menrisk';
$category = array_key_exists($requestedCategory, $categories) ? $requestedCategory : '';
$isMenriskCategory = isset($menriskCategories[$category]);

try {
    $currentUser = require_login();
} catch (PDOException | RuntimeException $error) {
    error_log('Halaman laporan tidak dapat memeriksa autentikasi: ' . $error->getMessage());
    redirect_to('login.php');
}
require_menu_access($currentUser, 'reports');

$isAdmin = $currentUser['role'] === 'admin';
$assignedOfficeCode = (string) ($currentUser['office_code'] ?? '');
$hasOfficeAccess = $isAdmin || array_key_exists($assignedOfficeCode, $offices);
$canAccessCategory = $hasOfficeAccess || $isMenriskCategory || $isMenriskMenu;
$officeCode = $isAdmin ? '' : $assignedOfficeCode;
$reports = [];
$availableYears = [];
if (!$hasOfficeAccess && $category !== '' && !$isMenriskCategory) {
    $errorMessage = 'Akun ini belum memiliki kantor akses. Hubungi admin untuk menetapkan kantor.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportName = trim((string) ($_POST['report_name'] ?? ''));
    $officeCode = $isMenriskCategory
        ? null
        : ($isAdmin ? (string) ($_POST['office_code'] ?? '') : $assignedOfficeCode);

    if ($category === '') {
        http_response_code(400);
        $errorMessage = 'Kategori laporan tidak valid.';
    } elseif (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif (!$canAccessCategory) {
        $errorMessage = 'Akun ini belum memiliki kantor akses. Hubungi admin untuk menetapkan kantor.';
    } elseif (!$isMenriskCategory && !array_key_exists((string) $officeCode, $offices)) {
        $errorMessage = 'Pilih kantor laporan yang valid.';
    } elseif ($reportName === '') {
        $errorMessage = 'Nama laporan wajib diisi.';
    } elseif (preg_match('/[\x00-\x1F\x7F]/', $reportName) === 1) {
        $errorMessage = 'Nama laporan berisi karakter yang tidak valid.';
    } else {
        $nameLength = preg_match_all('/./us', $reportName, $nameCharacters);
        if ($nameLength === false || $nameLength > 150) {
            $errorMessage = 'Nama laporan maksimal 150 karakter.';
        } else {
            $file = $_FILES['pdf_file'] ?? null;
            if (!is_array($file) || !isset($file['error'])) {
                $errorMessage = 'Pilih file PDF yang akan diunggah.';
            } elseif ((int) $file['error'] !== UPLOAD_ERR_OK) {
                switch ((int) $file['error']) {
                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        $errorMessage = 'Ukuran file melampaui batas unggah server. Batas aplikasi adalah 10 MB.';
                        break;
                    case UPLOAD_ERR_PARTIAL:
                        $errorMessage = 'File hanya terunggah sebagian. Silakan coba kembali.';
                        break;
                    case UPLOAD_ERR_NO_FILE:
                        $errorMessage = 'Pilih file PDF yang akan diunggah.';
                        break;
                    case UPLOAD_ERR_NO_TMP_DIR:
                        $errorMessage = 'Folder sementara unggahan tidak tersedia di server.';
                        break;
                    case UPLOAD_ERR_CANT_WRITE:
                        $errorMessage = 'Server tidak dapat menulis file unggahan.';
                        break;
                    default:
                        $errorMessage = 'Unggahan gagal. Periksa pengaturan server lalu coba kembali.';
                        break;
                }
            } elseif ((int) $file['size'] <= 0 || (int) $file['size'] > $maxFileSize) {
                $errorMessage = 'File PDF harus berukuran lebih dari 0 dan maksimal 10 MB.';
            } elseif (!is_uploaded_file((string) $file['tmp_name'])) {
                $errorMessage = 'File unggahan tidak valid. Silakan pilih ulang file PDF.';
            } else {
                $temporaryPath = (string) $file['tmp_name'];
                $fileInfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $fileInfo->file($temporaryPath);
                $signature = file_get_contents($temporaryPath, false, null, 0, 5);
                if (!in_array($mimeType, ['application/pdf', 'application/x-pdf'], true) || $signature !== '%PDF-') {
                    $errorMessage = 'File yang dipilih bukan PDF yang valid.';
                } else {
                    $uploadDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'reports';
                    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
                        $errorMessage = 'Folder penyimpanan laporan tidak dapat dibuat. Periksa izin folder aplikasi.';
                    } else {
                        $storedFilename = bin2hex(random_bytes(16));
                        $storedPath = $uploadDirectory . DIRECTORY_SEPARATOR . $storedFilename . '.pdf';
                        if (!move_uploaded_file($temporaryPath, $storedPath)) {
                            $errorMessage = 'PDF tidak dapat disimpan di server. Periksa izin folder penyimpanan.';
                        } else {
                            $uploadedAt = new DateTimeImmutable('now', new DateTimeZone('Asia/Jayapura'));
                            try {
                                $statement = app_db()->prepare(
                                    'INSERT INTO report_uploads (category, office_code, report_name, stored_filename, file_size, uploaded_by, uploaded_at)
                                     VALUES (:category, :office_code, :report_name, :stored_filename, :file_size, :uploaded_by, :uploaded_at)'
                                );
                                $statement->execute([
                                    'category' => $category,
                                    'office_code' => $officeCode,
                                    'report_name' => $reportName,
                                    'stored_filename' => $storedFilename,
                                    'file_size' => (int) $file['size'],
                                    'uploaded_by' => (int) $currentUser['id'],
                                    'uploaded_at' => $uploadedAt->format('Y-m-d H:i:s'),
                                ]);
                                redirect_to('reports.php?category=' . rawurlencode($category) . '&uploaded=1');
                            } catch (PDOException | RuntimeException $error) {
                                if (is_file($storedPath) && !unlink($storedPath)) {
                                    error_log('File laporan yatim tidak dapat dibersihkan: ' . $storedPath);
                                }
                                error_log('Metadata unggahan laporan gagal disimpan: ' . $error->getMessage());
                                $errorMessage = 'Data laporan tidak dapat disimpan. Pastikan database/report_uploads.sql sudah diterapkan.';
                            }
                        }
                    }
                }
            }
        }
    }
}

if ($category !== '') {
    if (isset($_GET['uploaded']) && $_GET['uploaded'] === '1') {
        $successMessage = 'Laporan berhasil diunggah.';
    }

    if ($canAccessCategory) {
        try {
            $yearQuery = 'SELECT DISTINCT YEAR(r.uploaded_at) AS report_year
                          FROM report_uploads r
                          WHERE r.category = :category';
            $yearParameters = ['category' => $category];
            if (!$isAdmin && !$isMenriskCategory) {
                $yearQuery .= ' AND r.office_code = :office_code';
                $yearParameters['office_code'] = $assignedOfficeCode;
            }
            $yearQuery .= ' ORDER BY report_year DESC';
            $yearStatement = app_db()->prepare($yearQuery);
            $yearStatement->execute($yearParameters);
            $availableYears = array_map('intval', array_column($yearStatement->fetchAll(), 'report_year'));
            $availableYears[] = (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Jayapura')))->format('Y');
            if ($selectedYear !== null) {
                $availableYears[] = $selectedYear;
            }
            $availableYears = array_values(array_unique($availableYears));
            rsort($availableYears, SORT_NUMERIC);

            $query = 'SELECT r.id, r.office_code, r.report_name, r.uploaded_at, r.file_size, u.username AS reporter_name
                      FROM report_uploads r
                      INNER JOIN app_users u ON u.id = r.uploaded_by
                      WHERE r.category = :category';
            $parameters = ['category' => $category];
            if (!$isAdmin && !$isMenriskCategory) {
                $query .= ' AND r.office_code = :office_code';
                $parameters['office_code'] = $assignedOfficeCode;
            }
            if ($selectedYear !== null) {
                $rangeStart = new DateTimeImmutable(
                    sprintf('%04d-%02d-01 00:00:00', $selectedYear, $selectedMonth ?? 1),
                    new DateTimeZone('Asia/Jayapura')
                );
                $rangeEnd = $selectedMonth === null
                    ? $rangeStart->modify('+1 year')
                    : $rangeStart->modify('+1 month');
                $query .= ' AND r.uploaded_at >= :range_start AND r.uploaded_at < :range_end';
                $parameters['range_start'] = $rangeStart->format('Y-m-d H:i:s');
                $parameters['range_end'] = $rangeEnd->format('Y-m-d H:i:s');
            } elseif ($selectedMonth !== null) {
                $query .= ' AND MONTH(r.uploaded_at) = :report_month';
                $parameters['report_month'] = $selectedMonth;
            }
            $query .= ' ORDER BY r.uploaded_at DESC, r.id DESC';
            $statement = app_db()->prepare($query);
            $statement->execute($parameters);
            $reports = $statement->fetchAll();
        } catch (PDOException | RuntimeException $error) {
            error_log('Daftar laporan tidak dapat dimuat: ' . $error->getMessage());
            $errorMessage = 'Daftar laporan belum tersedia. Pastikan database/report_uploads.sql sudah diterapkan.';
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
    <title>Laporan | Kalkulator CKPN Pembiayaan Syariah</title>
    <link rel="stylesheet" href="styles.css?v=9">
  </head>
  <body>
    <header class="topbar">
      <a class="brand" href="dashboard.php" aria-label="Saruma Sejahtera - Menu utama">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="topbar-meta">
        <div class="topbar-tools">
          <span class="secure-mark"><span class="status-dot"></span> AKSES INTERNAL</span>
          <?= auth_navigation_markup(true, false) ?>
        </div>
        <?= auth_profile_menu_markup($currentUser) ?>
      </div>
    </header>
    <main class="portal-main">
      <section class="portal-intro">
        <span class="section-kicker">PELAPORAN</span>
        <h1>Laporan</h1>
        <p>Pilih kategori laporan yang akan diunggah.</p>
      </section>
      <?php if ($errorMessage !== ''): ?>
        <div class="auth-alert" role="alert"><?= h($errorMessage) ?></div>
      <?php endif; ?>
      <?php if ($category === '' && !$isMenriskMenu): ?>
        <nav class="portal-grid" aria-label="Kategori laporan">
          <?php foreach ($mainCategories as $categoryKey => $categoryName): ?>
            <a class="portal-card" href="reports.php?category=<?= h(rawurlencode($categoryKey)) ?>">
              <span class="portal-card-icon" aria-hidden="true">▤</span>
              <span class="portal-card-kicker">PELAPORAN</span>
              <h2><?= h($categoryName) ?></h2>
              <p>Unggah PDF dengan nama, nama pelapor, tanggal, dan jam unggah.</p>
              <span class="portal-card-action">Buka kategori <span aria-hidden="true">→</span></span>
            </a>
          <?php endforeach; ?>
          <a class="portal-card" href="reports.php?category=menrisk">
            <span class="portal-card-icon" aria-hidden="true">▤</span>
            <span class="portal-card-kicker">MANAJEMEN RISIKO</span>
            <h2>Laporan Menrisk</h2>
            <p>Unggah dokumen SOP dan laporan lainnya.</p>
            <span class="portal-card-action">Buka Laporan Menrisk <span aria-hidden="true">→</span></span>
          </a>
        </nav>
      <?php elseif ($isMenriskMenu): ?>
        <p class="report-back-link"><a href="reports.php">← Semua kategori laporan</a></p>
        <section class="report-upload-card">
          <div class="report-category-heading">
            <span class="section-kicker">MANAJEMEN RISIKO</span>
            <h2>Laporan Menrisk</h2>
          </div>
          <nav class="portal-grid" aria-label="Kategori Laporan Menrisk">
            <?php foreach ($menriskCategories as $categoryKey => $categoryName): ?>
              <a class="portal-card" href="reports.php?category=<?= h(rawurlencode($categoryKey)) ?>">
                <span class="portal-card-icon" aria-hidden="true">▤</span>
                <span class="portal-card-kicker">LAPORAN MENRISK</span>
                <h2><?= h($categoryName) ?></h2>
                <p>Unggah PDF dengan nama, kantor, tanggal, dan jam unggah.</p>
                <span class="portal-card-action">Buka kategori <span aria-hidden="true">→</span></span>
              </a>
            <?php endforeach; ?>
          </nav>
        </section>
      <?php else: ?>
        <p class="report-back-link">
          <a href="<?= isset($menriskCategories[$category]) ? 'reports.php?category=menrisk' : 'reports.php' ?>">
            <?= isset($menriskCategories[$category]) ? '← Laporan Menrisk' : '← Semua kategori laporan' ?>
          </a>
        </p>
        <section class="report-upload-card">
          <div class="report-category-heading">
            <span class="section-kicker">KATEGORI LAPORAN</span>
            <h2><?= h($categories[$category]) ?></h2>
          </div>
          <?php if ($successMessage !== ''): ?>
            <div class="auth-success" role="status"><?= h($successMessage) ?></div>
          <?php endif; ?>
          <?php if ($canAccessCategory): ?>
            <form method="post" action="reports.php?category=<?= h(rawurlencode($category)) ?>" class="report-upload-form" enctype="multipart/form-data">
              <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="category" value="<?= h($category) ?>">
              <label class="field">
                <span>Nama laporan</span>
                <input type="text" name="report_name" value="<?= h($reportName) ?>" required maxlength="150" autocomplete="off">
              </label>
              <?php if (!$isMenriskCategory): ?>
                <?php if ($isAdmin): ?>
                  <label class="field">
                    <span>Kantor</span>
                    <select name="office_code" required>
                      <option value="">Pilih kantor</option>
                      <?php foreach ($offices as $officeKey => $officeName): ?>
                        <option value="<?= h($officeKey) ?>" <?= $officeCode === $officeKey ? 'selected' : '' ?>><?= h($officeName) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                <?php else: ?>
                  <label class="field">
                    <span>Kantor akses</span>
                    <input type="text" value="<?= h($offices[$assignedOfficeCode]) ?>" readonly>
                  </label>
                <?php endif; ?>
              <?php endif; ?>
              <label class="field">
                <span>Nama pelapor</span>
                <input type="text" value="<?= h($currentUser['username']) ?>" readonly>
              </label>
              <label class="field">
                <span>File laporan (PDF, maksimal 10 MB)</span>
                <input type="file" name="pdf_file" accept=".pdf,application/pdf" required>
              </label>
              <p class="report-date-note">Tanggal dan jam unggah dicatat otomatis dalam waktu WIT.</p>
              <button class="button button-primary" type="submit">Unggah laporan</button>
            </form>
          <?php endif; ?>
        </section>
        <?php if ($canAccessCategory): ?>
          <section class="report-list-card">
            <h2>Daftar <?= h($categories[$category]) ?></h2>
            <form method="get" action="reports.php" class="report-filter-form">
              <input type="hidden" name="category" value="<?= h($category) ?>">
              <label class="field">
                <span>Bulan</span>
                <select name="month">
                  <option value="">Semua bulan</option>
                  <?php foreach ($monthNames as $monthNumber => $monthName): ?>
                    <option value="<?= $monthNumber ?>" <?= $selectedMonth === $monthNumber ? 'selected' : '' ?>><?= h($monthName) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label class="field">
                <span>Tahun</span>
                <select name="year">
                  <option value="">Semua tahun</option>
                  <?php foreach ($availableYears as $year): ?>
                    <option value="<?= $year ?>" <?= $selectedYear === $year ? 'selected' : '' ?>><?= $year ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <div class="report-filter-actions">
                <button class="button button-primary" type="submit">Terapkan filter</button>
                <a class="button button-secondary" href="reports.php?category=<?= h(rawurlencode($category)) ?>">Hapus filter</a>
              </div>
            </form>
            <div class="table-scroll">
              <table>
                <thead><tr><th>Nama laporan</th><?php if (!$isMenriskCategory): ?><th>Kantor</th><?php endif; ?><th>Nama pelapor</th><th>Tanggal &amp; jam unggah (WIT)</th><th>PDF</th></tr></thead>
                <tbody>
                  <?php if (empty($reports)): ?>
                    <tr class="empty-row"><td colspan="<?= $isMenriskCategory ? '4' : '5' ?>"><?= $selectedMonth !== null || $selectedYear !== null ? 'Tidak ada laporan sesuai filter ini.' : 'Belum ada laporan pada kategori ini.' ?></td></tr>
                  <?php else: ?>
                    <?php foreach ($reports as $report): ?>
                      <?php $uploadedDate = new DateTimeImmutable((string) $report['uploaded_at'], new DateTimeZone('Asia/Jayapura')); ?>
                      <tr>
                        <td><?= h($report['report_name']) ?></td>
                        <?php if (!$isMenriskCategory): ?><td><?= h($offices[$report['office_code']] ?? 'Belum dipilih') ?></td><?php endif; ?>
                        <td><?= h($report['reporter_name']) ?></td>
                        <td><?= h($uploadedDate->format('d/m/Y H:i')) ?></td>
                        <td><a href="download-report.php?id=<?= (int) $report['id'] ?>">Unduh PDF</a></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </section>
        <?php endif; ?>
      <?php endif; ?>
    </main>
    <footer class="footer">
      <span>© 2026 Saruma Sejahtera · PT Bank Perekonomian Rakyat Syariah</span>
      <span>Creator: <strong>Zycannn</strong></span>
    </footer>
  </body>
</html>
