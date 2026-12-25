<?php
/**
 * Oliy Ta'lim Admin Panel - Umumiy Layout
 */

function renderAdminHeader(string $pageTitle, string $activeNav = 'dashboard'): void
{
    $adminName = $_SESSION['admin_name'] ?? 'Administrator';
    $navItems = [
        'dashboard' => ['url' => url('admin/index.php'), 'icon' => 'fa-gauge-high', 'label' => 'Boshqaruv paneli'],
        'requests'  => ['url' => url('admin/requests.php'), 'icon' => 'fa-file-signature', 'label' => 'Murojaatlar'],
        'services'  => ['url' => url('admin/services.php'), 'icon' => 'fa-cubes', 'label' => 'Elektron xizmatlar'],
        'news'      => ['url' => url('admin/news.php'), 'icon' => 'fa-newspaper', 'label' => 'Yangiliklar'],
        'schedules' => ['url' => url('admin/schedules.php'), 'icon' => 'fa-calendar-days', 'label' => 'Dars jadvali'],
        'library'   => ['url' => url('admin/library.php'), 'icon' => 'fa-book-open-reader', 'label' => 'Kutubxona'],
        'settings'  => ['url' => url('admin/settings.php'), 'icon' => 'fa-gear', 'label' => 'Sozlamalar'],
    ];
    $flash = getFlash();
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Oliy Ta'lim Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --blue: #103b73;
            --blue-mid: #1679b9;
            --blue-dark: #0b2345;
            --gold: #d8ad55;
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #1e293b;
            --muted: #64748b;
            --border: #e2e8f0;
            --radius: 14px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; display: flex; }
        a { text-decoration: none; color: inherit; }
        button, input, select, textarea { font-family: inherit; }

        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #0b2345 0%, #103b73 100%);
            color: #fff;
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 10px 22px;
            border-bottom: 1px solid rgba(255,255,255,0.12);
            margin-bottom: 20px;
        }
        .brand-icon {
            width: 42px; height: 42px; border-radius: 12px;
            background: linear-gradient(135deg, #d8ad55, #b88b32);
            display: flex; align-items: center; justify-content: center;
            color: #0b2345; font-size: 18px;
        }
        .brand strong { display: block; font-size: 15px; letter-spacing: 0.3px; }
        .brand span { font-size: 11px; color: #cbd5e1; }

        .nav-list { list-style: none; display: flex; flex-direction: column; gap: 6px; flex: 1; }
        .nav-list a {
            display: flex; align-items: center; gap: 12px;
            padding: 11px 14px; border-radius: 10px;
            font-size: 14px; font-weight: 500; color: #dbeafe;
            transition: 0.2s ease;
        }
        .nav-list a:hover { background: rgba(255,255,255,0.1); color: #fff; }
        .nav-list a.active { background: var(--gold); color: #0b2345; font-weight: 700; }

        .sidebar-footer {
            margin-top: 20px; padding-top: 16px;
            border-top: 1px solid rgba(255,255,255,0.12);
            display: flex; flex-direction: column; gap: 8px;
        }
        .sidebar-footer a {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: 10px;
            font-size: 13px; color: #e2e8f0;
            background: rgba(255,255,255,0.06);
        }
        .sidebar-footer a:hover { background: rgba(255,255,255,0.14); }

        .main-wrap { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar {
            background: var(--card); border-bottom: 1px solid var(--border);
            padding: 16px 28px; display: flex; align-items: center; justify-content: space-between; gap: 16px;
        }
        .topbar h1 { font-size: 20px; color: var(--blue-dark); }
        .admin-user { display: flex; align-items: center; gap: 10px; font-size: 14px; color: var(--muted); }
        .admin-avatar {
            width: 36px; height: 36px; border-radius: 50%;
            background: #e0f2fe; color: var(--blue);
            display: flex; align-items: center; justify-content: center; font-weight: 700;
        }

        .content { padding: 26px 28px; flex: 1; }
        .alert { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 18px; margin-bottom: 24px; }
        .stat-box {
            background: var(--card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 20px;
            display: flex; align-items: center; gap: 16px;
        }
        .stat-box-icon {
            width: 48px; height: 48px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; font-size: 20px;
        }
        .stat-box h3 { font-size: 26px; font-weight: 800; color: var(--blue-dark); line-height: 1.1; }
        .stat-box p { font-size: 13px; color: var(--muted); margin-top: 2px; }

        .card {
            background: var(--card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 22px; margin-bottom: 22px;
        }
        .card-header {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; flex-wrap: wrap; margin-bottom: 18px;
        }
        .card-header h2 { font-size: 17px; color: var(--blue-dark); display: flex; align-items: center; gap: 8px; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 680px; }
        th, td { text-align: left; padding: 12px 13px; border-bottom: 1px solid var(--border); font-size: 13.5px; vertical-align: middle; }
        th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.3px; }
        tbody tr:hover { background: #f8fbff; }

        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }

        .btn {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 15px; border-radius: 9px; border: none;
            font-size: 13.5px; font-weight: 600; cursor: pointer; transition: 0.2s;
        }
        .btn-sm { padding: 6px 11px; font-size: 12.5px; border-radius: 8px; }
        .btn-primary { background: var(--blue); color: #fff; }
        .btn-primary:hover { background: var(--blue-mid); }
        .btn-outline { background: #fff; color: var(--text); border: 1px solid var(--border); }
        .btn-outline:hover { background: #f8fafc; }
        .btn-danger { background: #fee2e2; color: #b91c1c; }
        .btn-danger:hover { background: #fecaca; }

        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
        .form-group { margin-bottom: 14px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 5px; color: #334155; }
        .form-control {
            width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1;
            border-radius: 9px; font-size: 13.5px; background: #fff; color: var(--text);
        }
        .form-control:focus { outline: none; border-color: var(--blue-mid); }
        .filter-bar { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 16px; }
        .filter-bar .form-control { width: auto; min-width: 170px; }

        .pagination { display: flex; gap: 8px; align-items: center; justify-content: flex-end; margin-top: 16px; flex-wrap: wrap; }
        .actions-cell { display: flex; gap: 6px; flex-wrap: wrap; }

        @media (max-width: 860px) {
            body { flex-direction: column; }
            .sidebar { width: 100%; padding: 14px; }
            .nav-list { flex-direction: row; flex-wrap: wrap; }
            .content { padding: 16px; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon"><i class="fa-solid fa-graduation-cap"></i></div>
            <div>
                <strong>OLIY TA'LIM</strong>
                <span>Boshqaruv paneli</span>
            </div>
        </div>
        <ul class="nav-list">
            <?php foreach ($navItems as $key => $item): ?>
                <li>
                    <a href="<?= e($item['url']) ?>" class="<?= $activeNav === $key ? 'active' : '' ?>">
                        <i class="fa-solid <?= e($item['icon']) ?>"></i>
                        <span><?= e($item['label']) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
        <div class="sidebar-footer">
            <a href="<?= e(url('index.php')) ?>"><i class="fa-solid fa-arrow-up-right-from-square"></i> Saytni ko‘rish</a>
            <a href="<?= e(url('admin/logout.php')) ?>"><i class="fa-solid fa-right-from-bracket"></i> Chiqish</a>
        </div>
    </aside>
    <div class="main-wrap">
        <div class="topbar">
            <h1><?= e($pageTitle) ?></h1>
            <div class="admin-user">
                <div class="admin-avatar"><?= e(mb_strtoupper(mb_substr($adminName, 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
                <span><?= e($adminName) ?></span>
            </div>
        </div>
        <div class="content">
            <?php if ($flash): ?>
                <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>
<?php
}

function renderAdminFooter(): void
{
?>
        </div>
    </div>
</body>
</html>
<?php
}
