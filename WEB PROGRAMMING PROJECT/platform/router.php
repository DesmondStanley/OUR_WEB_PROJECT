<?php
// For PHP's built-in server only:  php -S localhost:8000 router.php
$path = strtolower(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/'));
if (preg_match('#(\.sqlite|\.md$|/includes/|/\.|router\.php)#', $path)
    || (str_contains($path, '/uploads/') && !preg_match('#\.(jpg|png|webp)$#', $path))) {
    http_response_code(404);
    exit('Not found');
}
return false;
