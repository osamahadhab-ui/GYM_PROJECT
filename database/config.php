<?php
// =====================================================
// database/config.php — Bootstrap included by every page
// DB connection + session + shared helpers + CSRF check
// =====================================================

// Connection settings (environment variables override the XAMPP defaults)
$db_host = getenv('GYM_DB_HOST') ?: 'localhost';
$db_port = (int) (getenv('GYM_DB_PORT') ?: 3306);
$db_user = getenv('GYM_DB_USER') ?: 'root';
$db_pass = getenv('GYM_DB_PASS') ?: '';
$db_name = getenv('GYM_DB_NAME') ?: 'gym_db';

date_default_timezone_set('Asia/Baghdad');

// Arabic / English interface (?lang=en / ?lang=ar). Must run before any output.
require_once __DIR__ . '/../includes/lang.php';
current_lang();

// Errors go to the server log, never to the browser (they can reveal file paths and SQL)
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Last line of defence: any uncaught exception (e.g. a database error) is logged
// and the visitor sees a short generic message instead of a stack trace.
set_exception_handler(function (Throwable $ex): void {
    error_log('[GYM_PROJECT] ' . $ex);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo __('حدث خطأ غير متوقع. حاول مرة أخرى، وإذا تكررت المشكلة تواصل مع المدرب.');
});

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Throw exceptions on SQL errors instead of failing silently
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($db_host, $db_user, $db_pass, $db_name, $db_port);
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    exit(__('فشل الاتصال بقاعدة البيانات. تأكد من تشغيل MySQL ومن استيراد database/schema.sql'));
}
unset($db_host, $db_port, $db_user, $db_pass, $db_name);

// utf8mb4 = full Unicode (Arabic + emoji)
mysqli_set_charset($conn, 'utf8mb4');

require_once __DIR__ . '/../includes/functions.php';

// Every POST request in the project must carry a valid CSRF token
csrf_check();
