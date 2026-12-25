<?php
/**
 * Oliy Ta'lim Portal - Avtomatik ma'lumotlar bazasi sxemasi va boshlang'ich ma'lumotlar
 */

require_once __DIR__ . '/config.php';

function ensureSchemaAndSeed(PDO $pdo): void
{
    // 1. Administratorlar jadvali
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admins` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(60) NOT NULL,
            `full_name` VARCHAR(120) NOT NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_admin_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Elektron xizmatlar jadvali
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `services` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(160) NOT NULL,
            `slug` VARCHAR(160) NOT NULL,
            `category` VARCHAR(60) NOT NULL DEFAULT 'Hujjatlar',
            `icon` VARCHAR(60) NOT NULL DEFAULT 'fa-file-lines',
            `short_desc` VARCHAR(280) NOT NULL,
            `full_desc` TEXT NOT NULL,
            `required_docs` TEXT NULL,
            `processing_time` VARCHAR(80) NOT NULL DEFAULT '1 ish kuni',
            `fee_info` VARCHAR(80) NOT NULL DEFAULT 'Bepul',
            `sort_order` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_service_slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 3. Elektron xizmat murojaatlari jadvali (FK -> services.id + active duplicate protection)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `service_requests` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `reference_code` VARCHAR(32) NOT NULL,
            `full_name` VARCHAR(150) NOT NULL,
            `student_id` VARCHAR(40) NOT NULL DEFAULT '',
            `group_name` VARCHAR(40) NOT NULL DEFAULT '',
            `phone` VARCHAR(32) NOT NULL,
            `email` VARCHAR(150) NOT NULL DEFAULT '',
            `service_id` INT UNSIGNED NOT NULL,
            `service_name` VARCHAR(160) NOT NULL,
            `message` TEXT NULL,
            `status` ENUM('yangi','jarayonda','bajarildi','rad_etildi') NOT NULL DEFAULT 'yangi',
            `admin_note` TEXT NULL,
            `active_duplicate_key` VARCHAR(80) NULL DEFAULT NULL,
            `ip_address` VARCHAR(45) NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_reference_code` (`reference_code`),
            UNIQUE KEY `uniq_active_phone_service` (`active_duplicate_key`),
            KEY `idx_requests_status` (`status`),
            KEY `idx_requests_service_id` (`service_id`),
            CONSTRAINT `fk_requests_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON UPDATE CASCADE ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 4. Yangiliklar va e'lonlar jadvali
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `news` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(200) NOT NULL,
            `category` VARCHAR(40) NOT NULL DEFAULT 'E\'LON',
            `excerpt` TEXT NOT NULL,
            `content` TEXT NOT NULL,
            `published_at` DATE NOT NULL,
            `is_published` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_news_published` (`is_published`, `published_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 5. Dars jadvali
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `schedules` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `group_name` VARCHAR(40) NOT NULL,
            `day_of_week` ENUM('Dushanba','Seshanba','Chorshanba','Payshanba','Juma','Shanba') NOT NULL,
            `lesson_pair` TINYINT UNSIGNED NOT NULL,
            `time_range` VARCHAR(32) NOT NULL,
            `subject_name` VARCHAR(160) NOT NULL,
            `teacher_name` VARCHAR(120) NOT NULL DEFAULT '',
            `room` VARCHAR(40) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`),
            KEY `idx_schedule_group` (`group_name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 6. Elektron kutubxona
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `library_books` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `title` VARCHAR(200) NOT NULL,
            `author` VARCHAR(150) NOT NULL,
            `category` VARCHAR(80) NOT NULL,
            `pub_year` SMALLINT UNSIGNED NOT NULL DEFAULT 2025,
            `pages` INT UNSIGNED NOT NULL DEFAULT 120,
            `file_format` VARCHAR(12) NOT NULL DEFAULT 'PDF',
            `description` TEXT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 7. Akademik natijalar (namuna jadval)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `academic_results` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `student_code` VARCHAR(32) NOT NULL,
            `student_name` VARCHAR(150) NOT NULL,
            `group_name` VARCHAR(40) NOT NULL,
            `semester` VARCHAR(40) NOT NULL,
            `subject_name` VARCHAR(160) NOT NULL,
            `credits` TINYINT UNSIGNED NOT NULL DEFAULT 4,
            `score` TINYINT UNSIGNED NOT NULL,
            `grade_label` VARCHAR(12) NOT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_results_student` (`student_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 8. Sayt sozlamalari
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `settings` (
            `setting_key` VARCHAR(80) NOT NULL,
            `setting_value` TEXT NOT NULL,
            PRIMARY KEY (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Boshlang'ich admin (standart hardcoded parol YO'Q)
    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($adminCount === 0) {
        $envPass = getenv('PORTAL_ADMIN_PASSWORD');
        if (is_string($envPass) && strlen($envPass) >= ADMIN_PASSWORD_MIN_LENGTH) {
            $initialPassword = $envPass;
        } else {
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*';
            $maxIdx = strlen($alphabet) - 1;
            $initialPassword = '';
            for ($i = 0; $i < 16; $i++) {
                $initialPassword .= $alphabet[random_int(0, $maxIdx)];
            }
            @file_put_contents(
                INITIAL_ADMIN_SECRET_FILE,
                "Foydalanuvchi: " . INITIAL_ADMIN_USER . "\nParol: " . $initialPassword . "\n\nDIQQAT: Tizimga kirgach parolni o‘zgartiring va ushbu faylni o‘chirib tashlang!\n"
            );
        }

        $stmt = $pdo->prepare('INSERT INTO admins (username, full_name, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([
            INITIAL_ADMIN_USER,
            'Portal Administratori',
            password_hash($initialPassword, PASSWORD_DEFAULT),
        ]);
    }

    // Boshlang'ich elektron xizmatlar (mubinaxon.html dan kengaytirilgan)
    if ((int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn() === 0) {
        $services = [
            [
                'title'           => "Ma'lumotnoma olish",
                'slug'            => 'malumotnoma-olish',
                'category'        => 'Hujjatlar',
                'icon'            => 'fa-file-lines',
                'short_desc'      => "Talabalik haqida QR-kodli rasmiy ma'lumotnomani onlayn tarzda buyurtma qilish.",
                'full_desc'       => "Mazkur xizmat orqali talabalar o‘qish joyidan ma'lumotnoma, harbiy komissariat, ish joyi yoki stipendiya uchun rasmiy hujjatni elektron shaklda so‘rashlari mumkin. Tayyor hujjat tekshirish kodi bilan taqdim etiladi.",
                'required_docs'   => "Talaba ID raqami\nGuruh nomi va telefon raqami\nMa'lumotnoma taqdim etiladigan joy",
                'processing_time' => '1 ish kuni',
                'fee_info'        => 'Bepul',
                'sort_order'      => 1,
            ],
            [
                'title'           => 'Dars jadvali',
                'slug'            => 'dars-jadvali',
                'category'        => "Ta'lim",
                'icon'            => 'fa-calendar-days',
                'short_desc'      => "Guruhlar bo‘yicha haftalik dars jadvali, fanlar, o‘qituvchilar va auditoriya raqamlari.",
                'full_desc'       => "Kunduzgi va sirtqi ta'lim guruhlari uchun yangilangan haftalik dars jadvallari. Jadvaldagi o‘zgarishlar bo‘yicha dekanatga bevosita shu portal orqali murojaat yuborish mumkin.",
                'required_docs'   => "Guruh nomini tanlash kifoya",
                'processing_time' => 'Onlayn (darhol)',
                'fee_info'        => 'Bepul',
                'sort_order'      => 2,
            ],
            [
                'title'           => 'Akademik natijalar',
                'slug'            => 'akademik-natijalar',
                'category'        => "Ta'lim",
                'icon'            => 'fa-chart-column',
                'short_desc'      => "Fanlar kesimida kreditlar, oraliq va yakuniy nazorat ballari hamda reyting ko‘rsatkichlari.",
                'full_desc'       => "Talabalarning semestr davomidagi o‘zlashtirish natijalari, fan kreditlari va GPA hisobini kuzatish imkoniyati. Agar baho yuzasidan apellyatsiya yoki aniqlashtirish zarur bo‘lsa, onlayn so‘rov yuboring.",
                'required_docs'   => "Talaba ID raqami\nSemestr va fan nomi (murojaat uchun)",
                'processing_time' => '1–2 ish kuni',
                'fee_info'        => 'Bepul',
                'sort_order'      => 3,
            ],
            [
                'title'           => "Kontrakt to'lovi",
                'slug'            => 'kontrakt-tolovi',
                'category'        => 'Moliya',
                'icon'            => 'fa-credit-card',
                'short_desc'      => "To‘lov-kontrakt shartnomasi, rekvizitlar, to‘lov muddati va soliq imtiyozlari haqida.",
                'full_desc'       => "Yillik va yarim yillik kontrakt shartnomasini olish, to‘lov chekini tasdiqlash, qayta hisob-kitob yoki bo‘lib to‘lash jadvali bo‘yicha buxgalteriyaga elektron ariza yuborish xizmati.",
                'required_docs'   => "Pasport / JShShIR ma'lumotlari\nTo‘lov kvitansiyasi (agar to‘langan bo‘lsa)\nGuruh va yo‘nalish nomi",
                'processing_time' => '1–3 ish kuni',
                'fee_info'        => 'Bepul (ariza)',
                'sort_order'      => 4,
            ],
            [
                'title'           => 'Elektron kutubxona',
                'slug'            => 'elektron-kutubxona',
                'category'        => 'Kutubxona',
                'icon'            => 'fa-book-open-reader',
                'short_desc'      => "Darsliklar, o‘quv qo‘llanmalar, ma'ruza matnlari va ilmiy maqolalar elektron bazasi.",
                'full_desc'       => "Axborot-resurs markazi fondidagi raqamli kitoblar va metodik qo‘llanmalardan tezkor foydalanish. Kerakli adabiyot katalogda bo‘lmasa, uni buyurtma qilish uchun onlayn murojaat qoldiring.",
                'required_docs'   => "Qidiruv uchun kitob nomi yoki muallifi",
                'processing_time' => 'Onlayn (darhol)',
                'fee_info'        => 'Bepul',
                'sort_order'      => 5,
            ],
            [
                'title'           => 'Onlayn murojaat',
                'slug'            => 'onlayn-murojaat',
                'category'        => 'Murojaat',
                'icon'            => 'fa-pen-to-square',
                'short_desc'      => "Rektorat, dekanat yoki bo‘limlarga ariza, taklif va shikoyatlarni elektron yuborish.",
                'full_desc'       => "Barcha murojaatlar yagona ro‘yxatga olish raqami (OT-2026-XXXXX) bilan bazada saqlanadi. Talaba istalgan vaqtda ushbu kod orqali murojaatning ko‘rib chiqilish holatini tekshirishi mumkin.",
                'required_docs'   => "F.I.Sh. va aloqa raqami\nMurojaat mazmuni",
                'processing_time' => '3 ish kunigacha',
                'fee_info'        => 'Bepul',
                'sort_order'      => 6,
            ],
        ];

        $ins = $pdo->prepare(
            'INSERT INTO services (title, slug, category, icon, short_desc, full_desc, required_docs, processing_time, fee_info, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($services as $s) {
            $ins->execute([
                $s['title'], $s['slug'], $s['category'], $s['icon'],
                $s['short_desc'], $s['full_desc'], $s['required_docs'],
                $s['processing_time'], $s['fee_info'], $s['sort_order'],
            ]);
        }
    }

    // Boshlang'ich yangiliklar
    if ((int) $pdo->query('SELECT COUNT(*) FROM news')->fetchColumn() === 0) {
        $newsItems = [
            [
                "Yangi o‘quv semestri uchun dars jadvali tasdiqlandi",
                "TA'LIM",
                "2026–2027 o‘quv yilining bahorgi semestri uchun barcha guruhlarning haftalik dars jadvallari portalga joylashtirildi.",
                "Hurmatli talabalar! Yangi o‘quv semestri uchun tasdiqlangan dars jadvallarini portalning \"Dars jadvali\" bo‘limida guruhingiz nomini tanlab ko‘rishingiz mumkin.\n\nAgar auditoriya yoki fan vaqtlari bo‘yicha savollaringiz bo‘lsa, onlayn murojaat shakli orqali dekanatga xabar qoldiring.",
                '2026-12-20',
            ],
            [
                "Talabalik ma'lumotnomasini olish endi to‘liq onlayn",
                "E'LON",
                "O‘qish joyidan ma'lumotnoma olish uchun navbatda turish shart emas — arizangizga maxsus kuzatuv kodi beriladi.",
                "Universitetning raqamlashtirish dasturi doirasida \"Ma'lumotnoma olish\" xizmati elektron shaklga o‘tkazildi. Endi siz portal orqali so‘rov yuborib, 1 ish kuni ichida javob holatini OT-2026-XXXXX kodi yordamida tekshirishingiz mumkin.\n\nXizmat barcha talabalar uchun mutlaqo bepul taqdim etiladi.",
                '2026-12-16',
            ],
            [
                "Elektron kutubxonaga 120 dan ortiq yangi o‘quv qo‘llanma qo‘shildi",
                "KUTUBXONA",
                "Dasturlash, ma'lumotlar bazasi, sun'iy intellekt va matematika yo‘nalishlaridagi yangi PDF resurslar joylandi.",
                "Axborot-resurs markazi tomonidan zamonaviy C++, PHP, MySQL, web-dasturlash va tizimli tahlil fanlariga oid yangi adabiyotlar elektron katalogga kiritildi.\n\n\"Elektron kutubxona\" bo‘limidan muallif yoki fan nomi bo‘yicha tezkor qidirish imkoniyati ishga tushirildi.",
                '2026-12-10',
            ],
            [
                "Kontrakt to‘lovlarini amalga oshirish va soliq imtiyozi tartibi",
                "MOLIYA",
                "To‘lov-kontrakt shartnomasi muddatlari va daromad solig‘i imtiyozidan foydalanish bo‘yicha qisqacha yo‘riqnoma.",
                "To‘lov-kontrakt asosida tahsil olayotgan talabalar va ularning ota-onalari kontrakt summasini bank ilovalari orqali bo‘lib-bo‘lib to‘lashlari mumkin.\n\nShartnoma nusxasini olish yoki to‘lov holatini tekshirish uchun portalning \"Kontrakt to‘lovi\" xizmatidan foydalaning.",
                '2026-12-03',
            ],
        ];
        $ins = $pdo->prepare(
            'INSERT INTO news (title, category, excerpt, content, published_at, is_published) VALUES (?, ?, ?, ?, ?, 1)'
        );
        foreach ($newsItems as $n) {
            $ins->execute($n);
        }
    }

    // Boshlang'ich dars jadvali
    if ((int) $pdo->query('SELECT COUNT(*) FROM schedules')->fetchColumn() === 0) {
        $schedules = [
            ['KI25-01', 'Dushanba', 1, '08:30 – 09:50', 'Obyektga yo‘naltirilgan dasturlash (C++)', 'D. Karimov', 'B-204'],
            ['KI25-01', 'Dushanba', 2, '10:00 – 11:20', 'Web dasturlash texnologiyalari', 'M. Toshmatova', 'IT-Lab 3'],
            ['KI25-01', 'Dushanba', 3, '11:30 – 12:50', 'Ma\'lumotlar bazasi (MySQL)', 'S. Raximov', 'B-310'],
            ['KI25-01', 'Seshanba', 1, '08:30 – 09:50', 'Oliy matematika', 'N. Yusupova', 'A-108'],
            ['KI25-01', 'Seshanba', 2, '10:00 – 11:20', 'Kompyuter tarmoqlari', 'B. Qodirov', 'IT-Lab 1'],
            ['KI25-01', 'Chorshanba', 1, '08:30 – 09:50', 'Web dasturlash (Amaliyot)', 'M. Toshmatova', 'IT-Lab 3'],
            ['KI25-01', 'Payshanba', 2, '10:00 – 11:20', 'Dasturiy injiniring asoslari', 'A. Sobirov', 'B-201'],
            ['KI25-01', 'Juma', 1, '08:30 – 09:50', 'Ingliz tili (Texnik)', 'G. Xasanova', 'C-105'],

            ['AT25-02', 'Dushanba', 1, '08:30 – 09:50', 'Algoritmlar va ma\'lumotlar tuzilmasi', 'O. Ergashev', 'A-202'],
            ['AT25-02', 'Dushanba', 2, '10:00 – 11:20', 'Python dasturlash asoslari', 'Z. Muminova', 'IT-Lab 2'],
            ['AT25-02', 'Seshanba', 1, '08:30 – 09:50', 'Axborot xavfsizligi asoslari', 'R. Tursunov', 'B-305'],
            ['AT25-02', 'Chorshanba', 2, '10:00 – 11:20', 'Ma\'lumotlar bazasi (SQL)', 'S. Raximov', 'IT-Lab 4'],
            ['AT25-02', 'Payshanba', 1, '08:30 – 09:50', 'Operatsion tizimlar (Linux)', 'B. Qodirov', 'IT-Lab 1'],

            ['DM24-01', 'Dushanba', 2, '10:00 – 11:20', 'Sun\'iy intellekt asoslari', 'D. Karimov', 'B-401'],
            ['DM24-01', 'Seshanba', 2, '10:00 – 11:20', 'PHP OOP va MVC arxitektura', 'M. Toshmatova', 'IT-Lab 3'],
            ['DM24-01', 'Chorshanba', 1, '08:30 – 09:50', 'Frontend (HTML/CSS/JS)', 'U. Aliyev', 'IT-Lab 2'],
            ['DM24-01', 'Juma', 2, '10:00 – 11:20', 'Loyihalarni boshqarish (Agile)', 'A. Sobirov', 'B-205'],
        ];
        $ins = $pdo->prepare(
            'INSERT INTO schedules (group_name, day_of_week, lesson_pair, time_range, subject_name, teacher_name, room)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($schedules as $row) {
            $ins->execute($row);
        }
    }

    // Boshlang'ich elektron kutubxona kitoblari
    if ((int) $pdo->query('SELECT COUNT(*) FROM library_books')->fetchColumn() === 0) {
        $books = [
            ['Zamonaviy C++ va OYD asoslari', 'A. N. Vasilyev', 'Dasturlash', 2024, 480, 'PDF', 'Sinflar, vorislik, polimorfizm va shablonlar bo‘yicha amaliy qo‘llanma.'],
            ['PHP 8 va MySQL: Web ilovalar yaratish', 'M. Toshmatova', 'Web dasturlash', 2026, 312, 'PDF', 'PDO, OOP, xavfsizlik (CSRF/XSS) va CRUD loyihalari misollari bilan.'],
            ['Ma\'lumotlar bazasi nazariyasi', 'S. Raximov', 'Ma\'lumotlar bazasi', 2025, 264, 'PDF', 'Relyatsion modellar, normalizatsiya va SQL so‘rovlarini optimallashtirish.'],
            ['HTML5, CSS3 va JavaScript asoslari', 'U. Aliyev', 'Web dasturlash', 2025, 290, 'PDF', 'Moslashuvchan dizayn, Grid/Flexbox va xavfsiz DOM bilan ishlash.'],
            ['Algoritmlar va murakkablik tahlili', 'T. Kormen (moslashtirilgan)', 'Algoritmlar', 2023, 520, 'PDF', 'Saralash, graf va dinamik dasturlash algoritmlari bo‘yicha darslik.'],
            ['Axborot xavfsizligi amaliyoti', 'R. Tursunov', 'Xavfsizlik', 2026, 228, 'PDF', 'Web ilovalarni SQL Injection, XSS va CSRF hujumlaridan himoyalash.'],
        ];
        $ins = $pdo->prepare(
            'INSERT INTO library_books (title, author, category, pub_year, pages, file_format, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($books as $b) {
            $ins->execute($b);
        }
    }

    // Boshlang'ich akademik natijalar (namuna)
    if ((int) $pdo->query('SELECT COUNT(*) FROM academic_results')->fetchColumn() === 0) {
        $results = [
            ['ST-250101', 'Mubinaxon Abdullayeva', 'KI25-01', '2026-Kuz', 'Obyektga yo‘naltirilgan dasturlash', 6, 94, "5 (A'lo)"],
            ['ST-250101', 'Mubinaxon Abdullayeva', 'KI25-01', '2026-Kuz', 'Web dasturlash texnologiyalari', 4, 91, "5 (A'lo)"],
            ['ST-250101', 'Mubinaxon Abdullayeva', 'KI25-01', '2026-Kuz', "Ma'lumotlar bazasi (MySQL)", 4, 88, '4 (Yaxshi)'],
            ['ST-250102', 'Azizbek Karimov', 'KI25-01', '2026-Kuz', 'Obyektga yo‘naltirilgan dasturlash', 6, 84, '4 (Yaxshi)'],
            ['ST-250102', 'Azizbek Karimov', 'KI25-01', '2026-Kuz', 'Web dasturlash texnologiyalari', 4, 90, "5 (A'lo)"],
            ['ST-250201', 'Dilnoza Xamidova', 'AT25-02', '2026-Kuz', 'Python dasturlash asoslari', 5, 95, "5 (A'lo)"],
            ['ST-250201', 'Dilnoza Xamidova', 'AT25-02', '2026-Kuz', 'Axborot xavfsizligi asoslari', 4, 86, '4 (Yaxshi)'],
            ['ST-240105', 'Javohir Rustamov', 'DM24-01', '2026-Kuz', 'PHP OOP va MVC arxitektura', 5, 92, "5 (A'lo)"],
        ];
        $ins = $pdo->prepare(
            'INSERT INTO academic_results (student_code, student_name, group_name, semester, subject_name, credits, score, grade_label)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($results as $r) {
            $ins->execute($r);
        }
    }

    // Boshlang'ich sozlamalar
    $defaultSettings = [
        'site_title'    => "Oliy Ta'lim",
        'site_subtitle' => 'Elektron xizmatlar portali',
        'hero_badge'    => 'Raqamli universitet • 24/7 elektron xizmatlar',
        'hero_title'    => 'Elektron xizmatlar portali',
        'hero_desc'     => "Oliy ta'lim muassasasi talabalari va o‘qituvchilari uchun zamonaviy, qulay va tezkor elektron xizmatlar yagona platformasi.",
        'address'       => "Andijon shahri, Oliy ta'lim ko‘chasi, 1-uy",
        'phone_primary' => '+998 (74) 200-00-00',
        'email'         => 'info@university.uz',
        'work_hours'    => 'Dushanba – Juma: 09:00 – 18:00',
        'weekend_note'  => 'Shanba – Yakshanba: dam olish kunlari',
        'footer_copy'   => "© 2026 Oliy ta'lim muassasasi — Elektron xizmatlar portali",
    ];
    $checkSetting = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE setting_key = ?');
    $insSetting = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($defaultSettings as $k => $v) {
        $checkSetting->execute([$k]);
        if ((int) $checkSetting->fetchColumn() === 0) {
            $insSetting->execute([$k, $v]);
        }
    }
}
