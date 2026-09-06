<?php

// Define constants for the application path
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');

// Autoload classes manually since there's no composer PSR-4 map for the app initially
spl_autoload_register(function ($className) {
    // Array of directories to search for classes
    $directories = [
        APP_PATH . '/controllers/',
        APP_PATH . '/services/',
        APP_PATH . '/repositories/',
        APP_PATH . '/helpers/',
        APP_PATH . '/models/',
        APP_PATH . '/pos_engine/',
    ];

    foreach ($directories as $directory) {
        $file = $directory . $className . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Load the database configuration or dependencies if required
// In test mode, we might want to use a separate in-memory SQLite database,
// but for simplicity, we mock the Database instance or use a test database.

// Set an environment variable so the Database class knows it's in testing mode.
putenv('APP_ENV=testing');

require_once APP_PATH . '/config/database.php';

// Disable standard session starts when running tests in CLI
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/TestCase.php';
