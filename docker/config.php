<?php

declare(strict_types=1);

return [
    'app_name' => 'Vereins-Essen',
    'app_logo' => '/ui/n3/assets/n3.png',
    'timezone' => 'Europe/Berlin',
    'db' => [
        'host' => 'db',
        'port' => 3306,
        'name' => 'n3_test',
        'user' => 'n3',
        'pass' => getenv('N3_DB_PASSWORD'),
        'charset' => 'utf8mb4',
        'table_prefix' => 'n3_essen_',
    ],
];
