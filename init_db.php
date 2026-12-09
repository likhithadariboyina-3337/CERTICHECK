<?php
/**
 * CertiCheck – Database Initializer Script
 * Creates the `certicheck` database, tables, and initial seed records if absent.
 */

require_once __DIR__ . '/config.php';

function initialize_certicheck_database(): void
{
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $sqlPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'certicheck.sql';
    if (!file_exists($sqlPath)) {
        throw new RuntimeException('Schema file not found: ' . $sqlPath);
    }

    $sql = file_get_contents($sqlPath);
    // Remove single-line SQL comments before splitting statements
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = preg_split('/;\s*[\r\n]+/', $sql);
    foreach ($statements as $stmt) {
        $trimmed = trim($stmt);
        if ($trimmed === '') {
            continue;
        }
        $pdo->exec($trimmed);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        initialize_certicheck_database();
        echo "CertiCheck database initialized successfully.\n";
    } catch (Throwable $e) {
        fwrite(STDERR, 'Initialization failed: ' . $e->getMessage() . "\n");
        exit(1);
    }
}
