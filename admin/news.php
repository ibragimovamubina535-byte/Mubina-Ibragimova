<?php
/**
 * Oliy Ta'lim Admin - Yangiliklar va e'lonlar CRUD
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
        header('Location: ' . url('admin/news.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $repo->createNews($_POST);
            setFlash('success', 'Yangilik muvaffaqiyatli qo‘shildi.');
        } elseif ($action === 'toggle') {
            $repo->toggleNewsPublished((int) ($_POST['id'] ?? 0));
            setFlash('success', 'Yangilik holati o‘zgartirildi.');
        } elseif ($action === 'delete') {
            $repo->deleteNews((int) ($_POST['id'] ?? 0));
            setFlash('success', 'Yangilik o‘chirildi.');
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: ' . url('admin/news.php'));
    exit;
}

$newsList = $repo->getAllNews();
renderAdminHeader('Yangiliklar va e\'lonlar', 'news');
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-plus-circle"></i> Yangi e'lon qo‘shish</h2>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label>Sarlavha *</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Kategoriya</label>
                <select name="category" class="form-control">
                    <option value="TA'LIM">TA'LIM</option>
                    <option value="E'LON">E'LON</option>
                    <option value="KUTUBXONA">KUTUBXONA</option>
                    <option value="MOLIYA">MOLIYA</option>
                    <option value="TADBIR">TADBIR</option>
                </select>
            </div>
            <div class="form-group">
                <label>Sana</label>
                <input type="date" name="published_at" class="form-control" value="<?= e(date('Y-m-d')) ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Qisqa mazmun</label>
            <textarea name="excerpt" rows="2" class="form-control"></textarea>
        </div>
        <div class="form-group">
            <label>To‘liq matn *</label>
            <textarea name="content" rows="4" class="form-control" required></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-paper-plane"></i> Chop etish</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-newspaper"></i> Barcha yangiliklar (<?= count($newsList) ?>)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Sarlavha</th>
                    <th>Kategoriya</th>
                    <th>Sana</th>
                    <th>Holat</th>
                    <th>Amallar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($newsList as $item): ?>
                    <tr>
                        <td><strong><?= e($item['title']) ?></strong></td>
                        <td><span class="badge" style="background:#e0f2fe;color:#103b73;"><?= e($item['category']) ?></span></td>
                        <td><?= e(date('d.m.Y', strtotime((string) $item['published_at']))) ?></td>
                        <td>
                            <span class="badge" style="<?= $item['is_published'] ? 'background:#dcfce7;color:#15803d;' : 'background:#f1f5f9;color:#475569;' ?>">
                                <?= $item['is_published'] ? 'Chop etilgan' : 'Qoralama' ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm">
                                    <?= $item['is_published'] ? 'Qoralamaga' : 'Chop etish' ?>
                                </button>
                            </form>
                            <form method="post" onsubmit="return confirm('O‘chirmoqchimisiz?');">
                                <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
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
