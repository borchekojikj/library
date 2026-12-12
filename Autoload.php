<?php

/**
 * The start of every page: session, classes, helpers and the database.
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}

// Only scripts from this site run, so a comment can never bring one along.
header("Content-Security-Policy: default-src 'self'; img-src 'self' http: https:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');

spl_autoload_register(function (string $class) {
    $file = __DIR__ . "/Classes/$class.php";
    if (is_file($file)) {
        require_once $file;
    }
});

require_once __DIR__ . '/Helpers.php';
require_once __DIR__ . '/Components/layout.php';
require_once __DIR__ . '/Components/cover.php';

$connObj = Database::connect();

if (!Database::isReady($connObj)) {
    http_response_code(503);
    exit('The library has no tables yet. Run this once: php Database/setup.php');
}
