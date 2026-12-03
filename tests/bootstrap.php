<?php

/* require_once dirname(__DIR__) . '/vendor/autoload.php';

$raiz = dirname(__DIR__);
$entorno = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'desarrollo';

if ($entorno === 'testing' && file_exists($raiz . '/.env.testing')) {
    Dotenv\Dotenv::createImmutable($raiz, '.env.testing')->load();
}

// Carga variables generales restantes de .env sin sobrescribir las de .env.testing
if (file_exists($raiz . '/.env')) {
    Dotenv\Dotenv::createImmutable($raiz)->safeLoad();
}

if (session_status() === PHP_SESSION_NONE) {
    $_SESSION = [];
} */



require_once dirname(__DIR__) . '/vendor/autoload.php';

$raiz = dirname(__DIR__);
$entorno = $_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'desarrollo';

if ($entorno === 'testing' && file_exists($raiz . '/.env.testing')) {
    Dotenv\Dotenv::createImmutable($raiz, '.env.testing')->load();
}

// Carga variables generales restantes de .env sin sobrescribir las de .env.testing
if (file_exists($raiz . '/.env')) {
    Dotenv\Dotenv::createImmutable($raiz)->safeLoad();
}

date_default_timezone_set($_ENV['APP_TIMEZONE'] ?? 'America/Caracas');

if (session_status() === PHP_SESSION_NONE) {
    $_SESSION = [];
}