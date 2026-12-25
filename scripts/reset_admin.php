<?php
/**
 * Oliy Ta'lim Portal - Faqat CLI orqali admin parolini yaratish/yangilash skripti
 *
 * Ishlatish:
 *   C:\xampp\php\php.exe scripts/reset_admin.php admin "KuchliParol!2026"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Bu skript faqat buyruq qatori (CLI) orqali ishga tushiriladi.');
}

require_once __DIR__ . '/../config/database.php';

$username = trim((string) ($argv[1] ?? ''));
$password = (string) ($argv[2] ?? '');

if ($username === '' || $password === '') {
    fwrite(STDERR, "Foydalanish: php scripts/reset_admin.php <username> <password>\n");
    exit(1);
}

if (Security::safeStrLen($password) < ADMIN_PASSWORD_MIN_LENGTH) {
    fwrite(STDERR, sprintf("Xatolik: parol kamida %d ta belgidan iborat bo‘lishi kerak.\n", ADMIN_PASSWORD_MIN_LENGTH));
    exit(1);
}

$pdo = Database::getInstance()->getConnection();
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$existing = $stmt->fetch();

if ($existing) {
    $upd = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
    $upd->execute([$hash, $existing['id']]);
    echo "Admin '{$username}' paroli muvaffaqiyatli yangilandi.\n";
} else {
    $ins = $pdo->prepare('INSERT INTO admins (username, full_name, password_hash) VALUES (?, ?, ?)');
    $ins->execute([$username, 'Portal Administratori', $hash]);
    echo "Yangi admin '{$username}' muvaffaqiyatli yaratildi.\n";
}

if (is_file(INITIAL_ADMIN_SECRET_FILE)) {
    @unlink(INITIAL_ADMIN_SECRET_FILE);
    echo "Vaqtinchalik boshlang‘ich parol fayli o‘chirildi.\n";
}
