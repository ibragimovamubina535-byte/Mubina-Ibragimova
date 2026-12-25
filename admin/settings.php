<?php
/**
 * Oliy Ta'lim Admin - Portal sozlamalari va admin parolini o'zgartirish
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

Auth::requireAdmin();

$pdo = Database::getInstance()->getConnection();
$repo = new ContentRepository($pdo);
$auth = new Auth($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::verifyCsrf((string) ($_POST['csrf_token'] ?? ''))) {
        setFlash('error', 'CSRF tekshiruvi muvaffaqiyatsiz tugadi.');
        header('Location: ' . url('admin/settings.php'));
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_settings') {
            $repo->updateSettings([
                'site_title'    => $_POST['site_title'] ?? "Oliy Ta'lim",
                'site_subtitle' => $_POST['site_subtitle'] ?? 'Elektron xizmatlar portali',
                'hero_badge'    => $_POST['hero_badge'] ?? '',
                'hero_title'    => $_POST['hero_title'] ?? '',
                'hero_desc'     => $_POST['hero_desc'] ?? '',
                'address'       => $_POST['address'] ?? '',
                'phone_primary' => $_POST['phone_primary'] ?? '',
                'email'         => $_POST['email'] ?? '',
                'work_hours'    => $_POST['work_hours'] ?? '',
                'weekend_note'  => $_POST['weekend_note'] ?? '',
                'footer_copy'   => $_POST['footer_copy'] ?? '',
            ]);
            setFlash('success', 'Sayt sozlamalari saqlandi.');
        } elseif ($action === 'change_password') {
            $ok = $auth->changePassword(
                (int) $_SESSION['admin_id'],
                (string) ($_POST['current_password'] ?? ''),
                (string) ($_POST['new_password'] ?? '')
            );
            if ($ok) {
                if (is_file(INITIAL_ADMIN_SECRET_FILE)) {
                    @unlink(INITIAL_ADMIN_SECRET_FILE);
                }
                setFlash('success', 'Administrator paroli muvaffaqiyatli o‘zgartirildi.');
            } else {
                setFlash('error', 'Joriy parol noto‘g‘ri.');
            }
        }
    } catch (Throwable $e) {
        setFlash('error', $e->getMessage());
    }
    header('Location: ' . url('admin/settings.php'));
    exit;
}

$settings = $repo->getSettings();
renderAdminHeader('Sozlamalar', 'settings');
?>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-sliders"></i> Asosiy sayt sozlamalari</h2>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="save_settings">
        <div class="form-grid">
            <div class="form-group">
                <label>Sayt nomi</label>
                <input type="text" name="site_title" value="<?= e($settings['site_title'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Qo‘shimcha nom</label>
                <input type="text" name="site_subtitle" value="<?= e($settings['site_subtitle'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Hero yorliq</label>
                <input type="text" name="hero_badge" value="<?= e($settings['hero_badge'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Hero sarlavha</label>
                <input type="text" name="hero_title" value="<?= e($settings['hero_title'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Telefon</label>
                <input type="text" name="phone_primary" value="<?= e($settings['phone_primary'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= e($settings['email'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Manzil</label>
                <input type="text" name="address" value="<?= e($settings['address'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Ish vaqti</label>
                <input type="text" name="work_hours" value="<?= e($settings['work_hours'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Dam olish kunlari</label>
                <input type="text" name="weekend_note" value="<?= e($settings['weekend_note'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-group">
                <label>Footer yozuvi</label>
                <input type="text" name="footer_copy" value="<?= e($settings['footer_copy'] ?? '') ?>" class="form-control">
            </div>
        </div>
        <div class="form-group">
            <label>Hero tavsif</label>
            <textarea name="hero_desc" rows="2" class="form-control"><?= e($settings['hero_desc'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Saqlash</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2><i class="fa-solid fa-key"></i> Administrator parolini o‘zgartirish</h2>
    </div>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
        <input type="hidden" name="action" value="change_password">
        <div class="form-grid">
            <div class="form-group">
                <label>Joriy parol</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Yangi parol (kamida <?= ADMIN_PASSWORD_MIN_LENGTH ?> ta belgi)</label>
                <input type="password" name="new_password" class="form-control" minlength="<?= ADMIN_PASSWORD_MIN_LENGTH ?>" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-lock"></i> Parolni yangilash</button>
    </form>
</div>

<?php renderAdminFooter(); ?>
