<?php
/**
 * Oliy Ta'lim Admin - Dars jadvali boshqaruvi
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
        header('Location: ' . url('admin/schedules.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $repo->createSchedule($_POST);
            setFlash('success', 'Dars jadvaliga mashg‘ulot qo‘shildi.');
        } elseif ($action === 'delete') {
            $repo->deleteSchedule((int) ($_POST['id'] ?? 0));
            setFlash('success', 'Mashg‘ulot o‘chirildi.');
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: ' . url('admin/schedules.php'));
    exit;
}

$schedules = $repo->getSchedules();
renderAdminHeader('Dars jadvali', 'schedules');
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-plus-circle"></i> Mashg‘ulot qo‘shish</h2>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="form-group">
                <label>Guruh *</label>
                <input type="text" name="group_name" class="form-control" placeholder="KI25-01" required>
            </div>
            <div class="form-group">
                <label>Hafta kuni</label>
                <select name="day_of_week" class="form-control">
                    <option value="Dushanba">Dushanba</option>
                    <option value="Seshanba">Seshanba</option>
                    <option value="Chorshanba">Chorshanba</option>
                    <option value="Payshanba">Payshanba</option>
                    <option value="Juma">Juma</option>
                    <option value="Shanba">Shanba</option>
                </select>
            </div>
            <div class="form-group">
                <label>Juftlik (1–6)</label>
                <input type="number" name="lesson_pair" min="1" max="6" value="1" class="form-control">
            </div>
            <div class="form-group">
                <label>Vaqti</label>
                <input type="text" name="time_range" value="08:30 – 09:50" class="form-control">
            </div>
            <div class="form-group">
                <label>Fan nomi *</label>
                <input type="text" name="subject_name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>O‘qituvchi</label>
                <input type="text" name="teacher_name" class="form-control">
            </div>
            <div class="form-group">
                <label>Auditoriya</label>
                <input type="text" name="room" class="form-control" placeholder="IT-Lab 1">
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Jadvalga qo‘shish</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-calendar-days"></i> Joriy dars jadvali (<?= count($schedules) ?> ta dars)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Guruh</th>
                    <th>Kun</th>
                    <th>Juftlik / Vaqt</th>
                    <th>Fan</th>
                    <th>O‘qituvchi</th>
                    <th>Xona</th>
                    <th>Amal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedules as $row): ?>
                    <tr>
                        <td><strong><?= e($row['group_name']) ?></strong></td>
                        <td><?= e($row['day_of_week']) ?></td>
                        <td><?= (int) $row['lesson_pair'] ?>-juftlik (<?= e($row['time_range']) ?>)</td>
                        <td><?= e($row['subject_name']) ?></td>
                        <td><?= e($row['teacher_name']) ?></td>
                        <td><?= e($row['room']) ?></td>
                        <td>
                            <form method="post" onsubmit="return confirm('O‘chirmoqchimisiz?');">
                                <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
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
