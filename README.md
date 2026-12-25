# Oliy Ta'lim — Elektron Xizmatlar Portali (PHP OOP + MySQL / XAMPP)

🌐 **Onlayn demo (GitHub Pages):** https://ibragimovamubina535-byte.github.io/Mubina-Ibragimova/  
*(Eslatma: GitHub Pages statik `index.html` demo rejimini ochadi; to‘liq PHP OOP + MySQL + Admin panel versiyasi XAMPP da `index.php` orqali ishlaydi.)*

Ushbu loyiha `mubinaxon.html` asosida **KUAF loyihasi arxitekturasiga mos ravishda** to‘liq **PHP OOP (PDO) + MySQL** tizimiga o‘tkazilgan mustaqil ish veb-ilovasidir.

## Imkoniyatlar

- **Zamonaviy Frontend (`index.php`, `news-detail.php`, `assets/css/style.css`, `assets/js/main.js`)**
  - Glassmorphism akademik dizayn, to‘liq moslashuvchan (mobil / planshet / kompyuter)
  - 6 ta asosiy elektron xizmat (kategoriya filtri + xavfsiz DOM tafsilotlar modali)
  - Interaktiv **Talaba yordamchi oynasi**:
    - Guruhlar bo‘yicha **Dars jadvali**
    - **Akademik natijalar** qidiruvi (namuna yozuvlar)
    - **Elektron kutubxona** qidiruv va kategoriya filtri
  - **Onlayn murojaat shakli** (MySQL bazasiga saqlash, `OT-2026-XXXXX` kuzatuv kodi berish)
  - **Murojaat holatini tekshirish** (ism qisman yashirilgan holda xavfsiz ko‘rsatiladi)
  - **XSS himoyasi:** JavaScriptda `innerHTML` ishlatilmaydi, faqat `createElement` / `textContent` / `replaceChildren`

- **PHP OOP Backend (`classes/`)**
  - `Database.php` — PDO Singleton (baza bo‘lmasa avtomatik yaratadi)
  - `Security.php` — XSS escape, CSRF token yaratish/tekshirish, JSON javob
  - `Auth.php` — Admin autentifikatsiya, sessiya va parol almashtirish
  - `DuplicateRequestException.php` — Takroriy faol murojaatlar uchun maxsus istisno (HTTP 409)
  - `ServiceRepository.php` — Elektron xizmatlar CRUD (bog‘langan murojaat bo‘lsa o‘chirishdan himoya)
  - `ServiceRequest.php` — Murojaatlar CRUD (qat'iy `+998 XX XXX XX XX` telefon validatsiyasi, `service_id` FK tekshiruvi, `uniq_active_phone_service` UNIQUE indeksi, `LIMIT/OFFSET` sahifalash, tranzaksiya + `SELECT ... FOR UPDATE`)
  - `ContentRepository.php` — Yangiliklar, dars jadvali, kutubxona, akademik natijalar va sozlamalar repository

- **REST API (`api/`)**
  - `api/requests.php` — `GET ?action=csrf`, `GET ?action=track&code=...`, `POST` (yangi murojaat), admin uchun `GET`, `PUT`, `PATCH`, `DELETE`
  - `api/portal_data.php` — Dars jadvali, elektron kutubxona va akademik natijalar uchun read-only JSON API

- **Admin Panel (`admin/`)**
  - `index.php` — Dashboard va statistika
  - `requests.php` — Murojaatlar filtri, qidiruv, sahifalash, holat/izoh yangilash va o‘chirish
  - `services.php` — Elektron xizmatlarni qo‘shish, faollashtirish/faolsizlantirish, xavfsiz o‘chirish
  - `news.php` — Yangilik va e'lonlarni boshqarish
  - `schedules.php` — Dars jadvali boshqaruvi
  - `library.php` — Elektron kutubxona katalogi boshqaruvi
  - `settings.php` — Sayt sozlamalari va admin parolini o‘zgartirish

## Administrator parolini sozlash

Loyihada standart (hardcoded) parol yo‘q:
1. Ilk bor ishga tushganda kuchli tasodifiy parol yaratiladi va bir marta `config/.initial_admin_password` fayliga yoziladi (`.htaccess` va `.gitignore` bilan himoyalangan).
2. Istalgan vaqt CLI orqali parolni yangilash mumkin:
   ```powershell
   C:\xampp\php\php.exe scripts/reset_admin.php admin "KuchliParol!2026"
   ```

## XAMPP da ishga tushirish

1. Loyiha `C:\xampp\htdocs\oliy_talim_portal` junction orqali ulangan.
2. XAMPP da **Apache** va **MySQL** xizmatlarini ishga tushiring.
3. Brauzerda oching:
   - Asosiy portal: `http://localhost/oliy_talim_portal/`
   - Admin panel: `http://localhost/oliy_talim_portal/admin/`
