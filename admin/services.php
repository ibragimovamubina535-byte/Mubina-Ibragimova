<?php
/**
 * Oliy Ta'lim Admin - Elektron xizmatlar CRUD
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

Auth::requireAdmin();

$pdo = Database::getInstance()->getConnection();
$repo = new ServiceRepository($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'CSRF tekshiruvi muvaffaqiyatsiz tugadi.');
        header('Location: ' . url('admin/services.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $repo->create($_POST);
            setFlash('success', 'Yangi elektron xizmat qo‘shildi.');
        } elseif ($action === 'toggle') {
            $repo->toggleActive((int) ($_POST['id'] ?? 0));
            setFlash('success', 'Xizmat holati o‘zgartirildi.');
        } elseif ($action === 'delete') {
            $repo->delete((int) ($_POST['id'] ?? 0));
            setFlash('success', 'Xizmat o‘chirildi.');
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: ' . url('admin/services.php'));
    exit;
}

$services = $repo->getAllWithCounts();
renderAdminHeader('Elektron xizmatlar', 'services');
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-plus-circle"></i> Yangi elektron xizmat qo‘shish</h2>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label>Xizmat nomi *</label>
                <input type="text" name="title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Kategoriya</label>
                <select name="category" class="form-control">
                    <option value="Hujjatlar">Hujjatlar</option>
                    <option value="Ta'lim">Ta'lim</option>
                    <option value="Moliya">Moliya</option>
                    <option value="Kutubxona">Kutubxona</option>
                    <option value="Murojaat">Murojaat</option>
                </select>
            </div>
            <div class="form-group">
                <label>Ikonka (FontAwesome klass)</label>
                <input type="text" name="icon" class="form-control" value="fa-file-lines">
            </div>
            <div class="form-group">
                <label>Bajarilish muddati</label>
                <input type="text" name="processing_time" class="form-control" value="1 ish kuni">
            </div>
            <div class="form-group">
                <label>To‘lov holati</label>
                <input type="text" name="fee_info" class="form-control" value="Bepul">
            </div>
            <div class="form-group">
                <label>Tartib raqami</label>
                <input type="number" name="sort_order" class="form-control" value="10">
            </div>
        </div>
        <div class="form-group">
            <label>Qisqa tavsif *</label>
            <input type="text" name="short_desc" class="form-control" maxlength="280" required>
        </div>
        <div class="form-group">
            <label>To‘liq tavsif</label>
            <textarea name="full_desc" rows="2" class="form-control"></textarea>
        </div>
        <div class="form-group">
            <label>Kerakli hujjatlar (har bir qatorda bittadan)</label>
            <textarea name="required_docs" rows="2" class="form-control"></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Xizmat qo‘shish</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-cubes"></i> Mavjud xizmatlar (<?= count($services) ?>)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tartib</th>
                    <th>Nomi</th>
                    <th>Kategoriya</th>
                    <th>Muddat / To‘lov</th>
                    <th>Murojaatlar</th>
                    <th>Holat</th>
                    <th>Amallar</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $svc): ?>
                    <tr>
                        <td><?= (int) $svc['sort_order'] ?></td>
                        <td>
                            <i class="fa-solid <?= e($svc['icon']) ?>" style="color:#1679b9;margin-right:6px;"></i>
                            <strong><?= e($svc['title']) ?></strong>
                        </td>
                        <td><?= e($svc['category']) ?></td>
                        <td><?= e($svc['processing_time']) ?> • <?= e($svc['fee_info']) ?></td>
                        <td><strong><?= (int) $svc['request_count'] ?></strong> ta</td>
                        <td>
                            <span class="badge" style="<?= $svc['is_active'] ? 'background:#dcfce7;color:#15803d;' : 'background:#fee2e2;color:#b91c1c;' ?>">
                                <?= $svc['is_active'] ? 'Faol' : 'O‘chirilgan' ?>
                            </span>
                        </td>
                        <td class="actions-cell">
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $svc['id'] ?>">
                                <button type="submit" class="btn btn-outline btn-sm">
                                    <?= $svc['is_active'] ? 'Faolsizlantirish' : 'Faollashtirish' ?>
                                </button>
                            </form>
                            <form method="post" onsubmit="return confirm('Xizmatni o‘chirmoqchimisiz?');">
                                <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $svc['id'] ?>">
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
