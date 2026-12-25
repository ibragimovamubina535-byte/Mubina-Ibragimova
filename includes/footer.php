<?php
/**
 * Oliy Ta'lim Portal - Footer
 */
$prefix = !empty($isSubPage) ? url('index.php') : '';
$siteTitle = $settings['site_title'] ?? "Oliy Ta'lim";
$siteSubtitle = $settings['site_subtitle'] ?? 'Elektron xizmatlar portali';
$address = $settings['address'] ?? "Andijon shahri, Oliy ta'lim ko‘chasi, 1-uy";
$phonePrimary = $settings['phone_primary'] ?? '+998 (74) 200-00-00';
$email = $settings['email'] ?? 'info@university.uz';
$footerCopy = $settings['footer_copy'] ?? "© 2026 Oliy ta'lim muassasasi — Elektron xizmatlar portali";
?>
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col footer-brand-col">
                    <div class="logo footer-logo">
                        <div class="logo-icon">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <div class="logo-text">
                            <strong><?= e(strtoupper($siteTitle)) ?></strong>
                            <span><?= e(mb_strtoupper($siteSubtitle, 'UTF-8')) ?></span>
                        </div>
                    </div>
                    <p class="footer-desc">
                        Talabalar, professor-o‘qituvchilar va abituriyentlar uchun raqamli ta'lim xizmatlari, dars jadvali, elektron kutubxona va onlayn murojaat tizimi.
                    </p>
                </div>

                <div class="footer-col">
                    <h4>Tezkor havolalar</h4>
                    <ul>
                        <li><a href="<?= e($prefix) ?>#home">Bosh sahifa</a></li>
                        <li><a href="<?= e($prefix) ?>#services">Elektron xizmatlar</a></li>
                        <li><a href="<?= e($prefix) ?>#utilities">Dars jadvali va kutubxona</a></li>
                        <li><a href="<?= e($prefix) ?>#about">Biz haqimizda</a></li>
                        <li><a href="<?= e($prefix) ?>#news">Yangiliklar</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Xizmatlar</h4>
                    <ul>
                        <li><a href="<?= e($prefix) ?>#services">Ma'lumotnoma olish</a></li>
                        <li><a href="<?= e($prefix) ?>#utilities">Akademik natijalar</a></li>
                        <li><a href="<?= e($prefix) ?>#services">Kontrakt to‘lovi</a></li>
                        <li><a href="<?= e($prefix) ?>#contact">Onlayn murojaat</a></li>
                        <li><a href="<?= e(url('admin/index.php')) ?>">Admin panel</a></li>
                    </ul>
                </div>

                <div class="footer-col">
                    <h4>Bog‘lanish</h4>
                    <ul class="footer-contact-list">
                        <li><i class="fa-solid fa-location-dot"></i> <span><?= e($address) ?></span></li>
                        <li><i class="fa-solid fa-phone"></i> <span><?= e($phonePrimary) ?></span></li>
                        <li><i class="fa-solid fa-envelope"></i> <span><?= e($email) ?></span></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p><?= e($footerCopy) ?> | Barcha huquqlar himoyalangan.</p>
                <p class="footer-tech">PHP OOP + MySQL (PDO) • Mustaqil ish loyihasi</p>
            </div>
        </div>
    </footer>

    <!-- Xizmat tafsilotlari modali (DOM / textContent bilan xavfsiz to'ldiriladi) -->
    <div class="modal-backdrop" id="serviceModal" hidden>
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="serviceModalTitle">
            <button class="modal-close" type="button" id="serviceModalClose" aria-label="Yopish">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <div class="modal-head">
                <div class="modal-icon" id="serviceModalIconWrap">
                    <i class="fa-solid fa-file-lines" id="serviceModalIcon"></i>
                </div>
                <div>
                    <span class="modal-badge" id="serviceModalCategory">Hujjatlar</span>
                    <h3 id="serviceModalTitle">Xizmat nomi</h3>
                </div>
            </div>
            <p class="modal-desc" id="serviceModalDesc"></p>

            <div class="modal-meta-grid">
                <div class="modal-meta-item">
                    <span><i class="fa-regular fa-clock"></i> Muddat</span>
                    <strong id="serviceModalTime">1 ish kuni</strong>
                </div>
                <div class="modal-meta-item">
                    <span><i class="fa-solid fa-wallet"></i> To‘lov</span>
                    <strong id="serviceModalFee">Bepul</strong>
                </div>
            </div>

            <div class="modal-docs-box">
                <h4><i class="fa-solid fa-list-check"></i> Kerakli ma'lumotlar / hujjatlar</h4>
                <ul id="serviceModalDocs"></ul>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-primary" id="serviceModalApplyBtn">
                    <i class="fa-solid fa-paper-plane"></i> Shu xizmat bo‘yicha murojaat yuborish
                </button>
                <button type="button" class="btn btn-outline" id="serviceModalDismissBtn">Yopish</button>
            </div>
        </div>
    </div>

    <script>
        window.PORTAL_CONFIG = {
            requestsApi: <?= json_encode(url('api/requests.php'), JSON_UNESCAPED_SLASHES) ?>,
            dataApi: <?= json_encode(url('api/portal_data.php'), JSON_UNESCAPED_SLASHES) ?>,
            csrfToken: <?= json_encode(Security::csrfToken(), JSON_UNESCAPED_SLASHES) ?>
        };
    </script>
    <script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>
