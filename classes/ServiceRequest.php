<?php
/**
 * Oliy Ta'lim Portal - Elektron xizmat murojaatlari uchun to'liq CRUD klassi (PHP OOP)
 *
 * Siyosat:
 * - Qat'iy O'zbekiston telefon formati (+998 XX XXX XX XX)
 * - service_id FOREIGN KEY -> services.id (server tomonida faolligi tekshiriladi)
 * - Bir xil telefon va xizmat bo'yicha bir vaqtda faqat 1 ta faol (yangi/jarayonda) murojaat qabul qilinadi
 *   (active_duplicate_key + UNIQUE indeks -> HTTP 409)
 * - Murojaat bajarilgach yoki rad etilgach, qayta murojaat yuborishga ruxsat beriladi
 */

class ServiceRequest
{
    public const STATUSES = ['yangi', 'jarayonda', 'bajarildi', 'rad_etildi'];
    public const ACTIVE_STATUSES = ['yangi', 'jarayonda'];
    public const MAX_ADMIN_NOTE_LENGTH = 1000;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Telefon raqamini qat'iy tekshirish va "+998 XX XXX XX XX" ko'rinishiga keltirish
     */
    public static function normalizePhone(string $rawPhone): string
    {
        $trimmed = trim($rawPhone);
        if ($trimmed === '' || !preg_match('/^\+?[\d\s().-]+$/', $trimmed)) {
            throw new InvalidArgumentException(
                'Telefon raqami noto‘g‘ri formatda. Faqat raqamlar kiriting (masalan: +998 90 123 45 67).'
            );
        }

        $digits = preg_replace('/\D+/', '', $trimmed);
        if (strlen($digits) === 9) {
            $digits = '998' . $digits;
        }

        if (strlen($digits) !== 12 || strpos($digits, '998') !== 0) {
            throw new InvalidArgumentException(
                'O‘zbekiston telefon raqamini to‘liq kiriting (masalan: +998 90 123 45 67).'
            );
        }

        return sprintf(
            '+998 %s %s %s %s',
            substr($digits, 3, 2),
            substr($digits, 5, 3),
            substr($digits, 8, 2),
            substr($digits, 10, 2)
        );
    }

    /**
     * Bir xil telefon + xizmat uchun faol duplikat kalitini hisoblash
     */
    public static function buildActiveDuplicateKey(string $normalizedPhone, int $serviceId, string $status): ?string
    {
        if (!in_array($status, self::ACTIVE_STATUSES, true)) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $normalizedPhone);
        return $digits . ':' . $serviceId;
    }

    public function generateReferenceCode(): string
    {
        do {
            $code = 'OT-' . date('Y') . '-' . str_pad((string) random_int(1000, 99999), 5, '0', STR_PAD_LEFT);
            $stmt = $this->pdo->prepare('SELECT id FROM service_requests WHERE reference_code = ? LIMIT 1');
            $stmt->execute([$code]);
        } while ($stmt->fetch());

        return $code;
    }

    /**
     * CREATE: Yangi murojaat yaratish
     */
    public function create(array $data, ?string $ipAddress = null): array
    {
        $clean = $this->validateInput($data);
        $status = $clean['status'] ?? 'yangi';
        $refCode = $this->generateReferenceCode();
        $activeKey = self::buildActiveDuplicateKey($clean['phone'], $clean['service_id'], $status);

        $this->pdo->beginTransaction();
        try {
            if ($activeKey !== null) {
                $dupStmt = $this->pdo->prepare(
                    'SELECT reference_code, status FROM service_requests WHERE active_duplicate_key = ? LIMIT 1 FOR UPDATE'
                );
                $dupStmt->execute([$activeKey]);
                $dup = $dupStmt->fetch();
                if ($dup) {
                    $this->pdo->rollBack();
                    throw new DuplicateRequestException(
                        sprintf(
                            'Bu telefon raqami bilan tanlangan xizmat bo‘yicha faol murojaat allaqachon mavjud (Raqam: %s). Javobni kuting yoki holatini tekshiring.',
                            $dup['reference_code']
                        ),
                        (string) $dup['reference_code']
                    );
                }
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO service_requests
                    (reference_code, full_name, student_id, group_name, phone, email, service_id, service_name, message, status, admin_note, active_duplicate_key, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $refCode,
                $clean['full_name'],
                $clean['student_id'],
                $clean['group_name'],
                $clean['phone'],
                $clean['email'],
                $clean['service_id'],
                $clean['service_name'],
                $clean['message'],
                $status,
                $clean['admin_note'] ?? '',
                $activeKey,
                $ipAddress ? Security::safeSubstr($ipAddress, 0, 45) : null,
            ]);

            $newId = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $this->findById($newId) ?? [];
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000' && strpos($e->getMessage(), 'uniq_active_phone_service') !== false) {
                $existing = $this->findByActiveKey($activeKey);
                $existingRef = $existing ? (string) $existing['reference_code'] : '';
                throw new DuplicateRequestException(
                    'Bu telefon raqami bilan tanlangan xizmat bo‘yicha faol murojaat allaqachon mavjud'
                    . ($existingRef !== '' ? " (Raqam: {$existingRef})." : '.'),
                    $existingRef,
                    409,
                    $e
                );
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * READ: ID bo'yicha olish
     */
    public function findById(int $id): ?array
    {
        $sql = 'SELECT r.*, COALESCE(s.title, r.service_name) AS display_service, s.icon AS service_icon
                FROM service_requests r
                LEFT JOIN services s ON s.id = r.service_id
                WHERE r.id = ?
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * READ (ommaviy tekshirish): reference_code bo'yicha cheklangan xavfsiz ma'lumot
     */
    public function trackByCode(string $code): ?array
    {
        $normalized = strtoupper(trim($code));
        if (!preg_match('/^OT-\d{4}-\d{4,6}$/', $normalized)) {
            return null;
        }

        $sql = 'SELECT r.reference_code,
                       r.full_name,
                       COALESCE(s.title, r.service_name) AS service_name,
                       r.status,
                       r.admin_note,
                       r.created_at,
                       r.updated_at
                FROM service_requests r
                LEFT JOIN services s ON s.id = r.service_id
                WHERE r.reference_code = ?
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$normalized]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        // Maxfiylik: ismning bir qismini yashirish (masalan: "Ali*** Val***")
        $row['masked_name'] = self::maskName((string) $row['full_name']);
        unset($row['full_name']);
        return $row;
    }

    private static function maskName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $masked = [];
        foreach ($parts as $part) {
            $len = Security::safeStrLen($part);
            if ($len <= 2) {
                $masked[] = $part;
            } else {
                $masked[] = Security::safeSubstr($part, 0, 2) . str_repeat('*', min(4, $len - 2));
            }
        }
        return implode(' ', $masked);
    }

    private function findByActiveKey(?string $activeKey): ?array
    {
        if ($activeKey === null) {
            return null;
        }
        $stmt = $this->pdo->prepare(
            'SELECT reference_code FROM service_requests WHERE active_duplicate_key = ? LIMIT 1'
        );
        $stmt->execute([$activeKey]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * READ: Sahifalangan va filtrlangan ro'yxat
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }

        $serviceId = (int) ($filters['service_id'] ?? 0);
        if ($serviceId > 0) {
            $where[] = 'r.service_id = ?';
            $params[] = $serviceId;
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(r.reference_code LIKE ? OR r.full_name LIKE ? OR r.phone LIKE ? OR r.group_name LIKE ? OR r.service_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM service_requests r {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $sql = "SELECT r.*, COALESCE(s.title, r.service_name) AS display_service
                FROM service_requests r
                LEFT JOIN services s ON s.id = r.service_id
                {$whereSql}
                ORDER BY r.id DESC
                LIMIT ? OFFSET ?";
        $stmt = $this->pdo->prepare($sql);
        $i = 1;
        foreach ($params as $p) {
            $stmt->bindValue($i++, $p);
        }
        $stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($i, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'       => $stmt->fetchAll(),
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function getRecent(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->pdo->prepare(
            'SELECT r.*, COALESCE(s.title, r.service_name) AS display_service
             FROM service_requests r
             LEFT JOIN services s ON s.id = r.service_id
             ORDER BY r.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM service_requests')->fetchColumn();
    }

    public function countByStatus(string $status): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM service_requests WHERE status = ?');
        $stmt->execute([$status]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * UPDATE (to'liq): Admin tahrirlashi
     */
    public function update(int $id, array $data): ?array
    {
        $this->pdo->beginTransaction();
        try {
            $lockStmt = $this->pdo->prepare('SELECT * FROM service_requests WHERE id = ? LIMIT 1 FOR UPDATE');
            $lockStmt->execute([$id]);
            $existing = $lockStmt->fetch();
            if (!$existing) {
                $this->pdo->rollBack();
                return null;
            }

            $merged = [
                'full_name'  => $data['full_name'] ?? $existing['full_name'],
                'student_id' => $data['student_id'] ?? $existing['student_id'],
                'group_name' => $data['group_name'] ?? $existing['group_name'],
                'phone'      => $data['phone'] ?? $existing['phone'],
                'email'      => $data['email'] ?? $existing['email'],
                'service_id' => $data['service_id'] ?? $existing['service_id'],
                'message'    => $data['message'] ?? $existing['message'],
                'status'     => $data['status'] ?? $existing['status'],
                'admin_note' => $data['admin_note'] ?? $existing['admin_note'],
            ];

            $clean = $this->validateInput($merged, true);
            $activeKey = self::buildActiveDuplicateKey($clean['phone'], $clean['service_id'], $clean['status']);

            if ($activeKey !== null) {
                $dupStmt = $this->pdo->prepare(
                    'SELECT reference_code FROM service_requests WHERE active_duplicate_key = ? AND id != ? LIMIT 1 FOR UPDATE'
                );
                $dupStmt->execute([$activeKey, $id]);
                $dup = $dupStmt->fetch();
                if ($dup) {
                    $this->pdo->rollBack();
                    throw new DuplicateRequestException(
                        sprintf(
                            'Bu telefon raqami va xizmat uchun boshqa faol murojaat mavjud (Raqam: %s).',
                            $dup['reference_code']
                        ),
                        (string) $dup['reference_code']
                    );
                }
            }

            $upd = $this->pdo->prepare(
                'UPDATE service_requests
                 SET full_name = ?, student_id = ?, group_name = ?, phone = ?, email = ?,
                     service_id = ?, service_name = ?, message = ?, status = ?, admin_note = ?, active_duplicate_key = ?
                 WHERE id = ?'
            );
            $upd->execute([
                $clean['full_name'],
                $clean['student_id'],
                $clean['group_name'],
                $clean['phone'],
                $clean['email'],
                $clean['service_id'],
                $clean['service_name'],
                $clean['message'],
                $clean['status'],
                $clean['admin_note'],
                $activeKey,
                $id,
            ]);

            $this->pdo->commit();
            return $this->findById($id);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * UPDATE (holat / izoh): PATCH
     */
    public function updateStatus(int $id, string $status, ?string $adminNote = null): ?array
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Noto‘g‘ri murojaat holati tanlandi.');
        }

        if ($adminNote !== null && Security::safeStrLen(trim($adminNote)) > self::MAX_ADMIN_NOTE_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Admin izohi %d ta belgidan oshmasligi kerak.', self::MAX_ADMIN_NOTE_LENGTH)
            );
        }

        $this->pdo->beginTransaction();
        try {
            $lockStmt = $this->pdo->prepare('SELECT * FROM service_requests WHERE id = ? LIMIT 1 FOR UPDATE');
            $lockStmt->execute([$id]);
            $existing = $lockStmt->fetch();
            if (!$existing) {
                $this->pdo->rollBack();
                return null;
            }

            $finalNote = $adminNote !== null ? trim($adminNote) : (string) $existing['admin_note'];
            $activeKey = self::buildActiveDuplicateKey(
                (string) $existing['phone'],
                (int) $existing['service_id'],
                $status
            );

            if ($activeKey !== null) {
                $dupStmt = $this->pdo->prepare(
                    'SELECT reference_code FROM service_requests WHERE active_duplicate_key = ? AND id != ? LIMIT 1 FOR UPDATE'
                );
                $dupStmt->execute([$activeKey, $id]);
                $dup = $dupStmt->fetch();
                if ($dup) {
                    $this->pdo->rollBack();
                    throw new DuplicateRequestException(
                        sprintf(
                            'Bu telefon raqami va xizmat uchun boshqa faol murojaat mavjud (Raqam: %s).',
                            $dup['reference_code']
                        ),
                        (string) $dup['reference_code']
                    );
                }
            }

            $upd = $this->pdo->prepare(
                'UPDATE service_requests SET status = ?, admin_note = ?, active_duplicate_key = ? WHERE id = ?'
            );
            $upd->execute([$status, $finalNote, $activeKey, $id]);

            $this->pdo->commit();
            return $this->findById($id);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * DELETE
     */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM service_requests WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    private function validateInput(array $data, bool $isAdminUpdate = false): array
    {
        $fullName = trim((string) ($data['full_name'] ?? ''));
        $studentId = trim((string) ($data['student_id'] ?? ''));
        $groupName = trim((string) ($data['group_name'] ?? ''));
        $rawPhone = (string) ($data['phone'] ?? '');
        $email = trim((string) ($data['email'] ?? ''));
        $serviceId = (int) ($data['service_id'] ?? 0);
        $message = trim((string) ($data['message'] ?? ''));
        $status = trim((string) ($data['status'] ?? 'yangi'));
        $adminNote = trim((string) ($data['admin_note'] ?? ''));

        if ($fullName === '' || Security::safeStrLen($fullName) < 3 || Security::safeStrLen($fullName) > 150) {
            throw new InvalidArgumentException('F.I.Sh. kamida 3 ta, ko‘pi bilan 150 ta belgidan iborat bo‘lishi kerak.');
        }

        if ($studentId !== '' && Security::safeStrLen($studentId) > 40) {
            throw new InvalidArgumentException('Talaba ID raqami 40 ta belgidan oshmasligi kerak.');
        }

        if ($groupName !== '' && Security::safeStrLen($groupName) > 40) {
            throw new InvalidArgumentException('Guruh nomi 40 ta belgidan oshmasligi kerak.');
        }

        $phone = self::normalizePhone($rawPhone);

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email manzili noto‘g‘ri formatda.');
        }

        if ($serviceId <= 0) {
            throw new InvalidArgumentException('Iltimos, elektron xizmat turini tanlang.');
        }

        $serviceRepo = new ServiceRepository($this->pdo);
        $service = $isAdminUpdate ? $serviceRepo->findById($serviceId) : $serviceRepo->findActiveById($serviceId);
        if (!$service) {
            throw new InvalidArgumentException('Tanlangan elektron xizmat mavjud emas yoki faolsizlantirilgan.');
        }

        if (Security::safeStrLen($message) > 2000) {
            throw new InvalidArgumentException('Murojaat matni 2000 ta belgidan oshmasligi kerak.');
        }

        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Noto‘g‘ri murojaat holati.');
        }

        if (Security::safeStrLen($adminNote) > self::MAX_ADMIN_NOTE_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('Admin izohi %d ta belgidan oshmasligi kerak.', self::MAX_ADMIN_NOTE_LENGTH)
            );
        }

        return [
            'full_name'    => $fullName,
            'student_id'   => $studentId,
            'group_name'   => $groupName,
            'phone'        => $phone,
            'email'        => $email,
            'service_id'   => (int) $service['id'],
            'service_name' => (string) $service['title'],
            'message'      => $message,
            'status'       => $status,
            'admin_note'   => $adminNote,
        ];
    }
}
