<?php
/**
 * Oliy Ta'lim - Elektron Xizmatlar Portali (Asosiy sahifa)
 * PHP OOP + MySQL (PDO) arxitekturasi
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getInstance()->getConnection();
$serviceRepo = new ServiceRepository($pdo);
$contentRepo = new ContentRepository($pdo);
$requestRepo = new ServiceRequest($pdo);

$settings = $contentRepo->getSettings();
$services = $serviceRepo->getActive();
$newsList = $contentRepo->getPublishedNews(4);
$groups = $contentRepo->getScheduleGroups();
$initialGroup = $groups[0] ?? 'KI25-01';
$initialSchedules = $contentRepo->getSchedules($initialGroup);
$bookCategories = $contentRepo->getBookCategories();
$initialBooks = $contentRepo->getBooks();
$initialResults = $contentRepo->getAcademicResults();

// Xizmat kategoriyalari
$serviceCategories = [];
foreach ($services as $svc) {
    $cat = (string) $svc['category'];
    if (!in_array($cat, $serviceCategories, true)) {
        $serviceCategories[] = $cat;
    }
}

$stats = [
    'services' => count($services),
    'requests' => $requestRepo->countAll(),
    'books'    => $contentRepo->countBooks(),
    'news'     => $contentRepo->countNews(),
];

$pageTitle = ($settings['site_title'] ?? "Oliy Ta'lim") . ' | ' . ($settings['site_subtitle'] ?? 'Elektron xizmatlar portali');
$isSubPage = false;

require __DIR__ . '/includes/header.php';
?>

    <!-- HERO SECTION -->
    <section class="hero" id="home">
        <div class="hero-glow hero-glow-1"></div>
        <div class="hero-glow hero-glow-2"></div>
        <div class="container hero-grid">
            <div class="hero-content">
                <div class="hero-badge">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span><?= e($settings['hero_badge'] ?? 'Raqamli universitet • 24/7 elektron xizmatlar') ?></span>
                </div>
                <h1><?= e($settings['hero_title'] ?? 'Elektron xizmatlar portali') ?></h1>
                <p>
                    <?= e($settings['hero_desc'] ?? "Oliy ta'lim muassasasi talabalari va o‘qituvchilari uchun zamonaviy, qulay va tezkor elektron xizmatlar.") ?>
                </p>
                <div class="hero-actions">
                    <a href="#services" class="btn btn-gold">
                        <span>Xizmatlardan foydalanish</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <a href="#contact" class="btn btn-glass">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Ariza holatini tekshirish</span>
                    </a>
                </div>
            </div>

            <div class="hero-stats-panel">
                <div class="hero-stat-card">
                    <div class="hero-stat-icon"><i class="fa-solid fa-cubes"></i></div>
                    <div>
                        <strong><?= (int) $stats['services'] ?>+</strong>
                        <span>Elektron xizmatlar</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon"><i class="fa-solid fa-paper-plane"></i></div>
                    <div>
                        <strong id="heroRequestCount"><?= (int) $stats['requests'] ?></strong>
                        <span>Ro‘yxatga olingan murojaat</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon"><i class="fa-solid fa-book-open"></i></div>
                    <div>
                        <strong><?= (int) $stats['books'] ?></strong>
                        <span>Elektron kitoblar</span>
                    </div>
                </div>
                <div class="hero-stat-card">
                    <div class="hero-stat-icon"><i class="fa-solid fa-clock"></i></div>
                    <div>
                        <strong>24/7</strong>
                        <span>Onlayn qabul va kuzatuv</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <main>
        <!-- ELEKTRON XIZMATLAR -->
        <section class="section" id="services">
            <div class="container">
                <div class="section-title">
                    <span class="section-kicker">Raqamli xizmatlar</span>
                    <h2>Elektron xizmatlar</h2>
                    <p>Kerakli xizmatni tanlang, batafsil ma'lumot oling yoki darhol onlayn murojaat yuboring</p>
                </div>

                <div class="filter-pills" id="serviceFilterPills" role="tablist" aria-label="Xizmat kategoriyalari">
                    <button type="button" class="pill active" data-category="all">Barchasi</button>
                    <?php foreach ($serviceCategories as $cat): ?>
                        <button type="button" class="pill" data-category="<?= e($cat) ?>"><?= e($cat) ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="services-grid" id="servicesGrid">
                    <?php foreach ($services as $svc): ?>
                        <?php
                        $payload = [
                            'id'              => (int) $svc['id'],
                            'title'           => (string) $svc['title'],
                            'category'        => (string) $svc['category'],
                            'icon'            => (string) $svc['icon'],
                            'full_desc'       => (string) $svc['full_desc'],
                            'required_docs'   => (string) ($svc['required_docs'] ?? ''),
                            'processing_time' => (string) $svc['processing_time'],
                            'fee_info'        => (string) $svc['fee_info'],
                        ];
                        ?>
                        <article class="service-card" data-category="<?= e($svc['category']) ?>">
                            <div class="service-card-top">
                                <div class="service-icon">
                                    <i class="fa-solid <?= e($svc['icon']) ?>"></i>
                                </div>
                                <span class="service-tag"><?= e($svc['category']) ?></span>
                            </div>
                            <h3><?= e($svc['title']) ?></h3>
                            <p><?= e($svc['short_desc']) ?></p>
                            <div class="service-meta">
                                <span><i class="fa-regular fa-clock"></i> <?= e($svc['processing_time']) ?></span>
                                <span><i class="fa-solid fa-check-circle"></i> <?= e($svc['fee_info']) ?></span>
                            </div>
                            <button type="button"
                                    class="service-link-btn"
                                    data-service="<?= e(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>">
                                <span>Batafsil ma'lumot</span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- INTERAKTIV TALABA KABINETI (Dars jadvali / Akademik natijalar / Kutubxona) -->
        <section class="section section-tinted" id="utilities">
            <div class="container">
                <div class="section-title">
                    <span class="section-kicker">Interaktiv bo‘lim</span>
                    <h2>Talaba yordamchi oynasi</h2>
                    <p>Guruh dars jadvali, akademik natijalar va elektron kutubxonadan tezkor foydalaning</p>
                </div>

                <div class="utility-tabs" role="tablist">
                    <button type="button" class="utility-tab active" data-tab="schedule">
                        <i class="fa-solid fa-calendar-days"></i> Dars jadvali
                    </button>
                    <button type="button" class="utility-tab" data-tab="results">
                        <i class="fa-solid fa-chart-column"></i> Akademik natijalar
                    </button>
                    <button type="button" class="utility-tab" data-tab="library">
                        <i class="fa-solid fa-book-open-reader"></i> Elektron kutubxona
                    </button>
                </div>

                <!-- TAB 1: Dars jadvali -->
                <div class="utility-panel active" id="tab-schedule">
                    <div class="panel-toolbar">
                        <div class="toolbar-info">
                            <h3><i class="fa-solid fa-calendar-week"></i> Haftalik dars jadvali</h3>
                            <p>Guruhni tanlang va mashg‘ulotlar vaqtini ko‘ring</p>
                        </div>
                        <div class="toolbar-controls">
                            <label for="scheduleGroupSelect" class="sr-only">Guruhni tanlang</label>
                            <select id="scheduleGroupSelect" class="form-control">
                                <?php foreach ($groups as $grp): ?>
                                    <option value="<?= e($grp) ?>" <?= $grp === $initialGroup ? 'selected' : '' ?>>
                                        Guruh: <?= e($grp) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Hafta kuni</th>
                                    <th>Juftlik</th>
                                    <th>Vaqti</th>
                                    <th>Fan nomi</th>
                                    <th>O‘qituvchi</th>
                                    <th>Xona</th>
                                </tr>
                            </thead>
                            <tbody id="scheduleTableBody">
                                <?php if (empty($initialSchedules)): ?>
                                    <tr><td colspan="6" class="empty-cell">Tanlangan guruh uchun dars jadvali topilmadi.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($initialSchedules as $row): ?>
                                        <tr>
                                            <td><span class="day-badge"><?= e($row['day_of_week']) ?></span></td>
                                            <td><?= (int) $row['lesson_pair'] ?>-juftlik</td>
                                            <td><?= e($row['time_range']) ?></td>
                                            <td><strong><?= e($row['subject_name']) ?></strong></td>
                                            <td><?= e($row['teacher_name']) ?></td>
                                            <td><span class="room-badge"><?= e($row['room']) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: Akademik natijalar -->
                <div class="utility-panel" id="tab-results" hidden>
                    <div class="panel-toolbar">
                        <div class="toolbar-info">
                            <h3><i class="fa-solid fa-award"></i> Akademik o‘zlashtirish natijalari</h3>
                            <p>Namuna ma'lumotlar: talaba ID (masalan, <code>ST-250101</code>), ism yoki guruh bo‘yicha qidiring</p>
                        </div>
                        <div class="toolbar-controls">
                            <input type="search" id="resultsSearchInput" class="form-control" placeholder="ID, ism yoki guruh...">
                            <button type="button" id="resultsSearchBtn" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-magnifying-glass"></i> Qidirish
                            </button>
                        </div>
                    </div>

                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Talaba ID</th>
                                    <th>F.I.Sh.</th>
                                    <th>Guruh</th>
                                    <th>Fan</th>
                                    <th>Kredit</th>
                                    <th>Ball</th>
                                    <th>Baho</th>
                                </tr>
                            </thead>
                            <tbody id="resultsTableBody">
                                <?php if (empty($initialResults)): ?>
                                    <tr><td colspan="7" class="empty-cell">Natijalar topilmadi.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($initialResults as $res): ?>
                                        <tr>
                                            <td><code><?= e($res['student_code']) ?></code></td>
                                            <td><strong><?= e($res['student_name']) ?></strong></td>
                                            <td><?= e($res['group_name']) ?></td>
                                            <td><?= e($res['subject_name']) ?></td>
                                            <td><?= (int) $res['credits'] ?></td>
                                            <td><strong><?= (int) $res['score'] ?></strong> / 100</td>
                                            <td>
                                                <span class="grade-badge <?= ((int) $res['score'] >= 90) ? 'grade-high' : 'grade-good' ?>">
                                                    <?= e($res['grade_label']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 3: Elektron kutubxona -->
                <div class="utility-panel" id="tab-library" hidden>
                    <div class="panel-toolbar">
                        <div class="toolbar-info">
                            <h3><i class="fa-solid fa-book-open"></i> Elektron kutubxona katalogi</h3>
                            <p>Kitob nomi, muallif yoki yo‘nalish bo‘yicha qidiring</p>
                        </div>
                        <div class="toolbar-controls">
                            <select id="libraryCategorySelect" class="form-control">
                                <option value="Barchasi">Barcha yo‘nalishlar</option>
                                <?php foreach ($bookCategories as $cat): ?>
                                    <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="search" id="librarySearchInput" class="form-control" placeholder="Kitob yoki muallif...">
                            <button type="button" id="librarySearchBtn" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-magnifying-glass"></i> Topish
                            </button>
                        </div>
                    </div>

                    <div class="books-grid" id="booksGrid">
                        <?php foreach ($initialBooks as $book): ?>
                            <article class="book-card">
                                <div class="book-cover">
                                    <i class="fa-solid fa-book"></i>
                                    <span><?= e($book['file_format']) ?></span>
                                </div>
                                <div class="book-body">
                                    <span class="book-cat"><?= e($book['category']) ?></span>
                                    <h4><?= e($book['title']) ?></h4>
                                    <p class="book-author"><i class="fa-solid fa-user-pen"></i> <?= e($book['author']) ?></p>
                                    <p class="book-desc"><?= e($book['description'] ?? '') ?></p>
                                    <div class="book-meta">
                                        <span><?= (int) $book['pub_year'] ?>-yil</span>
                                        <span><?= (int) $book['pages'] ?> bet</span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- BIZ HAQIMIZDA -->
        <section class="section" id="about">
            <div class="container">
                <div class="section-title">
                    <span class="section-kicker">Biz haqimizda</span>
                    <h2>Raqamli ta'lim sari birgalikda</h2>
                    <p>Talaba va o‘qituvchilar uchun shaffof, tezkor hamda ishonchli elektron muhit</p>
                </div>

                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-card-icon"><i class="fa-solid fa-bullseye"></i></div>
                        <h3>Bizning maqsadimiz</h3>
                        <p>
                            Ta'lim jarayonlarini bosqichma-bosqich raqamlashtirish, talabalarga qulay onlayn xizmatlar yaratish va kerakli hujjat hamda ma'lumotlarni qisqa fursatda taqdim etish.
                        </p>
                    </div>
                    <div class="info-card info-card-gold">
                        <div class="info-card-icon"><i class="fa-solid fa-laptop-code"></i></div>
                        <h3>Bizning imkoniyatlar</h3>
                        <p>
                            Elektron xizmatlar, dars jadvali, akademik natijalar, elektron kutubxona resurslari, universitet yangiliklari va kuzatiladigan onlayn murojaatlarni yagona portal orqali taqdim etish.
                        </p>
                    </div>
                </div>

                <div class="steps-grid">
                    <div class="step-item">
                        <span class="step-num">01</span>
                        <h4>Xizmatni tanlang</h4>
                        <p>Ro‘yxatdan kerakli elektron xizmatni ochib, shartlar bilan tanishing.</p>
                    </div>
                    <div class="step-item">
                        <span class="step-num">02</span>
                        <h4>Ariza yuboring</h4>
                        <p>Qisqa shaklni to‘ldiring — ma'lumotlar xavfsiz tarzda bazaga saqlanadi.</p>
                    </div>
                    <div class="step-item">
                        <span class="step-num">03</span>
                        <h4>Kuzatuv kodi oling</h4>
                        <p>Har bir murojaatga noyob <code>OT-2026-XXXXX</code> raqami biriktiriladi.</p>
                    </div>
                    <div class="step-item">
                        <span class="step-num">04</span>
                        <h4>Holatni tekshiring</h4>
                        <p>Istalgan vaqtda kodingiz orqali javob holati va admin izohini ko‘ring.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- YANGILIKLAR -->
        <section class="section section-tinted" id="news">
            <div class="container">
                <div class="section-title">
                    <span class="section-kicker">Yangiliklar</span>
                    <h2>Yangiliklar va e'lonlar</h2>
                    <p>Universitet hayoti va raqamli xizmatlardagi so‘nggi yangiliklar</p>
                </div>

                <div class="news-grid">
                    <?php if (empty($newsList)): ?>
                        <p class="empty-cell">Hozircha e'lon qilingan yangiliklar mavjud emas.</p>
                    <?php else: ?>
                        <?php foreach ($newsList as $item): ?>
                            <article class="news-card">
                                <div class="news-card-head">
                                    <span class="news-badge"><?= e($item['category']) ?></span>
                                    <span class="news-date"><i class="fa-regular fa-calendar"></i> <?= e(formatUzDate((string) $item['published_at'])) ?></span>
                                </div>
                                <h3><?= e($item['title']) ?></h3>
                                <p><?= e($item['excerpt']) ?></p>
                                <a class="news-read-more" href="<?= e(url('news-detail.php?id=' . (int) $item['id'])) ?>">
                                    <span>To‘liq o‘qish</span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- ALOQA, ONLAYN MUROJAAT VA HOLAT TEKSHIRISH -->
        <section class="section" id="contact">
            <div class="container">
                <div class="section-title">
                    <span class="section-kicker">Aloqa</span>
                    <h2>Onlayn murojaat va bog‘lanish</h2>
                    <p>Xizmat bo‘yicha so‘rov yuboring yoki avvalgi murojaatingiz holatini tekshiring</p>
                </div>

                <div class="contact-grid">
                    <!-- Chap ustun: aloqa ma'lumotlari + ariza holatini tekshirish -->
                    <div class="contact-side">
                        <div class="contact-info-card">
                            <h3><i class="fa-solid fa-building-columns"></i> Aloqa ma'lumotlari</h3>
                            <div class="contact-detail">
                                <div class="contact-icon"><i class="fa-solid fa-location-dot"></i></div>
                                <div>
                                    <span>Manzil</span>
                                    <strong><?= e($settings['address'] ?? "Andijon shahri, Oliy ta'lim ko‘chasi, 1-uy") ?></strong>
                                </div>
                            </div>
                            <div class="contact-detail">
                                <div class="contact-icon"><i class="fa-solid fa-phone"></i></div>
                                <div>
                                    <span>Telefon</span>
                                    <strong><?= e($settings['phone_primary'] ?? '+998 (74) 200-00-00') ?></strong>
                                </div>
                            </div>
                            <div class="contact-detail">
                                <div class="contact-icon"><i class="fa-solid fa-envelope"></i></div>
                                <div>
                                    <span>Elektron pochta</span>
                                    <strong><?= e($settings['email'] ?? 'info@university.uz') ?></strong>
                                </div>
                            </div>
                            <div class="contact-detail">
                                <div class="contact-icon"><i class="fa-solid fa-clock"></i></div>
                                <div>
                                    <span>Ish vaqti</span>
                                    <strong><?= e($settings['work_hours'] ?? 'Dushanba – Juma: 09:00 – 18:00') ?></strong>
                                    <small><?= e($settings['weekend_note'] ?? 'Shanba – Yakshanba: dam olish kunlari') ?></small>
                                </div>
                            </div>
                        </div>

                        <div class="track-card">
                            <h3><i class="fa-solid fa-magnifying-glass"></i> Murojaat holatini tekshirish</h3>
                            <p>Ariza yuborilganda berilgan raqamni kiriting (masalan: <code>OT-2026-12345</code>)</p>
                            <form id="trackForm" class="track-form">
                                <input type="text" id="trackCodeInput" class="form-control" placeholder="OT-2026-XXXXX" maxlength="20" required>
                                <button type="submit" class="btn btn-primary btn-sm" id="trackBtn">
                                    Tekshirish
                                </button>
                            </form>
                            <div id="trackResult" class="track-result" hidden></div>
                        </div>
                    </div>

                    <!-- O'ng ustun: Onlayn murojaat shakli -->
                    <div class="form-card">
                        <h3><i class="fa-solid fa-paper-plane"></i> Onlayn murojaat yuborish</h3>
                        <p class="form-subtitle">Barcha ma'lumotlar xavfsiz himoyalangan va MySQL ma'lumotlar bazasida saqlanadi.</p>

                        <div id="requestFeedback" class="feedback-banner" role="alert" hidden></div>

                        <form id="requestForm" novalidate>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="reqFullName">F.I.Sh. <span class="req">*</span></label>
                                    <input type="text" id="reqFullName" name="full_name" class="form-control" placeholder="Masalan: Abdullayeva Mubinaxon" required>
                                </div>
                                <div class="form-group">
                                    <label for="reqPhone">Telefon raqami <span class="req">*</span></label>
                                    <input type="tel" id="reqPhone" name="phone" class="form-control" placeholder="+998 90 123 45 67" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="reqStudentId">Talaba ID (ixtiyoriy)</label>
                                    <input type="text" id="reqStudentId" name="student_id" class="form-control" placeholder="ST-250101">
                                </div>
                                <div class="form-group">
                                    <label for="reqGroup">Guruh nomi (ixtiyoriy)</label>
                                    <input type="text" id="reqGroup" name="group_name" class="form-control" placeholder="KI25-01">
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="reqService">Elektron xizmat turi <span class="req">*</span></label>
                                    <select id="reqService" name="service_id" class="form-control" required>
                                        <option value="">— Xizmatni tanlang —</option>
                                        <?php foreach ($services as $svc): ?>
                                            <option value="<?= (int) $svc['id'] ?>"><?= e($svc['title']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="reqEmail">Email (ixtiyoriy)</label>
                                    <input type="email" id="reqEmail" name="email" class="form-control" placeholder="talaba@university.uz">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="reqMessage">Murojaat mazmuni</label>
                                <textarea id="reqMessage" name="message" rows="4" class="form-control" placeholder="Murojaat, savol yoki ma'lumotnoma maqsadini qisqacha yozing..."></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block" id="requestSubmitBtn">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span>Murojaatni yuborish</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>

<?php require __DIR__ . '/includes/footer.php'; ?>
