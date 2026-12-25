<?php
/**
 * Oliy Ta'lim Admin - Kirish sahifasi
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (Auth::check()) {
    header('Location: ' . url('admin/index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!Security::verifyCsrf($csrf)) {
        $error = 'Xavfsizlik tekshiruvi muvaffaqiyatsiz tugadi. Qayta urinib ko‘ring.';
    } else {
        $pdo = Database::getInstance()->getConnection();
        $auth = new Auth($pdo);
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        if ($auth->login($username, $password)) {
            header('Location: ' . url('admin/index.php'));
            exit;
        }
        $error = 'Foydalanuvchi nomi yoki parol noto‘g‘ri.';
    }
} else {
    // Baza va birinchi admin yaratilishini ta'minlaymiz
    Database::getInstance()->getConnection();
}

$hasInitialFile = is_file(INITIAL_ADMIN_SECRET_FILE);
?>
<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin kirish | Oliy Ta'lim</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 20px;
            background: linear-gradient(135deg, #0b2345 0%, #103b73 55%, #1679b9 100%);
        }
        .login-card {
            background: #fff; width: 100%; max-width: 420px;
            border-radius: 20px; padding: 36px 32px;
            box-shadow: 0 24px 60px rgba(0,0,0,0.28);
        }
        .login-logo { text-align: center; margin-bottom: 24px; }
        .login-icon {
            width: 58px; height: 58px; border-radius: 16px;
            background: linear-gradient(135deg, #103b73, #1679b9);
            color: #fff; display: inline-flex; align-items: center; justify-content: center;
            font-size: 24px; margin-bottom: 12px;
        }
        .login-logo h1 { font-size: 22px; color: #0b2345; }
        .login-logo p { font-size: 13.5px; color: #64748b; margin-top: 4px; }
        .error {
            background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;
            padding: 11px 14px; border-radius: 10px; font-size: 13.5px; margin-bottom: 16px;
        }
        .hint {
            background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe;
            padding: 11px 14px; border-radius: 10px; font-size: 12.5px; margin-bottom: 16px; line-height: 1.5;
        }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 6px; }
        input {
            width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1;
            border-radius: 10px; font-size: 14px; font-family: inherit;
        }
        input:focus { outline: none; border-color: #1679b9; box-shadow: 0 0 0 3px rgba(22,121,185,0.16); }
        button {
            width: 100%; padding: 12px; border: none; border-radius: 11px;
            background: linear-gradient(135deg, #103b73, #1679b9); color: #fff;
            font-size: 15px; font-weight: 700; cursor: pointer; font-family: inherit;
        }
        button:hover { opacity: 0.94; }
        .back { display: block; text-align: center; margin-top: 18px; font-size: 13.5px; color: #1679b9; text-decoration: none; font-weight: 600; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo">
            <div class="login-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <h1>Admin panelga kirish</h1>
            <p>Oliy Ta'lim — Elektron xizmatlar portali</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($hasInitialFile): ?>
            <div class="hint">
                <i class="fa-solid fa-circle-info"></i>
                Birinchi kirish paroli serverdagi <code>config/.initial_admin_password</code> faylida saqlangan. Kirgach, uni Sozlamalar bo‘limidan o‘zgartiring.
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(Security::csrfToken()) ?>">
            <div class="form-group">
                <label for="username">Foydalanuvchi nomi</label>
                <input type="text" id="username" name="username" required autocomplete="username">
            </div>
            <div class="form-group">
                <label for="password">Parol</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit"><i class="fa-solid fa-right-to-bracket"></i> Kirish</button>
        </form>
        <a href="<?= e(url('index.php')) ?>" class="back"><i class="fa-solid fa-arrow-left"></i> Asosiy portalga qaytish</a>
    </div>
</body>
</html>
