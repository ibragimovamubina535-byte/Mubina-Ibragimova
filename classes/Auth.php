<?php
/**
 * Oliy Ta'lim Portal - Admin autentifikatsiya va sessiya boshqaruvi
 */

class Auth
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function check(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public static function requireAdmin(): void
    {
        if (!self::check()) {
            header('Location: ' . url('admin/login.php'));
            exit;
        }
    }

    public static function requireAdminApi(): void
    {
        if (!self::check()) {
            Security::jsonResponse([
                'success' => false,
                'message' => 'Avtorizatsiya talab qilinadi. Iltimos, admin panelga kiring.',
            ], 401);
        }
    }

    public function login(string $username, string $password): bool
    {
        $stmt = $this->pdo->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([trim($username)]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['full_name'];
            return true;
        }

        return false;
    }

    public function changePassword(int $adminId, string $currentPassword, string $newPassword): bool
    {
        if (Security::safeStrLen($newPassword) < ADMIN_PASSWORD_MIN_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Yangi parol kamida %d ta belgidan iborat bo‘lishi kerak.', ADMIN_PASSWORD_MIN_LENGTH)
            );
        }

        $stmt = $this->pdo->prepare('SELECT password_hash FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$adminId]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            return false;
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $this->pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, $adminId]);
        return true;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}
