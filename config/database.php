<?php
/**
 * config/database.php
 * Reads secrets from the .env file and returns a secure PDO connection.
 * Every other file does:  require_once __DIR__ . '/config/database.php';
 *                         $pdo = getDB();
 */
declare(strict_types=1);

/**
 * Load KEY=VALUE lines from a .env file into $_ENV.
 * Lines starting with # are comments.
 */
function loadEnv(string $path): void
{
    if (!is_readable($path)) {
        http_response_code(500);
        exit('Configuration error: .env file not found. Copy .env.example to .env and edit it.');
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        // Remove optional surrounding quotes.
        $value = trim($value, "\"'");
        $_ENV[$key] = $value;
    }
}

/**
 * Read one setting from .env, or return $default if it is missing.
 */
function env(string $key, ?string $default = null): ?string
{
    return $_ENV[$key] ?? $default;
}

// Load .env from the project root (one folder above /config).
loadEnv(dirname(__DIR__) . '/.env');

/**
 * Return one shared PDO connection (created on first use).
 *  - utf8mb4 charset
 *  - exceptions on errors
 *  - real prepared statements (EMULATE_PREPARES = false) to prevent SQL injection
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        env('DB_HOST', '127.0.0.1'),
        env('DB_PORT', '3306'),
        env('DB_NAME', 'visitor_photo_slideshow')
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, env('DB_USER', ''), env('DB_PASS', ''), $options);
    } catch (PDOException $e) {
        // Log the real reason privately; never show credentials to visitors.
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        if (env('APP_ENV', 'production') === 'development') {
            exit('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
        exit('Sorry, the service is temporarily unavailable.');
    }

    return $pdo;
}
