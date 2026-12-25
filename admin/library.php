<?php
/**
 * Oliy Ta'lim Admin - Elektron kutubxona boshqaruvi
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

Auth::requireAdmin();

$pdo = Database::getInstance()->getConnection();
$repo = new ContentRepository($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'CSRF tekshiruvi muvaffaqiyatsiz tugadi.');
        header('Location: ' . url('admin/library.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $repo->createBook($_POST);
            setFlash('success', 'Kitob elektron kutubxonaga qo‘shildi.');
        } elseif ($action === 'delete') {
            $repo->deleteBook((int) ($_POST['id'] ?? 0));
            setFlash('success', 'Kitob o‘chirildi.');
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: ' . url('admin/library.php'));
    exit;
}

$books = $repo->getBooks();
renderAdminHeader('Elektron kutubxona', 'library');
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-plus-circle"></i> Yangi kitob qo‘shish</h2>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label>Kitob nomi *</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Muallif *</label>
                <input type="text" name="author" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Kategoriya</label>
                <input type="text" name="category" class="form-control" value="Dasturlash">
            </div>
            <div class="form-group">
                <label>Nashr yili</label>
                <input type="number" name="pub_year" class="form-control" value="<?= (int) date('Y') ?>">
            </div>
            <div class="form-group">
                <label>Betlar soni</label>
                <input type="number" name="pages" class="form-control" value="200">
            </div>
            <div class="form-group">
                <label>Format</label>
                <input type="text" name="file_format" class="form-control" value="PDF">
            </div>
        </div>
        <div class="form-group">
            <label>Qisqa tavsif</label>
            <textarea name="description" rows="2" class="form-control"></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Kutubxonaga qo‘shish</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-book-open-reader"></i> Kitoblar katalogi (<?= count($books) ?>)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kitob</th>
                    <th>Muallif</th>
                    <th>Kategoriya</th>
                    <th>Yil / Bet</th>
                    <th>Format</th>
                    <th>Amal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($books as $b): ?>
                    <tr>
                        <td><strong><?= e($b['title']) ?></strong></td>
                        <td><?= e($b['author']) ?></td>
                        <td><?= e($b['category']) ?></td>
                        <td><?= (int) $b['pub_year'] ?> / <?= (int) $b['pages'] ?> bet</td>
                        <td><span class="badge" style="background:#fdf5e1;color:#926711;"><?= e($b['file_format']) ?></span></td>
                        <td>
                            <form method="post" onsubmit="return confirm('O‘chirmoqchimisiz?');">
                                <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderAdminFooter(); ?>
