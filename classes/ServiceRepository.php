<?php
/**
 * Oliy Ta'lim Portal - Elektron xizmatlar CRUD Repository (PHP OOP)
 */

class ServiceRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getActive(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
        return $stmt->fetchAll();
    }

    public function getAllWithCounts(): array
    {
        $sql = 'SELECT s.*, COUNT(r.id) AS request_count
                FROM services s
                LEFT JOIN service_requests r ON r.service_id = s.id
                GROUP BY s.id
                ORDER BY s.sort_order ASC, s.id ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function countActive(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM services WHERE is_active = 1')->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM services WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findActiveById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM services WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): array
    {
        $clean = $this->validate($data);
        $stmt = $this->pdo->prepare(
            'INSERT INTO services (title, slug, category, icon, short_desc, full_desc, required_docs, processing_time, fee_info, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $clean['title'],
            $clean['slug'],
            $clean['category'],
            $clean['icon'],
            $clean['short_desc'],
            $clean['full_desc'],
            $clean['required_docs'],
            $clean['processing_time'],
            $clean['fee_info'],
            $clean['sort_order'],
            $clean['is_active'],
        ]);
        return $this->findById((int) $this->pdo->lastInsertId()) ?? [];
    }

    public function update(int $id, array $data): ?array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return null;
        }
        $clean = $this->validate($data, $id);
        $stmt = $this->pdo->prepare(
            'UPDATE services
             SET title = ?, slug = ?, category = ?, icon = ?, short_desc = ?, full_desc = ?,
                 required_docs = ?, processing_time = ?, fee_info = ?, sort_order = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $clean['title'],
            $clean['slug'],
            $clean['category'],
            $clean['icon'],
            $clean['short_desc'],
            $clean['full_desc'],
            $clean['required_docs'],
            $clean['processing_time'],
            $clean['fee_info'],
            $clean['sort_order'],
            $clean['is_active'],
            $id,
        ]);
        return $this->findById($id);
    }

    public function toggleActive(int $id): bool
    {
        $existing = $this->findById($id);
        if (!$existing) {
            return false;
        }
        $next = ((int) $existing['is_active']) === 1 ? 0 : 1;
        $stmt = $this->pdo->prepare('UPDATE services SET is_active = ? WHERE id = ?');
        $stmt->execute([$next, $id]);
        return true;
    }

    public function delete(int $id): bool
    {
        $check = $this->pdo->prepare('SELECT COUNT(*) FROM service_requests WHERE service_id = ?');
        $check->execute([$id]);
        if ((int) $check->fetchColumn() > 0) {
            throw new RuntimeException(
                'Ushbu xizmatga bog‘langan murojaatlar mavjud. O‘chirish o‘rniga xizmatni faolsizlantiring.'
            );
        }

        $stmt = $this->pdo->prepare('DELETE FROM services WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    private function validate(array $data, ?int $excludeId = null): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $category = trim((string) ($data['category'] ?? 'Hujjatlar'));
        $icon = trim((string) ($data['icon'] ?? 'fa-file-lines'));
        $shortDesc = trim((string) ($data['short_desc'] ?? ''));
        $fullDesc = trim((string) ($data['full_desc'] ?? ''));
        $requiredDocs = trim((string) ($data['required_docs'] ?? ''));
        $processingTime = trim((string) ($data['processing_time'] ?? '1 ish kuni'));
        $feeInfo = trim((string) ($data['fee_info'] ?? 'Bepul'));
        $sortOrder = max(0, (int) ($data['sort_order'] ?? 0));
        $isActive = isset($data['is_active']) ? ((int) (bool) $data['is_active']) : 1;

        if ($title === '' || Security::safeStrLen($title) < 3 || Security::safeStrLen($title) > 160) {
            throw new InvalidArgumentException('Xizmat nomi 3–160 ta belgi oralig‘ida bo‘lishi kerak.');
        }

        $allowedCategories = ['Hujjatlar', 'Ta\'lim', 'Moliya', 'Kutubxona', 'Murojaat'];
        if (!in_array($category, $allowedCategories, true)) {
            $category = 'Hujjatlar';
        }

        // Faqat xavfsiz FontAwesome klass nomlariga ruxsat
        if (!preg_match('/^fa-[a-z0-9-]+$/', $icon)) {
            $icon = 'fa-file-lines';
        }

        if ($shortDesc === '' || Security::safeStrLen($shortDesc) > 280) {
            throw new InvalidArgumentException('Qisqa tavsif kiritilishi shart (maks. 280 belgi).');
        }

        if ($fullDesc === '') {
            $fullDesc = $shortDesc;
        }

        $baseSlug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-'));
        if ($baseSlug === '') {
            $baseSlug = 'xizmat';
        }
        $slug = $this->uniqueSlug($baseSlug, $excludeId);

        return [
            'title'           => $title,
            'slug'            => $slug,
            'category'        => $category,
            'icon'            => $icon,
            'short_desc'      => $shortDesc,
            'full_desc'       => $fullDesc,
            'required_docs'   => $requiredDocs,
            'processing_time' => Security::safeSubstr($processingTime, 0, 80),
            'fee_info'        => Security::safeSubstr($feeInfo, 0, 80),
            'sort_order'      => $sortOrder,
            'is_active'       => $isActive,
        ];
    }

    private function uniqueSlug(string $baseSlug, ?int $excludeId): string
    {
        $slug = $baseSlug;
        $counter = 1;
        while (true) {
            if ($excludeId !== null) {
                $stmt = $this->pdo->prepare('SELECT id FROM services WHERE slug = ? AND id != ? LIMIT 1');
                $stmt->execute([$slug, $excludeId]);
            } else {
                $stmt = $this->pdo->prepare('SELECT id FROM services WHERE slug = ? LIMIT 1');
                $stmt->execute([$slug]);
            }
            if (!$stmt->fetch()) {
                return $slug;
            }
            $counter++;
            $slug = $baseSlug . '-' . $counter;
        }
    }
}
