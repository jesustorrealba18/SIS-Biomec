<?php

return [
    'base_url'          => getenv('SGRD_BASE_URL') ?: 'http://localhost/ProyectoPiscinaBolivariana/SIS-Biomec',
    'headless'          => getenv('SGRD_HEADLESS') === '1',
    'chromedriver_path' => __DIR__ . '/../../drivers/chromedriver.exe',

    // Credenciales del admin para login
    'admin_user' => getenv('SGRD_ADMIN_USER') ?: 'admin@sgrd.com',
    'admin_pass' => getenv('SGRD_ADMIN_PASS') ?: 'admin123',

    // Conexión BD para auto-discovery
    'db' => [
        'host' => getenv('DB_HOST')          ?: 'localhost',
        'user' => getenv('DB_USER')          ?: 'root',
        'pass' => getenv('DB_PASS')          ?: '',
        'name' => getenv('DB_NAME_NATACION') ?: 'sis_natacion',
    ],
];