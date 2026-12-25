<?php
/**
 * Oliy Ta'lim Admin - Elektron xizmat murojaatlari CRUD boshqaruvi
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

Auth::requireAdmin();

$pdo = Database::getInstance()->getConnection();
$reqRepo = new ServiceRequest($pdo);
$serviceRepo = new ServiceRepository($pdo);
$services = $serviceRepo->getAllWithCounts();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!Security::verifyCsrf($csrf)) {
        setFlash('error', 'Xavfsizlik (CSRF) tekshiruvi muvaffaqiyatsiz tugadi.');
        header('Location: ' . url('admin/requests.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'update_status') {
            $id = (int) ($_POST['id'] ?? 0);
            $status = (string) ($_POST['status'] ?? 'yangi');
            $note = (string) ($_POST['admin_note'] ?? '');
            $updated = $reqRepo->updateStatus($id, $status, $note);
            setFlash($updated ? 'success' : 'error', $updated ? 'Murojaat holati yangilandi.' : 'Murojaat topilmadi.');
        } elseif ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            $deleted = $reqRepo->delete($id);
            setFlash($deleted ? 'success' : 'error', $deleted ? 'Murojaat o‘chirildi.' : 'Murojaat topilmadi.');
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }

    header('Location: ' . url('admin/requests.php'));
    exit;
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$serviceFilter = (int) ($_GET['service_id'] ?? 0);
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$data = $reqRepo->paginate([
    'status'     => $statusFilter,
    'service_id' => $serviceFilter,
    'q'          => $q,
], $page, 12);

renderAdminHeader('Murojaatlar boshqaruvi', 'requests');
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-filter"></i> Murojaatlar (Jami: <?= (int) $data['total'] ?>)</h2>
    </div>

    <form method="get" class="filter-bar">
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Kod, F.I.Sh., telefon...">
        <select name="status" class="form-control">
            <option value="">Barcha holatlar</option>
            <?php foreach (ServiceRequest::STATUSES as $st): ?>
                <?php $m = requestStatusMeta($st); ?>
                <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($m['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="service_id" class="form-control">
            <option value="0">Barcha xizmatlar</option>
            <?php foreach ($services as $svc): ?>
                <option value="<?= (int) $svc['id'] ?>" <?= $serviceFilter === (int) $svc['id'] ? 'selected' : '' ?>>
                    <?= e($svc['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-magnifying-glass"></i> Filtrlash</button>
        <a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-outline btn-sm">Tozalash</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Raqam</th>
                    <th>F.I.Sh. / Guruh</th>
                    <th>Telefon</th>
                    <th>Xizmat</th>
                    <th>Izoh / Holat yangilash</th>
                    <th>Amallar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($data['items'])): ?>
                    <tr><td colspan="6" style="text-align:center;color:#64748b;padding:28px;">Murojaatlar topilmadi.</td></tr>
                <?php else: ?>
                    <?php foreach ($data['items'] as $row): ?>
                        <?php $meta = requestStatusMeta((string) $row['status']); ?>
                        <tr>
                            <td>
                                <strong><?= e($row['reference_code']) ?></strong><br>
                                <small style="color:#64748b;"><?= e(date('d.m.Y H:i', strtotime((string) $row['created_at']))) ?></small>
                            </td>
                            <td>
                                <strong><?= e($row['full_name']) ?></strong>
                                <?php if (!empty($row['group_name'])): ?>
                                    <br><small style="color:#64748b;">Guruh: <?= e($row['group_name']) ?></small>
                                <?php endif; ?>
                                <?php if (!empty($row['student_id'])): ?>
                                    <br><small style="color:#64748b;">ID: <?= e($row['student_id']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['phone']) ?></td>
                            <td>
                                <strong><?= e($row['display_service']) ?></strong>
                                <?php if (!empty($row['message'])): ?>
                                    <br><small style="color:#475569;"><?= e(Security::safeSubstr((string) $row['message'], 0, 90)) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" style="display:flex;flex-direction:column;gap:6px;min-width:210px;">
                                    <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <select name="status" class="form-control" style="padding:5px 8px;font-size:12.5px;">
                                        <?php foreach (ServiceRequest::STATUSES as $st): ?>
                                            <?php $sm = requestStatusMeta($st); ?>
                                            <option value="<?= e($st) ?>" <?= $row['status'] === $st ? 'selected' : '' ?>>
                                                <?= e($sm['label']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="admin_note" value="<?= e($row['admin_note'] ?? '') ?>" placeholder="Admin izohi..." class="form-control" style="padding:5px 8px;font-size:12.5px;">
                                    <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-start;">Saqlash</button>
                                </form>
                            </td>
                            <td>
                                <form method="post" onsubmit="return confirm('Haqiqatan ham o‘chirmoqchimisiz?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($data['total_pages'] > 1): ?>
        <div class="pagination">
            <?php for ($p = 1; $p <= $data['total_pages']; $p++): ?>
                <?php
                $qs = http_build_query([
                    'page'       => $p,
                    'status'     => $statusFilter,
                    'service_id' => $serviceFilter,
                    'q'          => $q,
                ]);
                ?>
                <a href="<?= e(url('admin/requests.php?' . $qs)) ?>"
                   class="btn btn-sm <?= $p === $data['page'] ? 'btn-primary' : 'btn-outline' ?>">
                    <?= $p ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php renderAdminFooter(); ?>
