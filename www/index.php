<?php
ob_start();
/**
 * POS System - Main Entry Point & Router
 * Routes requests to appropriate controllers
 */

// Error reporting — log to file only (display OFF to prevent PHPDesktop header overflow)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

// Set timezone (Using Riyadh as a permanent GMT+3 workaround for Egypt Summer Time)
date_default_timezone_set('Asia/Riyadh');

// Set encoding
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
header('Content-Type: text/html; charset=utf-8');

// Base path constant
define('BASE_PATH', __DIR__);
define('APP_PATH', __DIR__ . '/app');

// Autoload helpers
require_once APP_PATH . '/config/database.php';
require_once APP_PATH . '/helpers/Response.php';
require_once APP_PATH . '/helpers/Validator.php';
require_once APP_PATH . '/helpers/IconHelper.php';

// Initialize database & run migrations
$db = Database::getInstance();
$db->migrate();

// Auto-accrue employee salaries (runs once per day, not every page load)
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$accrualKey = 'accrual_done_' . date('Y-m-d');
if (empty($_SESSION[$accrualKey])) {
    try {
        require_once APP_PATH . '/repositories/EmployeeRepository.php';
        require_once APP_PATH . '/services/EmployeeService.php';
        $empService = new EmployeeService();
        $empService->runMonthlyAccrual();
        $_SESSION[$accrualKey] = true;
    } catch (Exception $e) {
        // Silent — don't block app if accrual fails
    }
}

session_write_close(); // Unlock session to allow concurrent AJAX requests

// Determine the requested page and action
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$action = isset($_GET['action']) ? $_GET['action'] : 'index';

// Route map
$routes = [
    'dashboard'  => 'DashboardController',
    'pos'        => 'POSController',
    'products'   => 'ProductController',
    'suppliers'  => 'SupplierController',
    'purchases'  => 'PurchaseController',
    'inventory'  => 'InventoryController',
    'sales'      => 'SaleController',
    'reports'    => 'ReportController',
    'employees'  => 'EmployeeController',
    'safe'       => 'SafeController',
    'customers'  => 'CustomerController',
];

// Autoload classes (Replaces slow glob disk scans)
spl_autoload_register(function ($class) {
    if (strpos($class, 'Controller') !== false) {
        $file = APP_PATH . "/controllers/{$class}.php";
    } elseif (strpos($class, 'Repository') !== false) {
        $file = APP_PATH . "/repositories/{$class}.php";
    } elseif (strpos($class, 'Service') !== false) {
        $file = APP_PATH . "/services/{$class}.php";
    } elseif (strpos($class, 'Engine') !== false) {
        // Try engine directories
        $file = APP_PATH . "/pos_engine/{$class}.php";
        if (!file_exists($file)) $file = APP_PATH . "/inventory_engine/{$class}.php";
        if (!file_exists($file)) $file = APP_PATH . "/report_engine/{$class}.php";
    } else {
        return;
    }
    
    if (file_exists($file)) {
        require_once $file;
    }
});

// Load required files based on route
if (isset($routes[$page])) {
    $controllerName = $routes[$page];
    
    if (class_exists($controllerName)) {
        $controller = new $controllerName();
        
        // Check if action method exists
        if (method_exists($controller, $action)) {
            $controller->$action();
        } else {
            // Default to index
            $controller->index();
        }
    } else {
        http_response_code(404);
        echo '<h1>Controller not found</h1>';
    }
} else {
    http_response_code(404);
    echo '<h1>Page not found</h1>';
}
