<?php
/*
 * ConsuTrade - Configuration
 * Author: Kamogelo Phale
 * 
 * Reads configuration from Azure environment variables (App Settings) first,
 * then falls back to .env file for local development.
 */

// ============================================================
// LOAD ENVIRONMENT - AZURE FIRST
// ============================================================

$env = [
    // Database
    'DB_HOST' => $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? null,
    'DB_NAME' => $_ENV['DB_NAME'] ?? $_SERVER['DB_NAME'] ?? null,
    'DB_USER' => $_ENV['DB_USER'] ?? $_SERVER['DB_USER'] ?? null,
    'DB_PASS' => $_ENV['DB_PASS'] ?? $_SERVER['DB_PASS'] ?? null,

    // PayFast
    'PAYFAST_MERCHANT_ID' => $_ENV['PAYFAST_MERCHANT_ID'] ?? $_SERVER['PAYFAST_MERCHANT_ID'] ?? null,
    'PAYFAST_MERCHANT_KEY' => $_ENV['PAYFAST_MERCHANT_KEY'] ?? $_SERVER['PAYFAST_MERCHANT_KEY'] ?? null,
    'PAYFAST_SANDBOX' => $_ENV['PAYFAST_SANDBOX'] ?? $_SERVER['PAYFAST_SANDBOX'] ?? null,

    // Payment mode: 'payfast' (real) or 'mock' (demo — no outbound calls)
    'PAYMENT_MODE' => $_ENV['PAYMENT_MODE'] ?? $_SERVER['PAYMENT_MODE'] ?? null,

    // Mail mode: 'smtp' (real) or 'mock' (logs only, always "succeeds")
    'MAIL_MODE' => $_ENV['MAIL_MODE'] ?? $_SERVER['MAIL_MODE'] ?? null,

    // URL
    'BASE_URL' => $_ENV['BASE_URL'] ?? $_SERVER['BASE_URL'] ?? null,

    // Maintenance
    'MAINTENANCE_ALLOWED_IPS' => $_ENV['MAINTENANCE_ALLOWED_IPS'] ?? $_SERVER['MAINTENANCE_ALLOWED_IPS'] ?? null,

    // SMTP Email
    'SMTP_HOST' => $_ENV['SMTP_HOST'] ?? $_SERVER['SMTP_HOST'] ?? null,
    'SMTP_PORT' => $_ENV['SMTP_PORT'] ?? $_SERVER['SMTP_PORT'] ?? null,
    'SMTP_USER' => $_ENV['SMTP_USER'] ?? $_SERVER['SMTP_USER'] ?? null,
    'SMTP_PASS' => $_ENV['SMTP_PASS'] ?? $_SERVER['SMTP_PASS'] ?? null,
    'SMTP_FROM' => $_ENV['SMTP_FROM'] ?? $_SERVER['SMTP_FROM'] ?? null,
    'SMTP_FROM_NAME' => $_ENV['SMTP_FROM_NAME'] ?? $_SERVER['SMTP_FROM_NAME'] ?? null,
];

$azureVariablesSet = array_filter($env, function ($value) {
    return $value !== null && $value !== '';
});

if (empty($azureVariablesSet)) {
    $envFile = __DIR__ . '/../.env';
    if (file_exists($envFile)) {
        $envFileData = parse_ini_file($envFile);
        if ($envFileData !== false) {
            foreach ($envFileData as $key => $value) {
                $env[$key] = $value;
            }
        }
    }
}

if (defined('PHPUNIT_TESTING') && PHPUNIT_TESTING === true) {
    $testEnvFile = __DIR__ . '/../.env.testing';
    if (file_exists($testEnvFile)) {
        $testData = parse_ini_file($testEnvFile);
        if ($testData !== false) {
            foreach ($testData as $key => $value) {
                $env[$key] = $value;
            }
        }
    }
}

// ============================================================
// DEFAULTS
// ============================================================

if (!isset($env['PAYFAST_SANDBOX']) || $env['PAYFAST_SANDBOX'] === '') {
    $env['PAYFAST_SANDBOX'] = 'true';
}

// Safe default: mock unless explicitly opted into real PayFast.
if (!isset($env['PAYMENT_MODE']) || $env['PAYMENT_MODE'] === '') {
    $env['PAYMENT_MODE'] = 'mock';
}

if (!isset($env['MAIL_MODE']) || $env['MAIL_MODE'] === '') {
    $env['MAIL_MODE'] = 'smtp';
}

// ============================================================
// BASE URL FUNCTION
// ============================================================

function getBaseUrl(): string
{
    global $env;

    if (isset($env['BASE_URL']) && !empty($env['BASE_URL'])) {
        return rtrim($env['BASE_URL'], '/') . '/';
    }

    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = dirname($scriptName);

    if ($dir !== '/' && $dir !== '\\') {
        $dir = str_replace('\\', '/', $dir);
        return $protocol . '://' . $host . $dir . '/';
    }

    return $protocol . '://' . $host . '/';
}

// ============================================================
// DEFINE CONSTANTS
// ============================================================

define('DB_HOST', $env['DB_HOST'] ?? 'localhost');
define('DB_NAME', $env['DB_NAME'] ?? 'consutrade');
define('DB_USER', $env['DB_USER'] ?? 'root');
define('DB_PASS', $env['DB_PASS'] ?? '');

define('PAYFAST_MERCHANT_ID', $env['PAYFAST_MERCHANT_ID'] ?? '');
define('PAYFAST_MERCHANT_KEY', $env['PAYFAST_MERCHANT_KEY'] ?? '');

$sandbox = isset($env['PAYFAST_SANDBOX']) ? filter_var($env['PAYFAST_SANDBOX'], FILTER_VALIDATE_BOOLEAN) : true;
define('PAYFAST_SANDBOX', $sandbox);

if (PAYFAST_SANDBOX) {
    define('PAYFAST_PROCESS_URL', 'https://sandbox.payfast.co.za/eng/process');
    define('PAYFAST_VALIDATE_URL', 'https://sandbox.payfast.co.za/eng/query/validate');
} else {
    define('PAYFAST_PROCESS_URL', 'https://www.payfast.co.za/eng/process');
    define('PAYFAST_VALIDATE_URL', 'https://www.payfast.co.za/eng/query/validate');
}

// Payment mode + mail mode
define('PAYMENT_MODE', $env['PAYMENT_MODE']);
define('MAIL_MODE', $env['MAIL_MODE']);

// SMTP Email
define('SMTP_HOST', $env['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_PORT', $env['SMTP_PORT'] ?? 587);
define('SMTP_USER', $env['SMTP_USER'] ?? '');
define('SMTP_PASS', $env['SMTP_PASS'] ?? '');
define('SMTP_FROM', $env['SMTP_FROM'] ?? '');
define('SMTP_FROM_NAME', $env['SMTP_FROM_NAME'] ?? 'ConsuTrade');

// ============================================================
// MAINTENANCE MODE CHECK
// ============================================================

function getRealClientIp(): ?string
{
    if (isset($_SERVER['HTTP_X_ORIGINAL_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_ORIGINAL_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    }

    if ($ip && strpos($ip, ',') !== false) {
        $ips = explode(',', $ip);
        $ip = trim($ips[0]);
    }

    if ($ip && strpos($ip, ':') !== false) {
        $parts = explode(':', $ip);
        if (strpos($parts[0], '.') !== false && count($parts) === 2) {
            $ip = $parts[0];
        }
    }

    return $ip;
}

function isMaintenanceAllowed(): bool
{
    global $env;

    if (empty($GLOBALS['env']['MAINTENANCE_ALLOWED_IPS'])) {
        return true;
    }

    $clientIp = getRealClientIp();
    $allowedIps = array_map('trim', explode(',', $GLOBALS['env']['MAINTENANCE_ALLOWED_IPS']));

    return in_array($clientIp, $allowedIps);
}

function checkMaintenanceMode(): void
{
    global $baseUrl;

    if (!isMaintenanceAllowed()) {
        header('Location: ' . $baseUrl . 'maintenance.php');
        exit;
    }
}

$GLOBALS['env'] = $env;
