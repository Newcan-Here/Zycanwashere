<?php
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$decodedPath = str_replace('\\', '/', rawurldecode((string) $requestPath));
if (preg_match('~(?:^|/)cadangan-pribadi(?:/|$)~i', $decodedPath)) {
    http_response_code(403);
    exit('Akses ditolak.');
}
if ($requestPath === '/index.html') {
    require __DIR__ . '/index.php';
    return true;
}

return false;
