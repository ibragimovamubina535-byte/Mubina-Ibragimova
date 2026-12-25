<?php
/**
 * Oliy Ta'lim Portal - Yangilik tafsilotlari sahifasi
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getInstance()->getConnection();
$contentRepo = new ContentRepository($pdo);
$settings = $contentRepo->getSettings();

$id = (int) ($_GET['id'] ?? 0);
$article = $id > 0 ? $contentRepo->findNewsById($id, true) : null;

$isSubPage = true;
$pageTitle = $article ? ($article['title'] . " | Oliy Ta'lim") : "Yangilik topilmadi | Oliy Ta'lim";

require __DIR__ . '/includes/header.php';
?>

<main class="section">
    <div class="container">
        <a href="<?= e(url('index.php')) ?>#news" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Barcha yangiliklarga qaytish
        </a>

        <?php if (!$article): ?>
            <div class="article-card article-empty">
                <h2>Yangilik topilmadi</h2>
                <p>Ushbu yangilik o‘chirilgan yoki hali e'lon qilinmagan bo‘lishi mumkin.</p>
                <a href="<?= e(url('index.php')) ?>" class="btn btn-primary">Bosh sahifaga qaytish</a>
            </div>
        <?php else: ?>
            <article class="article-card">
                <div class="news-card-head">
                    <span class="news-badge"><?= e($article['category']) ?></span>
                    <span class="news-date">
                        <i class="fa-regular fa-calendar"></i>
                        <?= e(formatUzDate((string) $article['published_at'])) ?>
                    </span>
                </div>
                <h1><?= e($article['title']) ?></h1>
                <p class="article-lead"><?= e($article['excerpt']) ?></p>
                <div class="article-body">
                    <?php
                    $paragraphs = preg_split('/\R{2,}/', trim((string) $article['content'])) ?: [];
                    foreach ($paragraphs as $p):
                        $p = trim($p);
                        if ($p !== ''):
                    ?>
                        <p><?= nl2br(e($p)) ?></p>
                    <?php
                        endif;
                    endforeach;
                    ?>
                </div>
            </article>
        <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
