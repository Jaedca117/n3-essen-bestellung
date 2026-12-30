<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/ui.php';

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    page_start([], 'Konfiguration fehlt', 'home');
    echo '<h1 class="n3-title">Konfiguration fehlt</h1>';
    feedback('Kopiere config.sample.php nach config.php und trage die Datenbankverbindung ein.', null);
    page_end();
    exit;
}

$config = require $configPath;

date_default_timezone_set((string) ($config['timezone'] ?? 'Europe/Berlin'));

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/AppRepository.php';
require_once __DIR__ . '/AppService.php';
