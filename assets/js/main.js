/**
 * Oliy Ta'lim — Elektron Xizmatlar Portali
 * Xavfsiz DOM asosidagi frontend mantiq (innerHTML mutlaqo ishlatilmaydi!)
 */
(function () {
    'use strict';

    const cfg = window.PORTAL_CONFIG || {};
    const requestsApi = cfg.requestsApi || '/api/requests.php';
    const dataApi = cfg.dataApi || '/api/portal_data.php';
    let csrfToken = cfg.csrfToken || '';

    /* ---------- 1. Header scroll & Mobil menyu ---------- */
    const header = document.getElementById('mainHeader');
    const menuToggle = document.getElementById('menuToggle');
    const toggleIcon = document.getElementById('toggleIcon');
    const navLinks = document.getElementById('navLinks');

    window.addEventListener('scroll', function () {
        if (header) {
            header.classList.toggle('scrolled', window.scrollY > 10);
        }
    });

    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', function () {
            const isOpen = navLinks.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (toggleIcon) {
                toggleIcon.className = isOpen ? 'fa-solid fa-xmark' : 'fa-solid fa-bars';
            }
        });

        navLinks.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navLinks.classList.remove('open');
                menuToggle.setAttribute('aria-expanded', 'false');
                if (toggleIcon) {
                    toggleIcon.className = 'fa-solid fa-bars';
                }
            });
        });
    }

    /* ---------- 2. Xizmatlar kategoriya filtri ---------- */
    const filterPills = document.querySelectorAll('#serviceFilterPills .pill');
    const serviceCards = document.querySelectorAll('#servicesGrid .service-card');

    filterPills.forEach(function (pill) {
        pill.addEventListener('click', function () {
            const cat = pill.getAttribute('data-category') || 'all';
            filterPills.forEach(function (p) { p.classList.remove('active'); });
            pill.classList.add('active');

            serviceCards.forEach(function (card) {
                const cardCat = card.getAttribute('data-category') || '';
                card.classList.toggle('is-hidden', cat !== 'all' && cardCat !== cat);
            });
        });
    });

    /* ---------- 3. Xizmat tafsilotlari modali (safe DOM) ---------- */
    const modal = document.getElementById('serviceModal');
    const modalClose = document.getElementById('serviceModalClose');
    const modalDismiss = document.getElementById('serviceModalDismissBtn');
    const modalApplyBtn = document.getElementById('serviceModalApplyBtn');
    const modalIcon = document.getElementById('serviceModalIcon');
    const modalCategory = document.getElementById('serviceModalCategory');
    const modalTitle = document.getElementById('serviceModalTitle');
    const modalDesc = document.getElementById('serviceModalDesc');
    const modalTime = document.getElementById('serviceModalTime');
    const modalFee = document.getElementById('serviceModalFee');
    const modalDocs = document.getElementById('serviceModalDocs');
    const reqServiceSelect = document.getElementById('reqService');
    let activeServiceId = null;

    function openServiceModal(data) {
        if (!modal || !data) return;
        activeServiceId = data.id;

        if (modalIcon) {
            const safeIcon = /^fa-[a-z0-9-]+$/.test(data.icon || '') ? data.icon : 'fa-file-lines';
            modalIcon.className = 'fa-solid ' + safeIcon;
        }
        if (modalCategory) modalCategory.textContent = data.category || '';
        if (modalTitle) modalTitle.textContent = data.title || '';
        if (modalDesc) modalDesc.textContent = data.full_desc || '';
        if (modalTime) modalTime.textContent = data.processing_time || '1 ish kuni';
        if (modalFee) modalFee.textContent = data.fee_info || 'Bepul';

        if (modalDocs) {
            const lines = String(data.required_docs || '')
                .split(/\r?\n/)
                .map(function (s) { return s.trim(); })
                .filter(Boolean);
            const items = [];
            if (lines.length === 0) {
                const li = document.createElement('li');
                li.textContent = "Qo‘shimcha hujjat talab etilmaydi.";
                items.push(li);
            } else {
                lines.forEach(function (line) {
                    const li = document.createElement('li');
                    li.textContent = line;
                    items.push(li);
                });
            }
            modalDocs.replaceChildren.apply(modalDocs, items);
        }

        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    }

    function closeServiceModal() {
        if (!modal) return;
        modal.hidden = true;
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.service-link-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                const payload = JSON.parse(btn.getAttribute('data-service') || '{}');
                openServiceModal(payload);
            } catch (err) {
                console.error('Xizmat ma’lumotini o‘qishda xatolik:', err);
            }
        });
    });

    if (modalClose) modalClose.addEventListener('click', closeServiceModal);
    if (modalDismiss) modalDismiss.addEventListener('click', closeServiceModal);
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeServiceModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.hidden) {
            closeServiceModal();
        }
    });

    if (modalApplyBtn) {
        modalApplyBtn.addEventListener('click', function () {
            if (reqServiceSelect && activeServiceId) {
                reqServiceSelect.value = String(activeServiceId);
            }
            closeServiceModal();
            const contact = document.getElementById('contact');
            if (contact) contact.scrollIntoView({ behavior: 'smooth' });
        });
    }

    /* ---------- 4. Talaba kabineti tablari ---------- */
    const tabs = document.querySelectorAll('.utility-tab');
    const panels = {
        schedule: document.getElementById('tab-schedule'),
        results: document.getElementById('tab-results'),
        library: document.getElementById('tab-library')
    };

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            const target = tab.getAttribute('data-tab');
            tabs.forEach(function (t) { t.classList.remove('active'); });
            tab.classList.add('active');

            Object.keys(panels).forEach(function (key) {
                if (panels[key]) {
                    panels[key].hidden = (key !== target);
                    panels[key].classList.toggle('active', key === target);
                }
            });
        });
    });

    function createEmptyRow(colSpan, text) {
        const tr = document.createElement('tr');
        const td = document.createElement('td');
        td.colSpan = colSpan;
        td.className = 'empty-cell';
        td.textContent = text;
        tr.appendChild(td);
        return tr;
    }

    /* ---------- 4a. Dars jadvali (API orqali) ---------- */
    const scheduleSelect = document.getElementById('scheduleGroupSelect');
    const scheduleBody = document.getElementById('scheduleTableBody');

    async function loadSchedule(groupName) {
        if (!scheduleBody) return;
        scheduleBody.replaceChildren(createEmptyRow(6, 'Yuklanmoqda...'));
        try {
            const res = await fetch(dataApi + '?type=schedules&group=' + encodeURIComponent(groupName));
            const data = await res.json();
            if (!res.ok || !data.success || !Array.isArray(data.items) || data.items.length === 0) {
                scheduleBody.replaceChildren(createEmptyRow(6, 'Tanlangan guruh uchun dars jadvali topilmadi.'));
                return;
            }
            const rows = data.items.map(function (row) {
                const tr = document.createElement('tr');

                const tdDay = document.createElement('td');
                const daySpan = document.createElement('span');
                daySpan.className = 'day-badge';
                daySpan.textContent = row.day_of_week;
                tdDay.appendChild(daySpan);

                const tdPair = document.createElement('td');
                tdPair.textContent = row.lesson_pair + '-juftlik';

                const tdTime = document.createElement('td');
                tdTime.textContent = row.time_range;

                const tdSub = document.createElement('td');
                const strong = document.createElement('strong');
                strong.textContent = row.subject_name;
                tdSub.appendChild(strong);

                const tdTeacher = document.createElement('td');
                tdTeacher.textContent = row.teacher_name;

                const tdRoom = document.createElement('td');
                const roomSpan = document.createElement('span');
                roomSpan.className = 'room-badge';
                roomSpan.textContent = row.room;
                tdRoom.appendChild(roomSpan);

                tr.append(tdDay, tdPair, tdTime, tdSub, tdTeacher, tdRoom);
                return tr;
            });
            scheduleBody.replaceChildren.apply(scheduleBody, rows);
        } catch (err) {
            scheduleBody.replaceChildren(createEmptyRow(6, 'Jadvalni yuklashda xatolik yuz berdi.'));
        }
    }

    if (scheduleSelect) {
        scheduleSelect.addEventListener('change', function () {
            loadSchedule(scheduleSelect.value);
        });
    }

    /* ---------- 4b. Akademik natijalar qidiruvi ---------- */
    const resultsInput = document.getElementById('resultsSearchInput');
    const resultsBtn = document.getElementById('resultsSearchBtn');
    const resultsBody = document.getElementById('resultsTableBody');

    async function loadResults() {
        if (!resultsBody) return;
        const q = resultsInput ? resultsInput.value.trim() : '';
        resultsBody.replaceChildren(createEmptyRow(7, 'Qidirilmoqda...'));
        try {
            const res = await fetch(dataApi + '?type=results&q=' + encodeURIComponent(q));
            const data = await res.json();
            if (!res.ok || !data.success || !Array.isArray(data.items) || data.items.length === 0) {
                resultsBody.replaceChildren(createEmptyRow(7, 'Mos natijalar topilmadi.'));
                return;
            }
            const rows = data.items.map(function (item) {
                const tr = document.createElement('tr');

                const tdCode = document.createElement('td');
                const codeEl = document.createElement('code');
                codeEl.textContent = item.student_code;
                tdCode.appendChild(codeEl);

                const tdName = document.createElement('td');
                const nameStrong = document.createElement('strong');
                nameStrong.textContent = item.student_name;
                tdName.appendChild(nameStrong);

                const tdGroup = document.createElement('td');
                tdGroup.textContent = item.group_name;

                const tdSub = document.createElement('td');
                tdSub.textContent = item.subject_name;

                const tdCredits = document.createElement('td');
                tdCredits.textContent = String(item.credits);

                const tdScore = document.createElement('td');
                const scoreStrong = document.createElement('strong');
                scoreStrong.textContent = String(item.score);
                tdScore.append(scoreStrong, document.createTextNode(' / 100'));

                const tdGrade = document.createElement('td');
                const badge = document.createElement('span');
                badge.className = 'grade-badge ' + (Number(item.score) >= 90 ? 'grade-high' : 'grade-good');
                badge.textContent = item.grade_label;
                tdGrade.appendChild(badge);

                tr.append(tdCode, tdName, tdGroup, tdSub, tdCredits, tdScore, tdGrade);
                return tr;
            });
            resultsBody.replaceChildren.apply(resultsBody, rows);
        } catch (err) {
            resultsBody.replaceChildren(createEmptyRow(7, 'Natijalarni yuklashda xatolik yuz berdi.'));
        }
    }

    if (resultsBtn) resultsBtn.addEventListener('click', loadResults);
    if (resultsInput) {
        resultsInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                loadResults();
            }
        });
    }

    /* ---------- 4c. Elektron kutubxona qidiruvi ---------- */
    const libCat = document.getElementById('libraryCategorySelect');
    const libInput = document.getElementById('librarySearchInput');
    const libBtn = document.getElementById('librarySearchBtn');
    const booksGrid = document.getElementById('booksGrid');

    async function loadBooks() {
        if (!booksGrid) return;
        const q = libInput ? libInput.value.trim() : '';
        const cat = libCat ? libCat.value : 'Barchasi';
        const loading = document.createElement('p');
        loading.className = 'empty-cell';
        loading.textContent = 'Kitoblar qidirilmoqda...';
        booksGrid.replaceChildren(loading);

        try {
            const url = dataApi + '?type=books&category=' + encodeURIComponent(cat) + '&q=' + encodeURIComponent(q);
            const res = await fetch(url);
            const data = await res.json();
            if (!res.ok || !data.success || !Array.isArray(data.items) || data.items.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'empty-cell';
                empty.textContent = 'Mos adabiyotlar topilmadi.';
                booksGrid.replaceChildren(empty);
                return;
            }
            const cards = data.items.map(function (book) {
                const article = document.createElement('article');
                article.className = 'book-card';

                const cover = document.createElement('div');
                cover.className = 'book-cover';
                const icon = document.createElement('i');
                icon.className = 'fa-solid fa-book';
                const fmt = document.createElement('span');
                fmt.textContent = book.file_format;
                cover.append(icon, fmt);

                const body = document.createElement('div');
                body.className = 'book-body';

                const catEl = document.createElement('span');
                catEl.className = 'book-cat';
                catEl.textContent = book.category;

                const h4 = document.createElement('h4');
                h4.textContent = book.title;

                const author = document.createElement('p');
                author.className = 'book-author';
                const aIcon = document.createElement('i');
                aIcon.className = 'fa-solid fa-user-pen';
                author.append(aIcon, document.createTextNode(' ' + book.author));

                const desc = document.createElement('p');
                desc.className = 'book-desc';
                desc.textContent = book.description || '';

                const meta = document.createElement('div');
                meta.className = 'book-meta';
                const yr = document.createElement('span');
                yr.textContent = book.pub_year + '-yil';
                const pg = document.createElement('span');
                pg.textContent = book.pages + ' bet';
                meta.append(yr, pg);

                body.append(catEl, h4, author, desc, meta);
                article.append(cover, body);
                return article;
            });
            booksGrid.replaceChildren.apply(booksGrid, cards);
        } catch (err) {
            const errEl = document.createElement('p');
            errEl.className = 'empty-cell';
            errEl.textContent = 'Kutubxona ma’lumotini yuklashda xatolik.';
            booksGrid.replaceChildren(errEl);
        }
    }

    if (libBtn) libBtn.addEventListener('click', loadBooks);
    if (libCat) libCat.addEventListener('change', loadBooks);
    if (libInput) {
        libInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                loadBooks();
            }
        });
    }

    /* ---------- 5. Onlayn murojaat yuborish (POST + CSRF) ---------- */
    const requestForm = document.getElementById('requestForm');
    const requestSubmitBtn = document.getElementById('requestSubmitBtn');
    const requestFeedback = document.getElementById('requestFeedback');
    const heroRequestCount = document.getElementById('heroRequestCount');

    function showFeedback(type, message) {
        if (!requestFeedback) return;
        requestFeedback.className = 'feedback-banner ' + (type === 'success' ? 'is-success' : 'is-error');
        requestFeedback.textContent = message;
        requestFeedback.hidden = false;
    }

    if (requestForm) {
        requestForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!requestSubmitBtn) return;

            const payload = {
                csrf_token: csrfToken,
                full_name: (document.getElementById('reqFullName')?.value || '').trim(),
                phone: (document.getElementById('reqPhone')?.value || '').trim(),
                student_id: (document.getElementById('reqStudentId')?.value || '').trim(),
                group_name: (document.getElementById('reqGroup')?.value || '').trim(),
                service_id: Number(document.getElementById('reqService')?.value || 0),
                email: (document.getElementById('reqEmail')?.value || '').trim(),
                message: (document.getElementById('reqMessage')?.value || '').trim()
            };

            if (payload.full_name.length < 3 || !payload.phone || !payload.service_id) {
                showFeedback('error', 'Iltimos, F.I.Sh., telefon raqami va elektron xizmat turini to‘ldiring.');
                return;
            }

            requestSubmitBtn.disabled = true;
            const origText = requestSubmitBtn.textContent;
            requestSubmitBtn.textContent = 'Yuborilmoqda...';

            try {
                const res = await fetch(requestsApi, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();

                if (res.ok && data.success) {
                    showFeedback('success', data.message || 'Murojaatingiz muvaffaqiyatli yuborildi!');
                    requestForm.reset();
                    if (heroRequestCount) {
                        const current = parseInt(heroRequestCount.textContent || '0', 10);
                        heroRequestCount.textContent = String(current + 1);
                    }
                    const trackInput = document.getElementById('trackCodeInput');
                    if (trackInput && data.reference_code) {
                        trackInput.value = data.reference_code;
                    }
                } else {
                    showFeedback('error', data.message || 'Xatolik yuz berdi. Qayta urinib ko‘ring.');
                }
            } catch (err) {
                showFeedback('error', 'Server bilan bog‘lanib bo‘lmadi. Internet yoki XAMPP holatini tekshiring.');
            } finally {
                requestSubmitBtn.disabled = false;
                const ic = document.createElement('i');
                ic.className = 'fa-solid fa-paper-plane';
                const sp = document.createElement('span');
                sp.textContent = origText ? origText.trim() : 'Murojaatni yuborish';
                requestSubmitBtn.replaceChildren(ic, sp);
            }
        });
    }

    /* ---------- 6. Murojaat holatini tekshirish ---------- */
    const trackForm = document.getElementById('trackForm');
    const trackCodeInput = document.getElementById('trackCodeInput');
    const trackResult = document.getElementById('trackResult');

    if (trackForm && trackCodeInput && trackResult) {
        trackForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const code = trackCodeInput.value.trim();
            if (!code) return;

            trackResult.className = 'track-result';
            trackResult.textContent = 'Tekshirilmoqda...';
            trackResult.hidden = false;

            try {
                const res = await fetch(requestsApi + '?action=track&code=' + encodeURIComponent(code));
                const data = await res.json();
                if (!res.ok || !data.success || !data.item) {
                    trackResult.className = 'track-result is-error';
                    trackResult.textContent = data.message || 'Bunday raqamli murojaat topilmadi.';
                    return;
                }

                const item = data.item;
                const nodes = [];

                function addRow(label, value, badgeMeta) {
                    const row = document.createElement('div');
                    row.className = 'track-row';
                    const lbl = document.createElement('span');
                    lbl.textContent = label;
                    const val = document.createElement(badgeMeta ? 'span' : 'strong');
                    if (badgeMeta) {
                        val.className = 'track-status-pill';
                        val.style.color = badgeMeta.color;
                        val.style.background = badgeMeta.bg;
                    }
                    val.textContent = value;
                    row.append(lbl, val);
                    nodes.push(row);
                }

                addRow('Kod:', item.reference_code);
                addRow('Murojaatchi:', item.masked_name);
                addRow('Xizmat:', item.service_name);
                addRow('Holat:', item.status_label, { color: item.status_color, bg: item.status_bg });
                if (item.admin_note) {
                    addRow('Admin izohi:', item.admin_note);
                }
                trackResult.replaceChildren.apply(trackResult, nodes);
            } catch (err) {
                trackResult.className = 'track-result is-error';
                trackResult.textContent = 'Holatni tekshirishda xatolik yuz berdi.';
            }
        });
    }
})();
