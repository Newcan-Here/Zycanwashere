<?php
require_once __DIR__ . '/auth.php';
app_start_session();
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$cookieName = 'SARUMA_FEEDBACK_TOKEN';
$cookieToken = $_COOKIE[$cookieName] ?? null;
$hasValidCookie = is_string($cookieToken)
    && preg_match('/\A[a-f0-9]{64}\z/D', $cookieToken) === 1;
if (!$hasValidCookie) {
    $cookieToken = bin2hex(random_bytes(32));
    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    setcookie($cookieName, $cookieToken, [
        'expires' => time() + 31536000,
        'path' => '/customer-feedback.php',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    $_COOKIE[$cookieName] = $cookieToken;
}

try {
    $currentUser = app_user();
    $database = app_db();
} catch (PDOException | RuntimeException $error) {
    error_log('Halaman respon nasabah tidak dapat mengakses database: ' . $error->getMessage());
    http_response_code(503);
    exit('Respon Nasabah sementara tidak tersedia. Silakan coba kembali nanti.');
}

$ratings = [
    1 => ['emoji' => '&#128543;', 'label' => 'Sangat tidak senang'],
    2 => ['emoji' => '&#128577;', 'label' => 'Tidak senang'],
    3 => ['emoji' => '&#128528;', 'label' => 'Biasa saja'],
    4 => ['emoji' => '&#128578;', 'label' => 'Senang'],
    5 => ['emoji' => '&#128516;', 'label' => 'Sangat senang'],
];
$feedbackTextLength = static function (string $text): int {
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
};
$tokenHash = hash('sha256', $cookieToken);
$alreadySubmitted = false;
try {
    $existingResponse = $database->prepare(
        'SELECT id FROM customer_feedback WHERE browser_token_hash = :token_hash LIMIT 1'
    );
    $existingResponse->execute(['token_hash' => $tokenHash]);
    $alreadySubmitted = $existingResponse->fetchColumn() !== false;
} catch (PDOException $error) {
    error_log('Status respon nasabah tidak dapat diperiksa: ' . $error->getMessage());
    http_response_code(503);
    exit('Status respon sementara tidak tersedia. Silakan muat ulang halaman.');
}

$errorMessage = $isPost && !$hasValidCookie
    ? 'Cookie diperlukan untuk mengunci satu respon per browser. Aktifkan cookie lalu muat ulang halaman.'
    : '';
$selectedRating = null;
if ($isPost && $hasValidCookie) {
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $customerName = trim((string) ($_POST['customer_name'] ?? ''));
    $customerNote = trim((string) ($_POST['customer_note'] ?? ''));
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $errorMessage = 'Permintaan tidak valid. Muat ulang halaman lalu coba kembali.';
    } elseif ($alreadySubmitted) {
        redirect_to('customer-feedback.php');
    } elseif ($customerName === '' || $feedbackTextLength($customerName) > 100) {
        $errorMessage = 'Isi nama nasabah maksimal 100 karakter.';
    } elseif ($feedbackTextLength($customerNote) > 500) {
        $errorMessage = 'Keterangan tambahan maksimal 500 karakter.';
    } elseif (!is_int($rating) || !array_key_exists($rating, $ratings)) {
        $errorMessage = 'Pilih satu reaksi yang valid.';
    } else {
        $selectedRating = $rating;
        try {
            $submittedAt = new DateTimeImmutable('now', new DateTimeZone('Asia/Jayapura'));
            $statement = $database->prepare(
                'INSERT INTO customer_feedback (rating, browser_token_hash, customer_name, customer_note, submitted_by, submitted_at)
                 VALUES (:rating, :token_hash, :customer_name, :customer_note, :submitted_by, :submitted_at)'
            );
            $statement->execute([
                'rating' => $rating,
                'token_hash' => $tokenHash,
                'customer_name' => $customerName,
                'customer_note' => $customerNote !== '' ? $customerNote : null,
                'submitted_by' => $currentUser === null ? null : (int) $currentUser['id'],
                'submitted_at' => $submittedAt->format('Y-m-d H:i:s'),
            ]);
            redirect_to('customer-feedback.php');
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                try {
                    $duplicateResponse = $database->prepare(
                        'SELECT id FROM customer_feedback WHERE browser_token_hash = :token_hash LIMIT 1'
                    );
                    $duplicateResponse->execute(['token_hash' => $tokenHash]);
                    if ($duplicateResponse->fetchColumn() !== false) {
                        redirect_to('customer-feedback.php');
                    }
                } catch (PDOException | RuntimeException $checkError) {
                    error_log('Respon ganda nasabah tidak dapat diperiksa: ' . $checkError->getMessage());
                }
            }
            error_log('Respon nasabah gagal disimpan: ' . $error->getMessage());
            $errorMessage = 'Penilaian belum dapat disimpan. Silakan coba kembali.';
        } catch (RuntimeException $error) {
            error_log('Respon nasabah gagal disimpan: ' . $error->getMessage());
            $errorMessage = 'Penilaian belum dapat disimpan. Silakan coba kembali.';
        }
    }
}

$ratingCounts = array_fill_keys(array_keys($ratings), 0);
try {
    $countRows = $database->query(
        'SELECT rating, COUNT(*) AS reaction_count
         FROM customer_feedback
         GROUP BY rating'
    )->fetchAll();
    foreach ($countRows as $row) {
        $ratingValue = (int) $row['rating'];
        if (array_key_exists($ratingValue, $ratingCounts)) {
            $ratingCounts[$ratingValue] = (int) $row['reaction_count'];
        }
    }
} catch (PDOException $error) {
    error_log('Rekap respon nasabah tidak dapat dimuat: ' . $error->getMessage());
    http_response_code(503);
    exit('Rekap respon sementara tidak tersedia. Silakan muat ulang halaman.');
}
$totalResponses = array_sum($ratingCounts);
$showQrLink = $currentUser !== null && user_can_access_menu($currentUser, 'feedback');
$feedbackDetails = [];
if ($currentUser !== null) {
    try {
        $feedbackDetails = $database->query(
            'SELECT rating, customer_name, customer_note, submitted_at
             FROM customer_feedback
             ORDER BY submitted_at DESC, id DESC
             LIMIT 100'
        )->fetchAll();
    } catch (PDOException $error) {
        error_log('Daftar respon nasabah tidak dapat dimuat: ' . $error->getMessage());
    }
}
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#17451f">
    <title>Respon Nasabah | Saruma Sejahtera</title>
    <link rel="stylesheet" href="styles.css?v=12">
    <script src="public/js/customer-feedback.js?v=2" defer></script>
  </head>
  <body>
    <header class="topbar">
      <a class="brand" href="<?= $currentUser !== null ? 'dashboard.php' : 'customer-feedback.php' ?>" aria-label="Saruma Sejahtera">
        <img src="public/assets/saruma-logo.png" alt="Saruma Sejahtera, PT Bank Perekonomian Rakyat Syariah">
      </a>
      <div class="topbar-meta">
        <?php if ($currentUser !== null): ?>
          <div class="topbar-tools">
            <span class="secure-mark"><span class="status-dot"></span> RESPON NASABAH</span>
            <?= auth_navigation_markup() ?>
          </div>
          <?= auth_profile_menu_markup($currentUser) ?>
        <?php endif; ?>
      </div>
    </header>
    <main class="portal-main">
      <section class="portal-intro">
        <span class="section-kicker">LAYANAN NASABAH</span>
        <h1>Respon Nasabah</h1>
        <p>Silakan pilih reaksi untuk penilaian layanan yang diterima.</p>
      </section>
      <section class="feedback-card" aria-labelledby="feedback-question">
        <?php if ($errorMessage !== ''): ?>
          <div class="auth-alert" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>
        <?php if ($alreadySubmitted): ?>
          <div class="auth-success" role="status">
            Terima kasih, kami akan terus berbenah untuk menjadi lebih baik.
            <p>Respon dari browser ini sudah tercatat dan tidak dapat diubah.</p>
          </div>
        <?php else: ?>
          <form method="post" action="customer-feedback.php" data-feedback-form>
            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
            <fieldset class="feedback-fieldset">
              <legend id="feedback-question">Bagaimana penilaian Anda terhadap layanan kami?</legend>
              <p class="feedback-description">Isi nama, pilih satu reaksi, dan tambahkan keterangan jika diperlukan.</p>
              <div class="feedback-details-grid">
                <label class="feedback-field">
                  <span>Nama nasabah <strong>*</strong></span>
                  <input type="text" name="customer_name" maxlength="100" autocomplete="name" placeholder="Masukkan nama nasabah" required>
                </label>
                <label class="feedback-field">
                  <span>Keterangan tambahan <small>(opsional)</small></span>
                  <textarea name="customer_note" maxlength="500" rows="3" placeholder="Tulis keterangan singkat jika ada"></textarea>
                </label>
              </div>
              <div class="feedback-scale">
                <?php foreach ($ratings as $value => $ratingOption): ?>
                  <label class="feedback-choice">
                    <input
                      type="radio"
                      name="rating"
                      value="<?= (int) $value ?>"
                      required
                      <?= $selectedRating === $value ? 'checked' : '' ?>
                    >
                    <span class="feedback-option">
                      <span class="feedback-emoji" aria-hidden="true"><?= $ratingOption['emoji'] ?></span>
                      <span><?= h($ratingOption['label']) ?></span>
                    </span>
                  </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
            <button class="button button-primary feedback-submit" type="submit">Kirim reaksi</button>
          </form>
        <?php endif; ?>
        <section class="feedback-summary" aria-labelledby="feedback-summary-title">
          <h2 id="feedback-summary-title">Rekap respon</h2>
          <p class="feedback-total">Total: <strong><?= number_format($totalResponses, 0, ',', '.') ?></strong> respon</p>
          <ul class="feedback-results">
            <?php foreach ($ratings as $value => $ratingOption): ?>
              <?php
                $count = $ratingCounts[$value];
                $percentage = $totalResponses === 0 ? 0 : ($count / $totalResponses) * 100;
                $percentageLabel = number_format($percentage, 1, ',', '.') . '%';
                $barWidth = number_format($percentage, 1, '.', '');
              ?>
              <li class="feedback-result">
                <span class="feedback-result-label">
                  <span class="feedback-result-emoji" aria-hidden="true"><?= $ratingOption['emoji'] ?></span>
                  <?= h($ratingOption['label']) ?>
                </span>
                <span
                  class="feedback-result-meter"
                  role="progressbar"
                  aria-label="<?= h($ratingOption['label']) ?>"
                  aria-valuemin="0"
                  aria-valuemax="100"
                  aria-valuenow="<?= h($barWidth) ?>"
                ><span style="width: <?= h($barWidth) ?>%"></span></span>
                <span class="feedback-result-value"><?= number_format($count, 0, ',', '.') ?> · <?= h($percentageLabel) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <?php if ($currentUser !== null): ?>
            <section class="feedback-detail-list" aria-labelledby="feedback-detail-title">
              <h3 id="feedback-detail-title">Daftar respon nasabah</h3>
              <?php if ($feedbackDetails === []): ?>
                <p class="feedback-detail-empty">Belum ada data respon nasabah.</p>
              <?php else: ?>
                <div class="feedback-detail-table-wrap">
                  <table class="feedback-detail-table">
                    <thead>
                      <tr>
                        <th>Nama</th>
                        <th>Reaksi</th>
                        <th>Keterangan</th>
                        <th>Waktu WIT</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($feedbackDetails as $feedback): ?>
                        <?php $feedbackRating = (int) $feedback['rating']; ?>
                        <tr>
                          <td><?= h((string) $feedback['customer_name']) ?></td>
                          <td>
                            <span aria-hidden="true"><?= $ratings[$feedbackRating]['emoji'] ?></span>
                            <?= h($ratings[$feedbackRating]['label']) ?>
                          </td>
                          <td><?= $feedback['customer_note'] === null || $feedback['customer_note'] === '' ? '-' : h((string) $feedback['customer_note']) ?></td>
                          <td><?= h((string) $feedback['submitted_at']) ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </section>
          <?php endif; ?>
          <?php if ($showQrLink): ?>
            <a class="feedback-qr-link" href="customer-feedback-qr.php">Tampilkan QR untuk dibagikan kepada nasabah →</a>
          <?php endif; ?>
        </section>
      </section>
    </main>
    <footer class="footer">
      <span>© 2026 Saruma Sejahtera · PT Bank Perekonomian Rakyat Syariah</span>
    </footer>
  </body>
</html>
