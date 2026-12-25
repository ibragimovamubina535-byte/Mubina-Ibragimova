<?php
/**
 * Oliy Ta'lim Admin - Boshqaruv paneli (Dashboard)
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

Auth::requireAdmin();

$pdo = Database::getInstance()->getConnection();
$reqRepo = new ServiceRequest($pdo);
$serviceRepo = new ServiceRepository($pdo);
$contentRepo = new ContentRepository($pdo);

$totalRequests = $reqRepo->countAll();
$newRequests   = $reqRepo->countByStatus('yangi');
$totalServices = $serviceRepo->countActive();
$totalNews     = $contentRepo->countNews();
$totalBooks    = $contentRepo->countBooks();
$recent        = $reqRepo->getRecent(8);

renderAdminHeader('Boshqaruv paneli', 'dashboard');
?>

<div class="stats-grid">
    <div class="stat-box">
        <div class="stat-box-icon" style="background:#e0f2fe;color:#0284c7;">
            <i class="fa-solid fa-file-signature"></i>
        </div>
        <div>
            <h3><?= $totalRequests ?></h3>
            <p>Jami murojaatlar (<?= $newRequests ?> ta yangi)</p>
        </div>
    </div>
    <div class="stat-box">
        <div class="stat-box-icon" style="background:#dcfce7;color:#15803d;">
            <i class="fa-solid fa-cubes"></i>
        </div>
        <div>
            <h3><?= $totalServices ?></h3>
            <p>Faol elektron xizmatlar</p>
        </div>
    </div>
    <div class="stat-box">
        <div class="stat-box-icon" style="background:#fef3c7;color:#d97706;">
            <i class="fa-solid fa-newspaper"></i>
        </div>
        <div>
            <h3><?= $totalNews ?></h3>
            <p>Yangilik va e'lonlar</p>
        </div>
    </div>
    <div class="stat-box">
        <div class="stat-box-icon" style="background:#ede9fe;color:#7c3aed;">
            <i class="fa-solid fa-book-open-reader"></i>
        </div>
        <div>
            <h3><?= $totalBooks ?></h3>
            <p>Elektron kutubxona kitoblari</p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-clock-rotate-left"></i> So‘nggi kelib tushgan murojaatlar</h2>
        <a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-primary btn-sm">Barchasini ko‘rish</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Raqam</th>
                    <th>F.I.Sh.</th>
                    <th>Telefon</th>
                    <th>Xizmat</th>
                    <th>Holat</th>
                    <th>Sana</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent)): ?>
                    <tr><td colspan="6" style="text-align:center;color:#64748b;padding:24px;">Hozircha murojaatlar mavjud emas.</td></tr>
                <?php else: ?>
                    <?php foreach ($recent as $row): ?>
                        <?php $meta = requestStatusMeta((string) $row['status']); ?>
                        <tr>
                            <td><strong><?= e($row['reference_code']) ?></strong></td>
                            <td><?= e($row['full_name']) ?></td>
                            <td><?= e($row['phone']) ?></td>
                            <td><?= e($row['display_service']) ?></td>
                            <td>
                                <span class="badge" style="color:<?= e($meta['color']) ?>;background:<?= e($meta['bg']) ?>;">
                                    <?= e($meta['label']) ?>
                                </span>
                            </td>
                            <td><?= e(date('d.m.Y H:i', strtotime((string) $row['created_at']))) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php renderAdminFooter(); ?>
