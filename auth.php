<?php
declare(strict_types=1);

function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $configPath = __DIR__ . '/config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Konfigurasi belum tersedia. Salin config.example.php menjadi config.php lalu isi pengaturan MySQL.');
    }

    $loaded = require $configPath;
    if (!is_array($loaded)) {
        throw new RuntimeException('Format konfigurasi aplikasi tidak valid.');
    }

    $config = $loaded;
    return $config;
}

function app_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = app_config();
    foreach (['db_host', 'db_name', 'db_user', 'db_password'] as $key) {
        if (!array_key_exists($key, $config)) {
            throw new RuntimeException('Pengaturan MySQL belum lengkap di config.php.');
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        $config['db_name']
    );

    try {
        $pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $error) {
        error_log('Koneksi MySQL aplikasi gagal: ' . $error->getMessage());
        throw new RuntimeException('Database belum dapat dihubungi. Periksa konfigurasi MySQL.');
    }

    return $pdo;
}

function app_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = isset($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_name('SARUMA_SESSION');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

function app_user(): ?array
{
    app_start_session();
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !ctype_digit((string) $userId)) {
        return null;
    }

    $statement = app_db()->prepare(
        'SELECT id, username, role, office_code, can_access_calculator, can_access_reports, can_access_feedback
         FROM app_users WHERE id = :id AND is_active = 1'
    );
    $statement->execute(['id' => (int) $userId]);
    $user = $statement->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function app_offices(): array
{
    return [
        'head_office_operational' => 'Kantor Pusat Operasional',
        'cash_madapolo' => 'Kantor Kas Madapolo',
        'cash_saketa' => 'Kantor Kas Saketa',
        'cash_maffa' => 'Kantor Kas Maffa',
        'cash_makian' => 'Kantor Kas Makian',
        'payment_point_rsud' => 'Payment Point RSUD',
    ];
}

function user_can_access_menu(array $user, string $menu): bool
{
    if ($user['role'] === 'admin') {
        return true;
    }

    $accessColumns = [
        'calculator' => 'can_access_calculator',
        'reports' => 'can_access_reports',
        'feedback' => 'can_access_feedback',
    ];
    if (!array_key_exists($menu, $accessColumns)) {
        throw new InvalidArgumentException('Jenis akses menu tidak valid.');
    }

    return (int) ($user[$accessColumns[$menu]] ?? 0) === 1;
}

function require_menu_access(array $user, string $menu): void
{
    if (!user_can_access_menu($user, $menu)) {
        http_response_code(403);
        exit('Akses ke menu ini tidak diberikan. Hubungi admin.');
    }
}

function require_login(): array
{
    $user = app_user();
    if ($user === null) {
        redirect_to('login.php');
    }

    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Akses hanya untuk admin.');
    }

    return $user;
}

function csrf_token(): string
{
    app_start_session();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token($submittedToken): bool
{
    app_start_session();
    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function auth_back_button_markup(): string
{
    return '<button type="button" class="button button-quiet topbar-home" data-navigation-direction="back" aria-label="Kembali ke halaman sebelumnya">'
        . '<span aria-hidden="true">←</span> Kembali'
        . '</button>'
        . auth_transition_assets_markup();
}

function auth_navigation_markup(bool $showBackButton = true, bool $showLogoutButton = true): string
{
    $backButton = $showBackButton ? auth_back_button_markup() : '';
    $logoutButton = $showLogoutButton
        ? '<form method="post" action="logout.php" class="topbar-logout-form">'
            . '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">'
            . '<button type="submit" class="button button-quiet topbar-logout">Keluar</button>'
            . '</form>'
        : '';

    $quickNav = '';
    $currentUser = app_user();
    if ($currentUser !== null) {
        $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $currentPage = basename((string) $requestPath);
        $navItems = [
            ['dashboard.php', 'Menu Utama', 'dashboard.php'],
        ];
        if (user_can_access_menu($currentUser, 'calculator')) {
            $navItems[] = ['index.php', 'Kalkulator', 'index.php'];
        }
        if (user_can_access_menu($currentUser, 'reports')) {
            $navItems[] = ['reports.php', 'Laporan', 'reports.php'];
        }
        if (user_can_access_menu($currentUser, 'feedback')) {
            $navItems[] = ['customer-feedback.php', 'Respon Nasabah', 'customer-feedback.php'];
        }
        if (($currentUser['role'] ?? '') === 'admin') {
            $navItems[] = ['setup-menu.php', 'Setup', 'setup-menu.php'];
        }

        $quickNav = '<nav class="portal-quick-nav" aria-label="Navigasi utama">';
        foreach ($navItems as [$href, $label, $activePage]) {
            $isCurrent = $currentPage === $activePage;
            $quickNav .= '<a href="' . h($href) . '"' . ($isCurrent ? ' class="is-active" aria-current="page"' : '') . '>' . h($label) . '</a>';
        }
        $quickNav .= '</nav>';
    }

    return $quickNav
        . $backButton
        . $logoutButton
        . auth_transition_assets_markup();
}

function auth_profile_menu_markup(array $user): string
{
    $username = h($user['username'] ?? '');

    return '<div class="profile-menu" data-profile-menu data-profile-user="' . $username . '">'
        . '<button class="account-trigger" type="button" aria-haspopup="dialog" aria-controls="profile-dialog" aria-label="Edit profil">'
        . '<img class="account-avatar" src="public/assets/avatar-chick.svg" data-profile-avatar alt="">'
        . '<span data-profile-name>' . $username . '</span>'
        . '<span class="account-trigger-chevron" aria-hidden="true">⌄</span>'
        . '</button>'
        . '<dialog class="profile-dialog" id="profile-dialog" aria-labelledby="profile-dialog-title">'
        . '<div class="profile-dialog-heading">'
        . '<div><span class="profile-dialog-kicker">AKUN INTERNAL</span><h2 id="profile-dialog-title">Edit Profil</h2></div>'
        . '<button class="profile-dialog-close" type="button" data-profile-close aria-label="Tutup">×</button>'
        . '</div>'
        . '<form class="profile-edit-form" data-profile-form>'
        . '<label class="profile-photo-picker">'
        . '<img src="public/assets/avatar-chick.svg" data-profile-preview alt="Pratinjau foto profil">'
        . '<span><strong>Ubah foto profil</strong><small>JPG, PNG, atau WEBP</small></span>'
        . '<input type="file" accept="image/jpeg,image/png,image/webp" data-profile-photo-input>'
        . '</label>'
        . '<label class="profile-field"><span>Nama</span><input type="text" name="display_name" value="' . $username . '" maxlength="64" required data-profile-name-input></label>'
        . '<label class="profile-field"><span>Keterangan</span><textarea name="description" maxlength="160" rows="3" placeholder="Tambahkan keterangan singkat" data-profile-description></textarea></label>'
        . '<p class="profile-feedback" data-profile-feedback role="status">Perubahan profil tersimpan di browser ini.</p>'
        . '<button class="button button-primary profile-save-button" type="submit">Simpan perubahan</button>'
        . '</form>'
        . '<form method="post" action="logout.php" class="profile-logout-form">'
        . '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">'
        . '<button class="profile-logout-button" type="submit">Log Out</button>'
        . '</form>'
        . '</dialog>'
        . '</div>'
        . '<script src="public/js/profile-menu.js?v=1" defer></script>';
}

function auth_transition_assets_markup(): string
{
    static $included = false;
    if ($included) {
        return '';
    }

    $included = true;
    return '<script src="public/js/page-transitions.js?v=2" defer></script>';
}

function redirect_to(string $path): void
{
    header('Location: ' . $path);
    exit;
}
