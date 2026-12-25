<?php
/**
 * Oliy Ta'lim Portal - Header va Navbar
 */
$prefix = !empty($isSubPage) ? url('index.php') : '';
$phonePrimary = $settings['phone_primary'] ?? '+998 (74) 200-00-00';
$siteTitle = $settings['site_title'] ?? "Oliy Ta'lim";
$siteSubtitle = $settings['site_subtitle'] ?? 'Elektron xizmatlar portali';
?>
<!DOCTYPE html>
<html lang="uz">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Oliy ta'lim muassasasi talabalari va o‘qituvchilari uchun zamonaviy elektron xizmatlar portali.">
    <title><?= e($pageTitle ?? SITE_NAME) ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>

<body>

    <!-- TOP BAR -->
    <div class="topbar">
        <div class="container topbar-content">
            <div class="topbar-brand">
                <i class="fa-solid fa-building-columns"></i>
                <span><?= e($siteTitle) ?> — <?= e($siteSubtitle) ?></span>
            </div>
            <div class="topbar-links">
                <a href="<?= e($prefix) ?>#utilities"><i class="fa-solid fa-calendar-days"></i> Dars jadvali</a>
                <a href="<?= e($prefix) ?>#news"><i class="fa-solid fa-newspaper"></i> Yangiliklar</a>
                <a href="<?= e(url('admin/index.php')) ?>"><i class="fa-solid fa-shield-halved"></i> Admin panel</a>
                <span class="topbar-phone"><i class="fa-solid fa-phone"></i> <?= e($phonePrimary) ?></span>
            </div>
        </div>
    </div>

    <!-- NAVBAR (Frosted Glass) -->
    <header id="mainHeader">
        <div class="container navbar">
            <a href="<?= e($prefix ?: url('index.php')) ?>#home" class="logo">
                <div class="logo-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div class="logo-text">
                    <strong><?= e(strtoupper($siteTitle)) ?></strong>
                    <span><?= e(mb_strtoupper($siteSubtitle, 'UTF-8')) ?></span>
                </div>
            </a>

            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Menyuni ochish" aria-expanded="false">
                <i class="fa-solid fa-bars" id="toggleIcon"></i>
            </button>

            <ul class="nav-links" id="navLinks">
                <li><a href="<?= e($prefix) ?>#home"><i class="fa-solid fa-house-chimney"></i> Bosh sahifa</a></li>
                <li><a href="<?= e($prefix) ?>#services"><i class="fa-solid fa-cubes"></i> Xizmatlar</a></li>
                <li><a href="<?= e($prefix) ?>#utilities"><i class="fa-solid fa-layer-group"></i> Talaba kabineti</a></li>
                <li><a href="<?= e($prefix) ?>#about"><i class="fa-solid fa-landmark"></i> Biz haqimizda</a></li>
                <li><a href="<?= e($prefix) ?>#news"><i class="fa-solid fa-bullhorn"></i> Yangiliklar</a></li>
                <li><a href="<?= e($prefix) ?>#contact"><i class="fa-solid fa-envelope"></i> Aloqa</a></li>
                <li class="mobile-nav-cta-wrap">
                    <a href="<?= e($prefix) ?>#contact" class="mobile-nav-cta-btn">
                        <i class="fa-solid fa-paper-plane"></i> Onlayn murojaat
                    </a>
                </li>
            </ul>

            <a href="<?= e($prefix) ?>#contact" class="nav-button">
                <i class="fa-solid fa-paper-plane"></i>
                <span>Onlayn murojaat</span>
            </a>
        </div>
    </header>
