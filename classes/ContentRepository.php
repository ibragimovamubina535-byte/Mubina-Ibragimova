<?php
/**
 * Oliy Ta'lim Portal - Yangiliklar, dars jadvali, elektron kutubxona, natijalar va sozlamalar repository
 */

class ContentRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /* ================= YANGILIKLAR ================= */

    public function getPublishedNews(int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM news WHERE is_published = 1 ORDER BY published_at DESC, id DESC LIMIT ?'
        );
        $stmt->bindValue(1, max(1, min(50, $limit)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getAllNews(): array
    {
        return $this->pdo->query('SELECT * FROM news ORDER BY published_at DESC, id DESC')->fetchAll();
    }

    public function findNewsById(int $id, bool $publishedOnly = false): ?array
    {
        $sql = 'SELECT * FROM news WHERE id = ?' . ($publishedOnly ? ' AND is_published = 1' : '') . ' LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function countNews(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM news')->fetchColumn();
    }

    public function createNews(array $data): int
    {
        $title = trim((string) ($data['title'] ?? ''));
        $category = strtoupper(trim((string) ($data['category'] ?? "E'LON")));
        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        $content = trim((string) ($data['content'] ?? ''));
        $publishedAt = trim((string) ($data['published_at'] ?? date('Y-m-d')));
        $isPublished = isset($data['is_published']) ? (int) (bool) $data['is_published'] : 1;

        if ($title === '' || Security::safeStrLen($title) < 3) {
            throw new InvalidArgumentException('Yangilik sarlavhasi kamida 3 ta belgidan iborat bo‘lishi kerak.');
        }
        if ($excerpt === '') {
            $excerpt = Security::safeSubstr(strip_tags($content), 0, 180);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedAt)) {
            $publishedAt = date('Y-m-d');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO news (title, category, excerpt, content, published_at, is_published)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $title,
            Security::safeSubstr($category, 0, 40),
            $excerpt,
            $content !== '' ? $content : $excerpt,
            $publishedAt,
            $isPublished,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateNews(int $id, array $data): bool
    {
        $title = trim((string) ($data['title'] ?? ''));
        $category = strtoupper(trim((string) ($data['category'] ?? "E'LON")));
        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        $content = trim((string) ($data['content'] ?? ''));
        $publishedAt = trim((string) ($data['published_at'] ?? date('Y-m-d')));
        $isPublished = isset($data['is_published']) ? (int) (bool) $data['is_published'] : 1;

        if ($title === '' || Security::safeStrLen($title) < 3) {
            throw new InvalidArgumentException('Yangilik sarlavhasi kamida 3 ta belgidan iborat bo‘lishi kerak.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $publishedAt)) {
            $publishedAt = date('Y-m-d');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE news SET title = ?, category = ?, excerpt = ?, content = ?, published_at = ?, is_published = ? WHERE id = ?'
        );
        $stmt->execute([
            $title,
            Security::safeSubstr($category, 0, 40),
            $excerpt,
            $content !== '' ? $content : $excerpt,
            $publishedAt,
            $isPublished,
            $id,
        ]);
        return $stmt->rowCount() >= 0;
    }

    public function toggleNewsPublished(int $id): bool
    {
        $stmt = $this->pdo->prepare('UPDATE news SET is_published = IF(is_published = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function deleteNews(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM news WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /* ================= DARS JADVALI ================= */

    public function getScheduleGroups(): array
    {
        return $this->pdo->query('SELECT DISTINCT group_name FROM schedules ORDER BY group_name ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getSchedules(?string $group = null): array
    {
        if ($group !== null && trim($group) !== '') {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM schedules
                 WHERE group_name = ?
                 ORDER BY FIELD(day_of_week, 'Dushanba','Seshanba','Chorshanba','Payshanba','Juma','Shanba'), lesson_pair ASC"
            );
            $stmt->execute([trim($group)]);
            return $stmt->fetchAll();
        }
        return $this->pdo->query(
            "SELECT * FROM schedules
             ORDER BY group_name ASC, FIELD(day_of_week, 'Dushanba','Seshanba','Chorshanba','Payshanba','Juma','Shanba'), lesson_pair ASC"
        )->fetchAll();
    }

    public function createSchedule(array $data): int
    {
        $groupName = trim((string) ($data['group_name'] ?? ''));
        $day = trim((string) ($data['day_of_week'] ?? 'Dushanba'));
        $pair = max(1, min(6, (int) ($data['lesson_pair'] ?? 1)));
        $timeRange = trim((string) ($data['time_range'] ?? '08:30 – 09:50'));
        $subject = trim((string) ($data['subject_name'] ?? ''));
        $teacher = trim((string) ($data['teacher_name'] ?? ''));
        $room = trim((string) ($data['room'] ?? ''));

        $allowedDays = ['Dushanba', 'Seshanba', 'Chorshanba', 'Payshanba', 'Juma', 'Shanba'];
        if (!in_array($day, $allowedDays, true)) {
            $day = 'Dushanba';
        }
        if ($groupName === '' || $subject === '') {
            throw new InvalidArgumentException('Guruh nomi va fan nomi kiritilishi shart.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO schedules (group_name, day_of_week, lesson_pair, time_range, subject_name, teacher_name, room)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$groupName, $day, $pair, $timeRange, $subject, $teacher, $room]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteSchedule(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM schedules WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /* ================= ELEKTRON KUTUBXONA ================= */

    public function getBooks(?string $query = null, ?string $category = null): array
    {
        $where = [];
        $params = [];
        if ($category !== null && trim($category) !== '' && trim($category) !== 'Barchasi') {
            $where[] = 'category = ?';
            $params[] = trim($category);
        }
        if ($query !== null && trim($query) !== '') {
            $like = '%' . trim($query) . '%';
            $where[] = '(title LIKE ? OR author LIKE ? OR category LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $sql = 'SELECT * FROM library_books' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getBookCategories(): array
    {
        return $this->pdo->query('SELECT DISTINCT category FROM library_books ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function countBooks(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM library_books')->fetchColumn();
    }

    public function createBook(array $data): int
    {
        $title = trim((string) ($data['title'] ?? ''));
        $author = trim((string) ($data['author'] ?? ''));
        $category = trim((string) ($data['category'] ?? 'Dasturlash'));
        $pubYear = max(1950, min(2030, (int) ($data['pub_year'] ?? date('Y'))));
        $pages = max(1, (int) ($data['pages'] ?? 100));
        $format = strtoupper(trim((string) ($data['file_format'] ?? 'PDF')));
        $description = trim((string) ($data['description'] ?? ''));

        if ($title === '' || $author === '') {
            throw new InvalidArgumentException('Kitob nomi va muallifi kiritilishi shart.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO library_books (title, author, category, pub_year, pages, file_format, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$title, $author, $category, $pubYear, $pages, Security::safeSubstr($format, 0, 12), $description]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteBook(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM library_books WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /* ================= AKADEMIK NATIJALAR (Namuna) ================= */

    public function getAcademicResults(?string $query = null): array
    {
        if ($query !== null && trim($query) !== '') {
            $like = '%' . trim($query) . '%';
            $stmt = $this->pdo->prepare(
                'SELECT * FROM academic_results
                 WHERE student_code LIKE ? OR student_name LIKE ? OR group_name LIKE ? OR subject_name LIKE ?
                 ORDER BY student_code ASC, subject_name ASC'
            );
            $stmt->execute([$like, $like, $like, $like]);
            return $stmt->fetchAll();
        }
        return $this->pdo->query(
            'SELECT * FROM academic_results ORDER BY student_code ASC, subject_name ASC LIMIT 30'
        )->fetchAll();
    }

    /* ================= SOZLAMALAR ================= */

    public function getSettings(): array
    {
        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    public function updateSettings(array $pairs): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($pairs as $key => $val) {
            $stmt->execute([trim((string) $key), trim((string) $val)]);
        }
    }
}
