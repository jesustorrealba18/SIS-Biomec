<?php

namespace Tests\Selenium;

use Facebook\WebDriver\Chrome\ChromeDriver;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverWait;
use PHPUnit\Framework\TestCase;
use PDO;

abstract class BaseSeleniumTestCase extends TestCase
{
    protected static array $config;
    protected static array $datos = [];   // ← fixtures auto-descubiertos
    protected ?RemoteWebDriver $driver = null;
    protected WebDriverWait $wait;

    // ─────────────────────────────────────────────────────────────────
    // setUpBeforeClass: descubre datos automáticamente
    // ─────────────────────────────────────────────────────────────────
    public static function setUpBeforeClass(): void
    {
        self::cargarEnv();
        self::$config = require __DIR__ . '/config.php';
        
        self::$datos = self::descubrirDatos();
    }

    private static function cargarEnv(): void
    {
        $envFile = __DIR__ . '/../../.env';
        if (!file_exists($envFile)) return;

        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (!str_contains($line, '=')) continue;
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            $_ENV[$k] = $_ENV[$k] ?? $v;
            if (getenv($k) === false) {
                putenv("{$k}={$v}");
            }
        }
    }

    private static function pdo(): PDO
    {
        $db = self::$config['db'];
        $pdo = new PDO(
            "mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4",
            $db['user'],
            $db['pass']
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    }

    private static function descubrirDatos(): array
    {
        $pdo = self::pdo();
        $d = [];

        // Atleta con 3+ mediciones (para gráficas)
        $d['atleta_con_mediciones'] = (int) ($pdo->query(
            "SELECT id_atleta FROM mediciones_antropometricas
             WHERE deleted_at IS NULL
             GROUP BY id_atleta HAVING COUNT(*) >= 3 LIMIT 1"
        )->fetchColumn() ?: 0);

        // Si no hay 3+, usar cualquiera con al menos 1
        if (!$d['atleta_con_mediciones']) {
            $d['atleta_con_mediciones'] = (int) ($pdo->query(
                "SELECT id_atleta FROM mediciones_antropometricas
                 WHERE deleted_at IS NULL LIMIT 1"
            )->fetchColumn() ?: 0);
        }

        // Atleta SIN mediciones (para "No hay mediciones previas")
        $d['atleta_sin_mediciones'] = (int) ($pdo->query(
            "SELECT a.id_atleta FROM atletas a
             LEFT JOIN mediciones_antropometricas m
                 ON m.id_atleta = a.id_atleta AND m.deleted_at IS NULL
             WHERE a.estado='Activo' AND m.id_medicion IS NULL LIMIT 1"
        )->fetchColumn() ?: 0);

        // Atleta femenino (para RFM femenina)
        $d['atleta_femenino'] = (int) ($pdo->query(
            "SELECT id_atleta FROM atletas WHERE sexo='F' AND estado='Activo' LIMIT 1"
        )->fetchColumn() ?: 0);

        // Atleta masculino (para RFM masculina)
        $d['atleta_masculino'] = (int) ($pdo->query(
            "SELECT id_atleta FROM atletas WHERE sexo='M' AND estado='Activo' LIMIT 1"
        )->fetchColumn() ?: 0);

        // Primera medición editable
        $d['id_medicion_editable'] = (int) ($pdo->query(
            "SELECT id_medicion FROM mediciones_antropometricas
             WHERE deleted_at IS NULL ORDER BY id_medicion ASC LIMIT 1"
        )->fetchColumn() ?: 0);

        return $d;
    }

    // Helper para que los tests consulten los datos descubiertos
    protected static function dato(string $clave, $default = 0)
    {
        return self::$datos[$clave] ?? $default;
    }

    // ─────────────────────────────────────────────────────────────────
    // Driver
    // ─────────────────────────────────────────────────────────────────
    protected function setUp(): void
    {
        $opts = new ChromeOptions();
        if (self::$config['headless']) {
            $opts->addArguments(['--headless=new', '--window-size=1920,1080']);
        }
        $opts->addArguments(['--start-maximized', '--disable-notifications']);

        $caps = DesiredCapabilities::chrome();
        $caps->setCapability(ChromeOptions::CAPABILITY, $opts);
        $caps->setCapability('goog:loggingPrefs', ['browser' => 'ALL']);

        putenv('webdriver.chrome.driver=' . self::$config['chromedriver_path']);
        $this->driver = ChromeDriver::start($caps);
        $this->wait = new WebDriverWait($this->driver, 10);
    }

    protected function tearDown(): void
    {
        if ($this->driver) {
            try { $this->driver->quit(); } catch (\Throwable $e) {}
            $this->driver = null;
        }
    }

  /*   protected function login(string $role = 'admin'): RemoteWebDriver
    {
        $user = self::$config['admin_user'];
        $pass = self::$config['admin_pass'];
        $base = self::$config['base_url'];

        $this->driver->get("{$base}/index.php?p=login");
        $this->driver->findElement(WebDriverBy::name('usuario'))->clear()->sendKeys($user);
        $this->driver->findElement(WebDriverBy::name('password'))->clear()->sendKeys($pass);
        $this->driver->findElement(WebDriverBy::cssSelector('button[type=submit]'))->click();

        $this->wait->until(
            fn() => strpos($this->driver->getCurrentURL(), 'p=login') === false,
            'Login falló'
        );
        return $this->driver;
    } */

        protected function login(string $role = 'admin'): RemoteWebDriver
    {
        $user = self::$config['admin_user'];
        $pass = self::$config['admin_pass'];
        $base = rtrim(self::$config['base_url'], '/');
        $urlLogin = "{$base}/index.php?p=login";

        $this->driver->get($urlLogin);

        try {
            $inputUser = $this->wait->until(
                \Facebook\WebDriver\WebDriverExpectedCondition::visibilityOfElementLocated(
                    WebDriverBy::name('usuario')
                )
            );
        } catch (\Throwable $e) {
            $urlActual = $this->driver->getCurrentURL();
            $titulo = $this->driver->getTitle();
            throw new \RuntimeException(
                "No se encontró [name='usuario'] en '{$urlLogin}'. Chrome cargó URL='{$urlActual}' | Título='{$titulo}'.",
                0,
                $e
            );
        }

        $inputUser->clear()->sendKeys($user);
        $this->driver->findElement(WebDriverBy::name('password'))->clear()->sendKeys($pass);
        $this->driver->findElement(WebDriverBy::cssSelector('button[type=submit]'))->click();

        $this->wait->until(
            fn() => strpos($this->driver->getCurrentURL(), 'p=login') === false,
            'Login falló (posible credencial inválida o validación de CAPTCHA activa)'
        );
        return $this->driver;
    }

    protected function interceptarFetch(): void
    {
        $this->driver->executeScript(<<<JS
            window.__fetchLog = [];
            if (!window.__fetchHook) {
                const orig = window.fetch;
                window.fetch = function(...args) {
                    window.__fetchLog.push({ url: String(args[0]), time: Date.now() });
                    return orig.apply(this, args);
                };
                window.__fetchHook = true;
            }
        JS);
    }

    protected function requestsInterceptadas(): array
    {
        return (array) $this->driver->executeScript('return window.__fetchLog || [];');
    }

    protected function erroresConsola(): array
    {
        try {
            $logs = $this->driver->manage()->getLog('browser');
        } catch (\Throwable $e) {
            return [];
        }
        return array_values(array_filter($logs, fn($l) => ($l['level'] ?? '') === 'SEVERE'));
    }

    protected function sleepSec(float $s = 0.5): void
    {
        usleep((int) ($s * 1_000_000));
    }
}