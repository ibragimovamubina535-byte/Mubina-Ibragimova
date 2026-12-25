<?php
/**
 * Oliy Ta'lim Portal - Dars jadvali, elektron kutubxona va akademik natijalar uchun read-only JSON API
 */

require_once __DIR__ . '/../config/database.php';

$type = trim((string) ($_GET['type'] ?? 'schedules'));
$pdo = Database::getInstance()->getConnection();
$repo = new ContentRepository($pdo);

try {
    if ($type === 'schedules') {
        $group = trim((string) ($_GET['group'] ?? ''));
        Security::jsonResponse([
            'success' => true,
            'items'   => $repo->getSchedules($group !== '' ? $group : null),
        ]);
    }

    if ($type === 'books') {
        $q = trim((string) ($_GET['q'] ?? ''));
        $cat = trim((string) ($_GET['category'] ?? ''));
        Security::jsonResponse([
            'success' => true,
            'items'   => $repo->getBooks($q !== '' ? $q : null, $cat !== '' ? $cat : null),
        ]);
    }

    if ($type === 'results') {
        $q = trim((string) ($_GET['q'] ?? ''));
        Security::jsonResponse([
            'success' => true,
            'items'   => $repo->getAcademicResults($q !== '' ? $q : null),
        ]);
    }

    Security::jsonResponse([
        'success' => false,
        'message' => 'Noto‘g‘ri type parametri.',
    ], 400);
} catch (Throwable $e) {
    Security::jsonResponse([
        'success' => false,
        'message' => 'Ma’lumotlarni olishda xatolik yuz berdi.',
    ], 500);
}
