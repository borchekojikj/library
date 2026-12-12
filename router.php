<?php

/**
 * For the server that comes with PHP: php -S localhost:8040 router.php
 * It does what .htaccess does on Apache.
 */

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath(__DIR__ . $path);
$private = '#^/(Classes|Components|Database|tests)(/|$)|/\.|\.(sql|sqlite|md|drawio)$|^/(Autoload|Helpers|config|config\.example|router)\.php$#i';

if ($path !== '/' && (preg_match($private, $path) || !$file || !is_file($file) || !str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR))) {
    require __DIR__ . '/Autoload.php';
    stop(404, 'There is nothing here', 'The page may have moved, or the address has a typing mistake.');
}

return false;
