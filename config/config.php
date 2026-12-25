<?php
/**
 * Oliy Ta'lim - Elektron Xizmatlar Portali
 * Asosiy konfiguratsiya fayli (XAMPP uchun moslashtirilgan)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path'     => '/',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Tashkent');

// Ma'lumotlar bazasi sozlamalari (XAMPP standart sozlamalari)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'oliy_talim_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Loyiha ildiz papkasi
define('ROOT_PATH', dirname(__DIR__));

// Dinamik BASE_URL aniqlash (masalan: /oliy_talim_portal yoki /)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$projectFolder = basename(ROOT_PATH);
$baseUrl = '';
if ($scriptName !== '' && ($pos = strpos($scriptName, '/' . $projectFolder . '/')) !== false) {
    $baseUrl = substr($scriptName, 0, $pos + strlen($projectFolder) + 1);
} elseif (strpos($scriptName, '/admin/') !== false) {
    $baseUrl = substr($scriptName, 0, strpos($scriptName, '/admin/'));
} elseif (strpos($scriptName, '/api/') !== false) {
    $baseUrl = substr($scriptName, 0, strpos($scriptName, '/api/'));
} else {
    $dir = rtrim(dirname($scriptName), '/');
    $baseUrl = ($dir === '' || $dir === '.') ? '' : $dir;
}
define('BASE_URL', rtrim($baseUrl, '/'));

define('SITE_NAME', "Oliy Ta'lim — Elektron xizmatlar portali");
define('ADMIN_PASSWORD_MIN_LENGTH', 10);
define('INITIAL_ADMIN_USER', (string) (getenv('PORTAL_ADMIN_USER') ?: 'admin'));
define('INITIAL_ADMIN_SECRET_FILE', ROOT_PATH . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . '.initial_admin_password');

// PHP OOP klasslar uchun autoloader
spl_autoload_register(static function (string $className): void {
    $safeName = basename(str_replace('\\', '/', $className));
    $file = ROOT_PATH . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . $safeName . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
