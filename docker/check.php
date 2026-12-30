<?php

declare(strict_types=1);

// Kein Aufruf der Startseite, damit der Healthcheck keinen Tagesreset auslöst.
require '/var/www/html/src/Database.php';
$config = require '/var/www/html/config.php';
Database::connect($config['db'])->query('SELECT 1');
exit(file_get_contents('http://127.0.0.1/style.css') === false ? 1 : 0);
