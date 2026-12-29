<?php
require_once __DIR__ . '/auth.php';
try {
    $currentUser = require_login();
} catch (PDOException | RuntimeException $error) {
    error_log('Halaman utama tidak dapat memeriksa autentikasi: ' . $error->getMessage());
    redirect_to('login.php');
}
require_menu_access($currentUser, 'calculator');

$applicationPage = __DIR__ . '/index.html';
if (!is_file($applicationPage) || !is_readable($applicationPage)) {
    http_response_code(500);
    error_log('Halaman aplikasi tidak tersedia: ' . $applicationPage);
    exit('Halaman aplikasi tidak tersedia.');
}

$applicationContent = file_get_contents($applicationPage);
if ($applicationContent === false) {
    http_response_code(500);
    error_log('Halaman aplikasi tidak dapat dibaca: ' . $applicationPage);
    exit('Halaman aplikasi tidak dapat dibaca.');
}

$authMenuPlaceholder = '<!-- AUTH_MENU -->';
if (substr_count($applicationContent, $authMenuPlaceholder) !== 1) {
    http_response_code(500);
    error_log('Placeholder menu autentikasi tidak ditemukan secara unik di index.html.');
    exit('Menu autentikasi tidak tersedia.');
}

echo str_replace($authMenuPlaceholder, auth_navigation_markup(), $applicationContent);
