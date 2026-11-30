(() => {
    /** Sol / alt menü okunmamış mesaj rozetleri */
    window.ttlSetNavBadge = function ttlSetNavBadge(key, count) {
        const n = Math.max(0, parseInt(String(count), 10) || 0);
        const label = n > 99 ? '99+' : String(n);
        document.querySelectorAll(`[data-nav-badge="${key}"]`).forEach((el) => {
            el.textContent = label;
            if (n < 1) el.setAttribute('hidden', '');
            else el.removeAttribute('hidden');
        });
    };

    window.ttlSetNavBadges = function ttlSetNavBadges(map) {
        if (!map || typeof map !== 'object') return;
        Object.keys(map).forEach((key) => {
            window.ttlSetNavBadge(key, map[key]);
        });
    };

    /** Öğrenci ödev/sınav süre noktaları: none | warn | urgent */
    window.ttlSetNavDeadline = function ttlSetNavDeadline(key, level) {
        const state = level === 'urgent' || level === 'warn' ? level : 'none';
        document.querySelectorAll(`[data-nav-deadline="${key}"]`).forEach((el) => {
            el.classList.toggle('is-warn', state === 'warn');
            el.classList.toggle('is-urgent', state === 'urgent');
            if (state === 'none') el.setAttribute('hidden', '');
            else el.removeAttribute('hidden');
            el.title = state === 'urgent'
                ? 'Son 30 dakika veya daha az'
                : (state === 'warn' ? 'Süresi 2 saat içinde bitiyor' : '');
        });
    };

    window.ttlSetNavDeadlines = function ttlSetNavDeadlines(map) {
        if (!map || typeof map !== 'object') return;
        Object.keys(map).forEach((key) => {
            window.ttlSetNavDeadline(key, map[key]);
        });
    };

    function initPanelNav() {
        const sidebar = document.getElementById('panel-sidebar');
        const overlay = document.getElementById('panel-overlay');
        const openBtn = document.getElementById('panel-menu-btn');
        const closeBtn = document.getElementById('panel-side-close');
        const bottomMenuBtn = document.getElementById('panel-bottom-menu');
        if (!sidebar || !overlay || !openBtn) return;
        if (openBtn.dataset.navBound === '1') return;
        openBtn.dataset.navBound = '1';

        const mq = window.matchMedia('(max-width: 1199px)');
        let openTimer = 0;

        function setOpen(open) {
            const next = !!open;
            document.body.classList.toggle('panel-nav-open', next);
            openBtn.setAttribute('aria-expanded', next ? 'true' : 'false');
            bottomMenuBtn?.setAttribute('aria-expanded', next ? 'true' : 'false');

            if (openTimer) {
                window.clearTimeout(openTimer);
                openTimer = 0;
            }

            if (next) {
                overlay.hidden = false;
                overlay.setAttribute('aria-hidden', 'false');
                // Force reflow so opacity transition runs
                void overlay.offsetWidth;
                overlay.classList.add('is-visible');
            } else {
                overlay.classList.remove('is-visible');
                overlay.setAttribute('aria-hidden', 'true');
                openTimer = window.setTimeout(() => {
                    if (!document.body.classList.contains('panel-nav-open')) {
                        overlay.hidden = true;
                    }
                    openTimer = 0;
                }, 240);
            }
        }

        function close() {
            setOpen(false);
        }

        function toggle(e) {
            e?.preventDefault?.();
            e?.stopPropagation?.();
            setOpen(!document.body.classList.contains('panel-nav-open'));
        }

        openBtn.addEventListener('click', toggle);
        bottomMenuBtn?.addEventListener('click', toggle);
        closeBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            close();
        });
        overlay.addEventListener('click', close);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') close();
        });

        const onMq = (e) => {
            if (!e.matches) close();
        };
        if (typeof mq.addEventListener === 'function') {
            mq.addEventListener('change', onMq);
        } else if (typeof mq.addListener === 'function') {
            mq.addListener(onMq);
        }

        // Ensure closed state on boot
        setOpen(false);
    }

    function initUploads() {
        document.querySelectorAll('.sp-upload-form input[type="file"]').forEach((input) => {
            const wrap = input.closest('.form-group');
            if (!wrap) return;
            const hint = document.createElement('span');
            hint.className = 'sp-file-name';
            hint.textContent = 'Dosya seçilmedi';
            wrap.appendChild(hint);
            input.addEventListener('change', () => {
                hint.textContent = input.files?.[0]?.name || 'Dosya seçilmedi';
            });
        });
    }

    function initExamTimer() {
        const player = document.getElementById('exam-player');
        const form = document.getElementById('exam-step-form');
        const valueEl = document.getElementById('exam-timer-value');
        const timedOutInput = document.getElementById('exam-timed-out');
        if (!player || !form || !valueEl) return;

        let left = Math.max(1, parseInt(player.dataset.seconds || '60', 10));
        const warnAt = Math.max(5, parseInt(player.dataset.warn || '10', 10));
        let submitted = false;

        function format(sec) {
            const m = Math.floor(sec / 60);
            const s = sec % 60;
            return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
        }

        function tick() {
            valueEl.textContent = format(left);
            player.classList.toggle('is-warn', left <= warnAt);
            if (left <= 0) {
                submitTimeout();
                return;
            }
            left -= 1;
            window.setTimeout(tick, 1000);
        }

        function submitTimeout() {
            if (submitted) return;
            submitted = true;
            if (timedOutInput) timedOutInput.value = '1';
            form.querySelectorAll('input[required], textarea[required]').forEach((el) => {
                el.removeAttribute('required');
            });
            valueEl.textContent = '00:00';
            player.classList.add('is-expired');
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }

        form.addEventListener('submit', () => {
            submitted = true;
        });

            valueEl.textContent = format(left);
        window.setTimeout(tick, 1000);
    }

    function readCalendarData() {
        const el = document.getElementById('pc-calendar-data');
        if (!el) return null;
        try {
            return JSON.parse(el.textContent || '{}');
        } catch (_) {
            return null;
        }
    }

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function buildMonthGrid(daysEl, year, month, selectedDate, classify, onSelect) {
        daysEl.innerHTML = '';
        const first = new Date(year, month, 1);
        const startOffset = (first.getDay() + 6) % 7;
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        for (let i = 0; i < startOffset; i++) {
            const empty = document.createElement('span');
            empty.className = 'pc-day is-empty';
            daysEl.appendChild(empty);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const dateStr = `${year}-${pad2(month + 1)}-${pad2(d)}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pc-day';
            btn.dataset.date = dateStr;
            btn.innerHTML = `<span>${d}</span>`;

            const marks = classify(dateStr) || {};
            Object.keys(marks).forEach((cls) => {
                if (cls !== 'count' && marks[cls]) btn.classList.add(cls);
            });

            if (dateStr === selectedDate) btn.classList.add('is-selected');

            const count = marks.count || 0;
            if (count > 0) {
                const badge = document.createElement('em');
                badge.textContent = String(count);
                btn.appendChild(badge);
            }

            btn.addEventListener('click', () => onSelect(dateStr));
            daysEl.appendChild(btn);
        }
    }

    function withQuery(base, params) {
        try {
            const url = new URL(base, window.location.origin);
            Object.entries(params).forEach(([k, v]) => {
                if (v === null || v === undefined || v === '') url.searchParams.delete(k);
                else url.searchParams.set(k, String(v));
            });
            return url.pathname + url.search + url.hash;
        } catch (_) {
            const qs = Object.entries(params)
                .filter(([, v]) => v !== null && v !== undefined && v !== '')
                .map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(String(v))}`)
                .join('&');
            return qs ? `${base}${base.includes('?') ? '&' : '?'}${qs}` : base;
        }
    }

    function initAvailabilityCalendar(board, data) {
        const monthLabel = document.getElementById('pc-month-label');
        const daysEl = document.getElementById('pc-days');
        const prevBtn = document.getElementById('pc-prev');
        const nextBtn = document.getElementById('pc-next');
        const dayTitle = document.getElementById('pc-day-title');
        const dayHint = document.getElementById('pc-day-hint');
        const dayDate = document.getElementById('pc-day-date');
        const slotGrid = document.getElementById('pc-slot-grid');
        const dayActions = document.getElementById('pc-day-actions');
        if (!monthLabel || !daysEl) return;

        const monthNames = data.monthLabels || {};
        const weekdayLabels = data.weekdayLabels || {};
        let selected = board.dataset.selected || '';
        const seed = selected || data.today || new Date().toISOString().slice(0, 10);
        let viewYear = Number(seed.slice(0, 4));
        let viewMonth = Number(seed.slice(5, 7)) - 1;

        function activeTimesFor(dateStr) {
            if ((data.blockedDates || []).includes(dateStr)) return [];
            if (Object.prototype.hasOwnProperty.call(data.dateSlots || {}, dateStr)) {
                return data.dateSlots[dateStr] || [];
            }
            if ((data.openByDate || {})[dateStr]) return data.openByDate[dateStr];
            const dt = new Date(`${dateStr}T12:00:00`);
            const iso = dt.getDay() === 0 ? 7 : dt.getDay();
            if ((data.workingDays || []).includes(iso)) return data.defaultSlots || [];
            return [];
        }

        function classify(dateStr) {
            const booked = (data.bookingsByDate || {})[dateStr] || [];
            const activeBooked = booked.filter((b) => b.status !== 'cancelled');
            const blocked = (data.blockedDates || []).includes(dateStr);
            const openTimes = activeTimesFor(dateStr);
            return {
                'is-open': !blocked && openTimes.length > 0,
                'is-blocked': blocked,
                'is-booked': activeBooked.length > 0,
                'is-today': dateStr === data.today,
                count: activeBooked.length,
            };
        }

        function renderEditor(dateStr) {
            selected = dateStr;
            board.dataset.selected = dateStr;
            if (dayDate) dayDate.value = dateStr;

            if (!dateStr) {
                if (dayTitle) dayTitle.textContent = 'Bir gün seçin';
                if (dayHint) dayHint.textContent = 'Takvimden bir güne tıklayın; sitede gösterilecek saatleri işaretleyin.';
                slotGrid?.setAttribute('hidden', '');
                dayActions?.setAttribute('hidden', '');
                return;
            }

            const dt = new Date(`${dateStr}T12:00:00`);
            const iso = dt.getDay() === 0 ? 7 : dt.getDay();
            const label = `${weekdayLabels[iso] || ''} ${pad2(dt.getDate())}.${pad2(dt.getMonth() + 1)}.${dt.getFullYear()}`;
            if (dayTitle) dayTitle.textContent = label.trim();
            if (dayHint) {
                dayHint.textContent = (data.blockedDates || []).includes(dateStr)
                    ? 'Bu gün kapalı. Saat seçip kaydederek tekrar açabilirsiniz.'
                    : 'İşaretlediğiniz saatler sitedeki randevu takviminde görünür.';
            }

            const selectedTimes = new Set(activeTimesFor(dateStr));
            slotGrid?.querySelectorAll('input[type="checkbox"]').forEach((input) => {
                input.checked = selectedTimes.has(input.value);
            });
            slotGrid?.removeAttribute('hidden');
            dayActions?.removeAttribute('hidden');
        }

        function render() {
            const name = monthNames[viewMonth + 1] || '';
            monthLabel.textContent = `${name} ${viewYear}`;
            buildMonthGrid(daysEl, viewYear, viewMonth, selected, classify, (dateStr) => {
                renderEditor(dateStr);
                render();
            });
        }

        prevBtn?.addEventListener('click', () => {
            viewMonth -= 1;
            if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
            render();
        });
        nextBtn?.addEventListener('click', () => {
            viewMonth += 1;
            if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
            render();
        });

        renderEditor(selected);
        render();
    }

    function initBookingCalendar(board, data) {
        const monthLabel = document.getElementById('pc-month-label');
        const daysEl = document.getElementById('pc-days');
        const prevBtn = document.getElementById('pc-prev');
        const nextBtn = document.getElementById('pc-next');
        const dayTitle = document.getElementById('pc-booking-day-title');
        const dayBody = document.getElementById('pc-booking-day-body');
        if (!monthLabel || !daysEl) return;

        const monthNames = data.monthLabels || {};
        const statusLabels = data.statusLabels || {};
        const listBase = board.dataset.listBase || '';
        let selected = board.dataset.selected || '';
        const seed = selected || data.today || new Date().toISOString().slice(0, 10);
        let viewYear = Number(seed.slice(0, 4));
        let viewMonth = Number(seed.slice(5, 7)) - 1;

        function classify(dateStr) {
            const booked = (data.bookingsByDate || {})[dateStr] || [];
            const active = booked.filter((b) => b.status !== 'cancelled');
            const pending = active.some((b) => b.status === 'pending');
            const confirmed = active.some((b) => b.status === 'confirmed');
            const overdue = active.some((b) => !!b.overdue);
            const open = Boolean((data.openByDate || {})[dateStr]?.length);
            return {
                'is-open': open && active.length === 0,
                'is-overdue': overdue,
                'is-pending': pending && !overdue,
                'is-confirmed': confirmed && !pending && !overdue,
                'is-booked': active.length > 0,
                'is-today': dateStr === data.today,
                count: active.length,
            };
        }

        function dayUrl(dateStr, extra) {
            return withQuery(listBase, Object.assign({ gun: dateStr, yeni: null }, extra || {}));
        }

        function detailUrl(id) {
            const clean = listBase.split('?')[0].replace(/\/$/, '');
            // route-based URL
            try {
                const url = new URL(listBase, window.location.origin);
                const route = url.searchParams.get('route') || '';
                if (route) {
                    url.searchParams.set('route', `${route.replace(/\/$/, '')}/${id}`);
                    url.searchParams.delete('gun');
                    url.searchParams.delete('durum');
                    url.searchParams.delete('yeni');
                    return url.pathname + url.search;
                }
            } catch (_) {}
            return `${clean}/${encodeURIComponent(id)}`;
        }

        function renderSummary(dateStr) {
            if (!dayBody) return;
            if (dayBody.dataset.serverRendered === '1' && dateStr && dateStr === (board.dataset.selected || '')) {
                return;
            }
            if (!dateStr) {
                if (dayTitle) dayTitle.textContent = 'Gün özeti';
                dayBody.innerHTML = '<p class="panel-muted">Takvimden bir güne tıklayarak o günün randevularını listeleyin.</p>';
                return;
            }
            const items = (data.bookingsByDate || {})[dateStr] || [];
            if (dayTitle) dayTitle.textContent = dateStr;
            if (!items.length) {
                dayBody.innerHTML = `
                    <p class="panel-muted">Bu günde randevu yok.</p>
                    <div class="pc-day-actions">
                        <a class="btn btn-primary btn-sm" href="${withQuery(listBase, { gun: dateStr, yeni: '1' })}">Bu güne randevu ver</a>
                        <a class="btn btn-outline btn-sm" href="${withQuery(listBase, { gun: null, yeni: null })}">Tüm günler</a>
                    </div>`;
                return;
            }
            const html = items.map((b) => {
                const done = b.status === 'completed';
                const overdue = !!b.overdue;
                const note = String(b.internal_note || '');
                const title = String(b.name || 'Randevu');
                const cls = `pc-mini-item${done ? ' is-completed' : ''}${overdue ? ' is-overdue' : ''}`;
                const overdueLabel = overdue ? ' · <em class="pc-overdue-label">Süresi geçti</em>' : '';
                return `
                <div class="${cls}">
                    <a class="pc-mini-item-main" href="${detailUrl(b.id)}">
                        <strong>${b.time} · ${escapeHtml(b.name)}</strong>
                        <span>${escapeHtml(statusLabels[b.status] || b.status)} · ${b.source === 'panel' ? 'Panel' : 'Site'}${overdueLabel}</span>
                    </a>
                    <button type="button" class="btn btn-outline btn-sm ap-note-btn" data-ap-note
                        data-title="${escapeHtml(title)}" data-note="${escapeHtml(note)}">Bilgi</button>
                </div>`;
            }).join('');
            dayBody.innerHTML = `<div class="pc-mini-list">${html}</div>
                <div class="pc-day-actions" style="margin-top:0.75rem">
                    <a class="btn btn-outline btn-sm" href="${dayUrl(dateStr)}">Listede göster</a>
                    <a class="btn btn-primary btn-sm" href="${withQuery(listBase, { gun: dateStr, yeni: '1' })}">Randevu ver</a>
                </div>`;
        }

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function render() {
            const name = monthNames[viewMonth + 1] || '';
            monthLabel.textContent = `${name} ${viewYear}`;
            buildMonthGrid(daysEl, viewYear, viewMonth, selected, classify, (dateStr) => {
                selected = dateStr;
                renderSummary(dateStr);
                render();
                window.location.href = dayUrl(dateStr);
            });
        }

        prevBtn?.addEventListener('click', () => {
            viewMonth -= 1;
            if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
            render();
        });
        nextBtn?.addEventListener('click', () => {
            viewMonth += 1;
            if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
            render();
        });

        renderSummary(selected);
        render();
    }

    function initListFilters() {
        const availFilter = document.getElementById('pc-list-filter');
        const availMonth = document.getElementById('pc-list-month');
        const availTable = document.getElementById('pc-avail-table');
        const availEmpty = document.getElementById('pc-list-empty');

        if (availTable && availMonth) {
            const months = new Set();
            availTable.querySelectorAll('.pc-list-row').forEach((row) => {
                const m = row.dataset.month;
                if (m) months.add(m);
            });
            [...months].sort().forEach((m) => {
                const opt = document.createElement('option');
                opt.value = m;
                const [y, mo] = m.split('-');
                opt.textContent = `${mo}.${y}`;
                availMonth.appendChild(opt);
            });

            const apply = () => {
                const q = (availFilter?.value || '').trim().toLocaleLowerCase('tr');
                const month = availMonth.value;
                let visible = 0;
                availTable.querySelectorAll('.pc-list-row').forEach((row) => {
                    const okMonth = !month || row.dataset.month === month;
                    const okSearch = !q || (row.dataset.search || '').includes(q);
                    const show = okMonth && okSearch;
                    row.hidden = !show;
                    if (show) visible += 1;
                });
                if (availEmpty) availEmpty.hidden = visible > 0;
            };
            availFilter?.addEventListener('input', apply);
            availMonth.addEventListener('change', apply);
        }

        const bookingSearch = document.getElementById('pc-booking-search');
        const bookingTable = document.getElementById('pc-booking-table');
        const bookingEmpty = document.getElementById('pc-booking-empty');
        if (bookingSearch && bookingTable) {
            bookingSearch.addEventListener('input', () => {
                const q = bookingSearch.value.trim().toLocaleLowerCase('tr');
                let visible = 0;
                bookingTable.querySelectorAll('.pc-booking-row').forEach((row) => {
                    const show = !q || (row.dataset.search || '').includes(q);
                    row.hidden = !show;
                    if (show) visible += 1;
                });
                if (bookingEmpty) bookingEmpty.hidden = visible > 0;
            });
        }
    }

    function initCreateSlotPicker() {
        const form = document.getElementById('pc-create-form');
        const dateInput = document.getElementById('create-date');
        const timeInput = document.getElementById('create-time');
        const trigger = document.getElementById('create-time-trigger');
        const triggerLabel = document.getElementById('pc-time-trigger-label');
        const slotsWrap = document.getElementById('pc-create-slots-wrap');
        const slotsEl = document.getElementById('pc-create-slots');
        const hintEl = document.getElementById('pc-create-slots-hint');
        const dataEl = document.getElementById('pc-create-slot-data');
        if (!form || !dateInput || !timeInput || !trigger || !slotsEl || !slotsWrap || !dataEl) return;

        let data = {};
        try {
            data = JSON.parse(dataEl.textContent || '{}');
        } catch (_) {
            data = {};
        }

        let selectedTime = form.dataset.selectedTime || timeInput.value || '';
        let open = false;

        function slotsForDate(dateStr) {
            if (!dateStr) return [];
            if ((data.blockedDates || []).includes(dateStr)) return [];
            if (Object.prototype.hasOwnProperty.call(data.dateSlots || {}, dateStr)) {
                return data.dateSlots[dateStr] || [];
            }
            const dt = new Date(`${dateStr}T12:00:00`);
            if (Number.isNaN(dt.getTime())) return [];
            const iso = dt.getDay() === 0 ? 7 : dt.getDay();
            if ((data.workingDays || []).map(Number).includes(iso)) {
                return data.defaultSlots || [];
            }
            return [];
        }

        function isTaken(dateStr, time) {
            return (data.plannedTimes || []).includes(`${dateStr}|${time}`);
        }

        function updateTrigger() {
            if (selectedTime) {
                triggerLabel.textContent = selectedTime;
                trigger.classList.remove('is-placeholder');
            } else {
                triggerLabel.textContent = 'Saat seçin';
                trigger.classList.add('is-placeholder');
            }
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            slotsWrap.hidden = !open;
        }

        function setOpen(next) {
            open = next;
            updateTrigger();
            if (open) renderSlots();
        }

        function renderSlots() {
            const dateStr = dateInput.value;
            const times = slotsForDate(dateStr);
            slotsEl.innerHTML = '';
            slotsEl.classList.remove('is-invalid');

            if (!dateStr) {
                if (hintEl) {
                    hintEl.hidden = false;
                    hintEl.textContent = 'Önce tarih seçin, sonra saat listesinden seçim yapın.';
                }
                return;
            }

            if (!times.length) {
                const musaitlikUrl = form.dataset.musaitlikUrl || '#';
                if (hintEl) {
                    hintEl.hidden = false;
                    hintEl.innerHTML = 'Bu gün için müsait saat yok. <a href="' + musaitlikUrl + '">Müsaitlik</a> sayfasından saat açın.';
                }
                return;
            }

            if (hintEl) {
                hintEl.hidden = false;
                hintEl.textContent = 'Listeden bir saate tıklayın.';
            }

            if (selectedTime && (!times.includes(selectedTime) || isTaken(dateStr, selectedTime))) {
                selectedTime = '';
                timeInput.value = '';
                updateTrigger();
            }

            times.forEach((time) => {
                const taken = isTaken(dateStr, time);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'pc-create-slot';
                btn.setAttribute('role', 'option');
                btn.dataset.time = time;
                btn.innerHTML = taken
                    ? `<span>${time}</span><small>Dolu</small>`
                    : `<span>${time}</span><small>Müsait</small>`;

                if (taken) {
                    btn.classList.add('is-taken');
                    btn.disabled = true;
                } else if (time === selectedTime) {
                    btn.classList.add('is-selected');
                    btn.setAttribute('aria-selected', 'true');
                }

                if (!taken) {
                    btn.addEventListener('click', () => {
                        selectedTime = time;
                        timeInput.value = time;
                        setOpen(false);
                        updateTrigger();
                    });
                }

                slotsEl.appendChild(btn);
            });

            if (selectedTime) {
                timeInput.value = selectedTime;
            }
        }

        trigger.addEventListener('click', () => {
            if (!dateInput.value) {
                setOpen(true);
                if (hintEl) {
                    hintEl.hidden = false;
                    hintEl.textContent = 'Önce tarih seçin, sonra saat listesinden seçim yapın.';
                }
                dateInput.focus();
                return;
            }
            setOpen(!open);
        });

        dateInput.addEventListener('change', () => {
            selectedTime = '';
            timeInput.value = '';
            updateTrigger();
            if (open) renderSlots();
        });

        form.addEventListener('submit', (e) => {
            if (!timeInput.value) {
                e.preventDefault();
                setOpen(true);
                if (hintEl) {
                    hintEl.hidden = false;
                    hintEl.textContent = 'Lütfen listeden bir müsait saat seçin.';
                }
                slotsEl.classList.add('is-invalid');
            }
        });

        updateTrigger();
        if (selectedTime) {
            timeInput.value = selectedTime;
        }
    }

    function initPanelCalendars() {
        const data = readCalendarData();
        if (!data) {
            initCreateSlotPicker();
            initListFilters();
            return;
        }
        const availBoard = document.getElementById('pc-avail-board');
        const bookingBoard = document.getElementById('pc-booking-board');
        if (availBoard) initAvailabilityCalendar(availBoard, data);
        if (bookingBoard) initBookingCalendar(bookingBoard, data);
        initCreateSlotPicker();
        initListFilters();
    }

    function initConfirmDialog() {
        const overlay = document.getElementById('panel-confirm-overlay');
        const msgEl = document.getElementById('panel-confirm-message');
        const okBtn = document.getElementById('panel-confirm-ok');
        const cancelBtn = document.getElementById('panel-confirm-cancel');
        if (!overlay || !msgEl || !okBtn || !cancelBtn) return;

        const DESTRUCTIVE_LABELS = [
            'sil',
            'kaldır',
            'yayından al',
            'öğrenciyi sil',
            'öğretmeni sil',
            'reddet',
            'günü kapat',
            'iptal et',
            'soruyu sil',
            'kesiti sil',
            'kategoriyi sil',
        ];

        let pendingConfirm = null;
        let lastFocus = null;

        function normalizeLabel(text) {
            return String(text || '')
                .replace(/\s+/g, ' ')
                .trim()
                .toLocaleLowerCase('tr-TR');
        }

        function defaultMessage(label) {
            if (label.includes('yayından')) return 'Bu içeriği yayından almak istediğinize emin misiniz?';
            if (label.includes('kaldır')) return 'Bu atamayı kaldırmak istediğinize emin misiniz?';
            if (label.includes('reddet')) return 'Bu talebi reddetmek istediğinize emin misiniz?';
            if (label.includes('kapat')) return 'Bu günü kapatmak istediğinize emin misiniz?';
            if (label.includes('iptal')) return 'Bu işlemi iptal etmek istediğinize emin misiniz?';
            if (label.includes('sil')) return 'Bu kaydı silmek istediğinize emin misiniz?';
            return 'Bu işlemi gerçekleştirmek istediğinize emin misiniz?';
        }

        function defaultOkLabel(label) {
            if (label.includes('yayından')) return 'Yayından al';
            if (label.includes('kaldır')) return 'Kaldır';
            if (label.includes('reddet')) return 'Reddet';
            if (label.includes('kapat')) return 'Kapat';
            if (label.includes('iptal')) return 'İptal et';
            if (label.includes('sil')) return 'Sil';
            return 'Onayla';
        }

        function controlLabel(el) {
            if (!(el instanceof HTMLElement)) return '';
            return normalizeLabel(el.getAttribute('aria-label') || el.getAttribute('value') || el.textContent || '');
        }

        function needsConfirm(el) {
            if (!(el instanceof HTMLElement)) return false;
            if (el.hasAttribute('data-no-confirm')) return false;
            if (el.hasAttribute('data-confirm')) return true;
            if (el.id === 'panel-confirm-ok' || el.id === 'panel-confirm-cancel') return false;
            if (el.tagName !== 'BUTTON' && el.tagName !== 'INPUT') return false;
            const type = (el.getAttribute('type') || (el.tagName === 'BUTTON' ? 'submit' : '')).toLowerCase();
            if (type === 'button' || type === 'reset') return false;
            const label = controlLabel(el);
            if (!label) return false;
            return DESTRUCTIVE_LABELS.some((item) => label === item || label.startsWith(item + ' '));
        }

        function closeModal() {
            overlay.classList.remove('is-open');
            overlay.hidden = true;
            document.body.classList.remove('panel-confirm-open');
            pendingConfirm = null;
            if (lastFocus && typeof lastFocus.focus === 'function') {
                try { lastFocus.focus(); } catch (_) {}
            }
            lastFocus = null;
        }

        function openModal(message, okLabel, onConfirm, titleText) {
            lastFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            pendingConfirm = onConfirm;
            const titleEl = document.getElementById('panel-confirm-title');
            if (titleEl) titleEl.textContent = titleText || 'Emin misiniz?';
            msgEl.textContent = message;
            okBtn.textContent = okLabel || 'Onayla';
            overlay.hidden = false;
            document.body.classList.add('panel-confirm-open');
            requestAnimationFrame(() => overlay.classList.add('is-open'));
            okBtn.focus();
        }

        /** Panel içi onay popup’ı (window.confirm yerine) */
        window.ttlConfirm = function ttlConfirm(message, okLabel, onConfirm, titleText) {
            openModal(
                message || 'Bu işlemi gerçekleştirmek istediğinize emin misiniz?',
                okLabel || 'Onayla',
                () => {
                    closeModal();
                    if (typeof onConfirm === 'function') onConfirm();
                },
                titleText || 'Emin misiniz?'
            );
        };

        function resolveConfirmMessage(el, form) {
            const fromEl = (el && el.getAttribute('data-confirm')) || '';
            const fromForm = (form && form.getAttribute('data-confirm')) || '';
            const custom = String(fromEl || fromForm).trim();
            if (custom) return custom;
            return defaultMessage(controlLabel(el));
        }

        function resolveOkLabel(el, form) {
            const fromEl = (el && el.getAttribute('data-confirm-action')) || '';
            const fromForm = (form && form.getAttribute('data-confirm-action')) || '';
            const custom = String(fromEl || fromForm).trim();
            if (custom) return custom;
            return defaultOkLabel(controlLabel(el));
        }

        function proceedForm(form, submitter) {
            form.setAttribute('data-confirm-armed', '1');
            if (submitter instanceof HTMLElement) {
                submitter.setAttribute('data-confirm-armed', '1');
            }
            if (typeof form.requestSubmit === 'function') {
                try {
                    if (submitter) form.requestSubmit(submitter);
                    else form.requestSubmit();
                    return;
                } catch (_) {}
            }
            HTMLFormElement.prototype.submit.call(form);
        }

        // Asıl koruma: form submit
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.getAttribute('data-confirm-armed') === '1') {
                form.removeAttribute('data-confirm-armed');
                return;
            }

            const submitter = e.submitter instanceof HTMLElement
                ? e.submitter
                : form.querySelector('button[type="submit"][data-confirm], button[data-confirm], input[type="submit"][data-confirm], button[type="submit"], input[type="submit"]');

            if (!needsConfirm(submitter) && !form.hasAttribute('data-confirm')) return;

            e.preventDefault();
            e.stopImmediatePropagation();

            const target = needsConfirm(submitter) ? submitter : form;
            openModal(
                resolveConfirmMessage(target, form),
                resolveOkLabel(target, form),
                () => {
                    closeModal();
                    proceedForm(form, needsConfirm(submitter) ? submitter : null);
                }
            );
        }, true);

        // Tıklamada da yakala (bazı tarayıcılarda submit’ten önce)
        document.addEventListener('click', (e) => {
            const raw = e.target;
            if (!(raw instanceof Element)) return;
            if (raw.closest('#panel-confirm-overlay')) return;

            const el = raw.closest('button, input[type="submit"]');
            if (!el || !needsConfirm(el)) return;
            if (el.getAttribute('data-confirm-armed') === '1') {
                el.removeAttribute('data-confirm-armed');
                return;
            }

            const form = (el instanceof HTMLButtonElement || el instanceof HTMLInputElement) && el.form
                ? el.form
                : el.closest('form');
            if (!form) return;

            e.preventDefault();
            e.stopImmediatePropagation();

            openModal(
                resolveConfirmMessage(el, form),
                resolveOkLabel(el, form),
                () => {
                    closeModal();
                    proceedForm(form, el);
                }
            );
        }, true);

        okBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            if (typeof pendingConfirm === 'function') pendingConfirm();
        });
        cancelBtn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            closeModal();
        });
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) closeModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !overlay.hidden) {
                e.preventDefault();
                closeModal();
            }
        });
    }

    function initAppointmentNotePopup() {
        const overlay = document.getElementById('panel-note-overlay');
        const titleEl = document.getElementById('panel-note-title');
        const bodyEl = document.getElementById('panel-note-body');
        const closeBtn = document.getElementById('panel-note-close');
        if (!overlay || !bodyEl || !closeBtn) return;

        function close() {
            overlay.classList.remove('is-open');
            overlay.hidden = true;
            document.body.classList.remove('panel-confirm-open');
        }

        function open(title, note) {
            if (titleEl) {
                titleEl.textContent = title ? `İç not · ${title}` : 'İç not';
            }
            const text = String(note || '').trim();
            if (text === '') {
                bodyEl.innerHTML = '<p class="panel-muted" style="margin:0;">Bu randevu için iç not yazılmamış.</p>';
            } else {
                bodyEl.textContent = text;
            }
            overlay.hidden = false;
            requestAnimationFrame(() => overlay.classList.add('is-open'));
            document.body.classList.add('panel-confirm-open');
            closeBtn.focus();
        }

        document.addEventListener('click', (e) => {
            const btn = e.target instanceof Element ? e.target.closest('[data-ap-note]') : null;
            if (!btn) return;
            e.preventDefault();
            e.stopPropagation();
            open(btn.getAttribute('data-title') || '', btn.getAttribute('data-note') || '');
        });

        closeBtn.addEventListener('click', (e) => {
            e.preventDefault();
            close();
        });
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) close();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !overlay.hidden) {
                e.preventDefault();
                close();
            }
        });
    }

    function initLiveChat() {
        const app = document.getElementById('chat-app');
        if (!app || app.dataset.chatLive !== '1') return;

        const api = app.dataset.chatApi || '';
        const role = app.dataset.chatRole || '';
        const channel = app.dataset.chatChannel || 'default';
        const section = app.dataset.chatSection || 'mesajlar';
        const meId = parseInt(app.dataset.chatMe || '0', 10);
        let peerId = parseInt(app.dataset.chatPeer || '0', 10);
        let afterId = parseInt(app.dataset.chatAfter || '0', 10);
        const csrf = app.dataset.chatCsrf || '';
        if (!api || !role || meId < 1) return;

        const thread = document.getElementById('chat-thread');
        const form = document.getElementById('chat-compose');
        const bodyInput = document.getElementById('chat-body');
        const fileInput = document.getElementById('chat-attach');
        const filePreview = document.getElementById('chat-attach-preview');
        const people = document.getElementById('chat-people');
        const baseTitle = document.title;
        let pollTimer = null;
        let sending = false;
        let unseenIncoming = 0;

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function formatTime(raw) {
            try {
                const d = new Date(String(raw).replace(' ', 'T'));
                if (Number.isNaN(d.getTime())) return String(raw || '');
                const pad = (n) => String(n).padStart(2, '0');
                return `${pad(d.getDate())}.${pad(d.getMonth() + 1)}.${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
            } catch (e) {
                return String(raw || '');
            }
        }

        function formatListTime(raw) {
            try {
                const d = new Date(String(raw).replace(' ', 'T'));
                if (Number.isNaN(d.getTime())) return '';
                const pad = (n) => String(n).padStart(2, '0');
                return `${pad(d.getDate())}.${pad(d.getMonth() + 1)} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
            } catch (e) {
                return '';
            }
        }

        function scrollThread(force) {
            if (!thread) return;
            const nearBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 80;
            if (force || nearBottom) {
                thread.scrollTop = thread.scrollHeight;
            }
        }

        function visibleBody(body, att) {
            const b = String(body || '').trim();
            if (!att) return b;
            const name = String(att.name || 'Dosya');
            if (b === `📎 ${name}` || b === '📎 Dosya' || b === '') return '';
            return b;
        }

        function appendAttachment(bubble, att) {
            if (!bubble || !att || !att.url) return;
            const a = document.createElement('a');
            a.href = att.url;
            a.target = '_blank';
            a.rel = 'noopener';
            if (att.is_image) {
                a.className = 'chat-attach chat-attach-image';
                const img = document.createElement('img');
                img.src = att.url;
                img.alt = att.name || '';
                img.loading = 'lazy';
                a.appendChild(img);
                const span = document.createElement('span');
                span.className = 'chat-attach-name';
                span.textContent = att.name || 'görsel';
                a.appendChild(span);
            } else {
                a.className = 'chat-attach';
                a.setAttribute('download', '');
                const icon = document.createElement('span');
                icon.className = 'chat-attach-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>';
                const meta = document.createElement('span');
                meta.className = 'chat-attach-meta';
                const strong = document.createElement('strong');
                strong.textContent = att.name || 'dosya';
                meta.appendChild(strong);
                a.appendChild(icon);
                a.appendChild(meta);
            }
            bubble.appendChild(a);
        }

        function clearFileSelection() {
            if (fileInput) fileInput.value = '';
            if (filePreview) {
                filePreview.hidden = true;
                filePreview.textContent = '';
            }
        }

        function appendMessage(msg, forceScroll) {
            if (!thread || !msg) return;
            const id = parseInt(msg.id || '0', 10);
            if (id > 0 && thread.querySelector(`[data-msg-id="${id}"]`)) {
                afterId = Math.max(afterId, id);
                return;
            }
            const empty = thread.querySelector('.chat-thread-empty');
            if (empty) empty.remove();

            const mine = parseInt(msg.from_id || '0', 10) === meId;
            const row = document.createElement('div');
            row.className = `chat-bubble-row${mine ? ' is-mine' : ' is-theirs'}`;
            if (id > 0) row.setAttribute('data-msg-id', String(id));
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble';
            const bodyText = visibleBody(msg.body || '', msg.attachment);
            if (bodyText) {
                const p = document.createElement('p');
                p.innerHTML = escapeHtml(bodyText).replace(/\n/g, '<br>');
                bubble.appendChild(p);
            }
            appendAttachment(bubble, msg.attachment);
            const time = document.createElement('time');
            time.textContent = formatTime(msg.created_at || '');
            bubble.appendChild(time);
            row.appendChild(bubble);
            thread.appendChild(row);
            if (id > 0) afterId = Math.max(afterId, id);
            app.dataset.chatAfter = String(afterId);
            scrollThread(!!forceScroll || mine);

            if (!mine && document.hidden) {
                unseenIncoming += 1;
                document.title = `(${unseenIncoming}) ${baseTitle}`;
            }
        }

        function updateConversation(conv) {
            if (!people || !conv) return;
            const pid = parseInt(conv.id || '0', 10);
            if (pid < 1) return;
            const target = people.querySelector(`a.chat-person[data-peer-id="${pid}"]`);
            if (!target) return;

            const preview = target.querySelector('.chat-preview');
            if (preview) {
                const text = String(conv.last_message || '');
                preview.textContent = text.length > 42 ? `${text.slice(0, 42)}…` : text;
                preview.classList.remove('is-muted');
            }
            const timeEl = target.querySelector('.chat-person-top time');
            const label = formatListTime(conv.last_at || '');
            if (label) {
                if (timeEl) {
                    timeEl.textContent = label;
                } else {
                    const top = target.querySelector('.chat-person-top');
                    if (top) {
                        const t = document.createElement('time');
                        t.textContent = label;
                        top.appendChild(t);
                    }
                }
            }

            const unread = peerId === pid ? 0 : parseInt(conv.unread || '0', 10);
            let badge = target.querySelector('.chat-unread');
            if (unread > 0) {
                target.classList.add('has-unread');
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'chat-unread';
                    target.appendChild(badge);
                }
                badge.textContent = String(unread);
            } else {
                target.classList.remove('has-unread');
                badge?.remove();
            }

            // Move active conversations toward top if not searching
            const searchInput = people.closest('.chat-sidebar')?.querySelector('input[name="q"]');
            if ((!searchInput || !searchInput.value) && people.firstElementChild !== target) {
                people.insertBefore(target, people.firstElementChild);
            }
        }

        async function poll() {
            try {
                const qs = new URLSearchParams({
                    action: 'poll',
                    role,
                    channel,
                    section,
                    peer_id: String(peerId || 0),
                    after_id: String(afterId || 0),
                });
                const res = await fetch(`${api}?${qs.toString()}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.ok) return;
                (data.messages || []).forEach((msg) => appendMessage(msg, false));
                (data.conversations || []).forEach(updateConversation);
                if (data.nav_badges && typeof window.ttlSetNavBadges === 'function') {
                    window.ttlSetNavBadges(data.nav_badges);
                } else if (typeof data.unread_total === 'number' && typeof window.ttlSetNavBadge === 'function') {
                    const sectionKey = section === 'iletisim' ? 'iletisim' : 'mesajlar';
                    window.ttlSetNavBadge(sectionKey, data.unread_total);
                }
            } catch (e) {
                // sessiz: sonraki poll dener
            }
        }

        async function sendMessage(e) {
            e.preventDefault();
            if (!form || sending || peerId < 1) return;
            const text = (bodyInput?.value || '').trim();
            const file = fileInput?.files?.[0] || null;
            if (!text && !file) return;
            sending = true;
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
            try {
                const fd = new FormData();
                fd.set('action', 'send');
                fd.set('role', role);
                fd.set('channel', channel);
                fd.set('section', section);
                fd.set('_csrf', csrf);
                fd.set('to_id', String(peerId));
                fd.set('body', text);
                if (file) fd.set('attachment', file);
                const res = await fetch(api, {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: fd,
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    window.alert(data.error || 'Mesaj gönderilemedi.');
                    return;
                }
                if (bodyInput) bodyInput.value = '';
                clearFileSelection();
                appendMessage(data.message, true);
                updateConversation({
                    id: peerId,
                    last_message: data.message?.body || text || (file ? file.name : ''),
                    last_at: data.message?.created_at || '',
                    unread: 0,
                });
            } catch (err) {
                window.alert('Bağlantı hatası. Mesaj gönderilemedi.');
            } finally {
                sending = false;
                if (btn) btn.disabled = false;
                bodyInput?.focus();
            }
        }

        if (fileInput && filePreview) {
            fileInput.addEventListener('change', () => {
                const f = fileInput.files?.[0];
                if (f) {
                    filePreview.hidden = false;
                    filePreview.textContent = f.name;
                } else {
                    clearFileSelection();
                }
            });
        }

        if (thread) scrollThread(true);
        if (bodyInput) {
            bodyInput.focus();
            bodyInput.addEventListener('keydown', (e) => {
                // Enter: gönder · Shift+Enter: yeni satır
                if (e.key !== 'Enter' || e.shiftKey || e.isComposing) return;
                e.preventDefault();
                if (typeof form?.requestSubmit === 'function') form.requestSubmit();
                else form?.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            });
            bodyInput.addEventListener('input', () => {
                bodyInput.style.height = 'auto';
                bodyInput.style.height = Math.min(bodyInput.scrollHeight, 128) + 'px';
            });
        }
        if (form) {
            form.addEventListener('submit', sendMessage);
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                unseenIncoming = 0;
                document.title = baseTitle;
                poll();
            }
        });

        poll();
        pollTimer = window.setInterval(poll, 2500);
        window.addEventListener('beforeunload', () => {
            if (pollTimer) window.clearInterval(pollTimer);
        });
    }

    // Bildirimler: public/assets/js/notifications.js
    function initProfilePopup() {
        const btn = document.getElementById('panel-profile-btn');
        const overlay = document.getElementById('panel-profile-overlay');
        const form = document.getElementById('panel-profile-form');
        if (!overlay || !form) return;
        if (overlay.dataset.profileBound === '1') return;
        overlay.dataset.profileBound = '1';

        const openTriggers = [];
        if (btn) openTriggers.push(btn);
        document.querySelectorAll('[data-profile-open]').forEach((el) => {
            if (!openTriggers.includes(el)) openTriggers.push(el);
        });
        if (!openTriggers.length) return;

        const script = document.querySelector('script[data-profile-api]');
        const api = script?.dataset?.profileApi || '';
        const role = script?.dataset?.panelRole || '';
        const csrf = script?.dataset?.csrf || '';
        if (!api || !role) return;

        const closeBtn = document.getElementById('panel-profile-close');
        const cancelBtn = document.getElementById('panel-profile-cancel');
        const saveBtn = document.getElementById('panel-profile-save');
        const errEl = document.getElementById('panel-profile-error');
        const okEl = document.getElementById('panel-profile-success');
        const nameInput = document.getElementById('panel-profile-name');
        const phoneInput = document.getElementById('panel-profile-phone');
        const emailInput = document.getElementById('panel-profile-email');
        const currentPass = document.getElementById('panel-profile-current-password');
        const newPass = document.getElementById('panel-profile-new-password');
        const newPassConfirm = document.getElementById('panel-profile-new-password-confirm');

        let openTimer = 0;
        let loading = false;

        function setMsg(error, success) {
            if (errEl) {
                if (error) {
                    errEl.textContent = error;
                    errEl.hidden = false;
                } else {
                    errEl.hidden = true;
                    errEl.textContent = '';
                }
            }
            if (okEl) {
                okEl.hidden = !success;
            }
        }

        function initialsFromName(name) {
            const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
            if (!parts.length) return '?';
            if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
            return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
        }

        function setExpanded(expanded) {
            openTriggers.forEach((el) => {
                el.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            });
        }

        function applyUserToUi(user) {
            if (!user) return;
            const name = String(user.name || '');
            const email = String(user.email || '');
            document.querySelectorAll('[data-profile-name]').forEach((el) => {
                el.textContent = name || 'Kullanıcı';
            });
            document.querySelectorAll('[data-profile-email]').forEach((el) => {
                el.textContent = email;
            });
            const av = btn?.querySelector('.panel-user-avatar');
            if (av) av.textContent = initialsFromName(name);
            document.querySelectorAll('.panel-top-avatar').forEach((el) => {
                el.textContent = initialsFromName(name);
            });
        }

        function close() {
            if (loading) return;
            overlay.classList.remove('is-open');
            setExpanded(false);
            document.body.classList.remove('panel-confirm-open');
            if (openTimer) window.clearTimeout(openTimer);
            openTimer = window.setTimeout(() => {
                if (!overlay.classList.contains('is-open')) {
                    overlay.hidden = true;
                }
                openTimer = 0;
            }, 200);
        }

        async function open() {
            if (!api) return;
            setMsg('', false);
            form.reset();
            if (saveBtn) saveBtn.disabled = true;
            overlay.hidden = false;
            void overlay.offsetWidth;
            overlay.classList.add('is-open');
            setExpanded(true);
            document.body.classList.add('panel-confirm-open');

            try {
                const res = await fetch(`${api}?role=${encodeURIComponent(role)}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok || !data.user) {
                    setMsg(data.error || 'Profil yüklenemedi.', false);
                    return;
                }
                if (nameInput) nameInput.value = data.user.name || '';
                if (phoneInput) phoneInput.value = data.user.phone || '';
                if (emailInput) emailInput.value = data.user.email || '';
                currentPass?.focus();
            } catch (e) {
                setMsg('Profil yüklenemedi.', false);
            } finally {
                if (saveBtn) saveBtn.disabled = false;
            }
        }

        openTriggers.forEach((el) => {
            el.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                open();
            });
        });
        closeBtn?.addEventListener('click', close);
        cancelBtn?.addEventListener('click', close);
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) close();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && overlay.classList.contains('is-open')) {
                close();
            }
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (loading) return;

            const np = newPass?.value || '';
            const npc = newPassConfirm?.value || '';
            if (np !== '' || npc !== '') {
                if (np.length < 6) {
                    setMsg('Yeni şifre en az 6 karakter olmalı.', false);
                    return;
                }
                if (np !== npc) {
                    setMsg('Yeni şifre tekrarı eşleşmiyor.', false);
                    return;
                }
            }

            loading = true;
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.textContent = 'Kaydediliyor…';
            }
            setMsg('', false);

            try {
                const fd = new FormData();
                fd.set('_csrf', csrf);
                fd.set('role', role);
                fd.set('name', nameInput?.value || '');
                fd.set('phone', phoneInput?.value || '');
                fd.set('email', emailInput?.value || '');
                fd.set('current_password', currentPass?.value || '');
                fd.set('new_password', np);

                const res = await fetch(api, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok) {
                    setMsg(data.error || 'Kaydedilemedi.', false);
                    return;
                }
                applyUserToUi(data.user);
                if (currentPass) currentPass.value = '';
                if (newPass) newPass.value = '';
                if (newPassConfirm) newPassConfirm.value = '';
                setMsg('', true);
                window.setTimeout(close, 700);
            } catch (err) {
                setMsg('Bağlantı hatası. Tekrar deneyin.', false);
            } finally {
                loading = false;
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Kaydet';
                }
            }
        });
    }

    function initSupportPresence() {
        const script = document.currentScript || document.querySelector('script[data-guest-chat-api], script[data-profile-api]');
        const api = script?.dataset?.guestChatApi || '';
        const role = script?.dataset?.panelRole || '';
        if (!api || !['support', 'admin'].includes(role)) return;

        async function beat() {
            try {
                const fd = new FormData();
                fd.set('action', 'heartbeat');
                fd.set('role', role);
                await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
            } catch (e) { /* ignore */ }
        }
        beat();
        window.setInterval(beat, 30000);
    }

    function initGuestLiveChat() {
        const app = document.getElementById('guest-chat-app');
        if (!app) return;

        const api = app.dataset.api || '';
        const role = app.dataset.role || 'support';
        const csrf = app.dataset.csrf || '';
        let sessionId = parseInt(app.dataset.sessionId || '0', 10);
        let afterId = parseInt(app.dataset.afterId || '0', 10);
        const thread = document.getElementById('gc-thread');
        const list = document.getElementById('gc-session-list');
        const archiveList = document.getElementById('gc-archive-list');
        const archiveRoot = document.getElementById('gc-archive');
        const archiveCount = document.getElementById('gc-archive-count');
        const form = document.getElementById('gc-compose');
        const bodyInput = document.getElementById('gc-body');
        const fileInput = document.getElementById('gc-attach');
        const filePreview = document.getElementById('gc-attach-preview');
        const sendBtn = document.getElementById('gc-send-btn');
        const closeForm = document.getElementById('gc-close-form');
        const closeBtn = document.getElementById('gc-close-btn');
        const onlineBadge = document.getElementById('gc-online-badge');
        let sending = false;
        let pollTimer = null;
        const sessionStatus = app.dataset.sessionStatus || '';
        const isArchivedView = sessionStatus === 'closed';

        function visibleBody(body, att) {
            const b = String(body || '').trim();
            if (!att) return b;
            const name = String(att.name || 'Dosya');
            if (b === `📎 ${name}` || b === '📎 Dosya' || b === '') return '';
            return b;
        }

        function appendAttachment(bubble, att) {
            if (!bubble || !att || !att.url) return;
            const a = document.createElement('a');
            a.href = att.url;
            a.target = '_blank';
            a.rel = 'noopener';
            if (att.is_image) {
                a.className = 'chat-attach chat-attach-image';
                const img = document.createElement('img');
                img.src = att.url;
                img.alt = att.name || '';
                img.loading = 'lazy';
                a.appendChild(img);
                const span = document.createElement('span');
                span.className = 'chat-attach-name';
                span.textContent = att.name || 'görsel';
                a.appendChild(span);
            } else {
                a.className = 'chat-attach';
                a.setAttribute('download', '');
                const icon = document.createElement('span');
                icon.className = 'chat-attach-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.innerHTML = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>';
                const meta = document.createElement('span');
                meta.className = 'chat-attach-meta';
                const strong = document.createElement('strong');
                strong.textContent = att.name || 'dosya';
                meta.appendChild(strong);
                a.appendChild(icon);
                a.appendChild(meta);
            }
            bubble.appendChild(a);
        }

        function clearFileSelection() {
            if (fileInput) fileInput.value = '';
            if (filePreview) {
                filePreview.hidden = true;
                filePreview.textContent = '';
            }
        }

        function listUrl() {
            const href = window.location.href;
            // index.php?route=ttl-destek/panel/canli-gorusme/1
            if (href.includes('route=')) {
                try {
                    const u = new URL(href);
                    const route = decodeURIComponent(u.searchParams.get('route') || '');
                    const trimmed = route.replace(/\/\d+$/, '');
                    u.searchParams.set('route', trimmed);
                    return u.toString();
                } catch (e) {
                    return href.replace(/%2F\d+$/i, '').replace(/\/\d+$/, '');
                }
            }
            return href.replace(/\/\d+(\?.*)?$/, '$1') || href;
        }

        function sessionHref(id) {
            const sample = (list && list.querySelector('a.chat-person'))
                || (archiveList && archiveList.querySelector('a.chat-person'));
            if (sample) {
                const sampleHref = sample.getAttribute('href') || sample.href;
                if (sampleHref.includes('route=')) {
                    try {
                        const u = new URL(sampleHref, window.location.origin);
                        const route = decodeURIComponent(u.searchParams.get('route') || '');
                        const base = route.replace(/\/\d+$/, '');
                        u.searchParams.set('route', base + '/' + id);
                        return u.pathname + u.search;
                    } catch (err) { /* fall through */ }
                }
                return sampleHref.replace(/\/\d+(\?.*)?$/, '/' + id + '$1');
            }
            if ((window.location.href || '').includes('route=')) {
                try {
                    const u = new URL(window.location.href);
                    const route = decodeURIComponent(u.searchParams.get('route') || '');
                    const base = route.replace(/\/\d+$/, '').replace(/\/?$/, '');
                    u.searchParams.set('route', base + '/' + id);
                    return u.pathname + u.search;
                } catch (err) { /* fall through */ }
            }
            return (app.dataset.basePath || 'panel/canli-gorusme') + '/' + id;
        }

        function fmtTime(iso, withDate) {
            if (!iso) return '';
            const d = new Date(String(iso).replace(' ', 'T'));
            if (Number.isNaN(d.getTime())) return '';
            if (withDate) {
                const pad = (n) => String(n).padStart(2, '0');
                return `${pad(d.getDate())}.${pad(d.getMonth() + 1)} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
            }
            return d.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });
        }

        function appendMessage(msg) {
            if (!thread || !msg || !msg.id) return;
            if (thread.querySelector(`[data-msg-id="${msg.id}"]`)) return;
            const empty = thread.querySelector('.chat-thread-empty');
            if (empty) empty.remove();
            const row = document.createElement('div');
            const isAgent = msg.sender === 'agent';
            row.className = `chat-bubble-row ${isAgent ? 'is-mine' : 'is-theirs'}`;
            row.dataset.msgId = String(msg.id);
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble';
            if (isAgent && msg.agent_name) {
                const sm = document.createElement('small');
                sm.style.cssText = 'display:block;font-size:0.72rem;color:#64748b;margin-bottom:0.15rem;';
                sm.textContent = msg.agent_name;
                bubble.appendChild(sm);
            } else if (isAgent && !msg.agent_name) {
                const sm = document.createElement('small');
                sm.style.cssText = 'display:block;font-size:0.72rem;color:#64748b;margin-bottom:0.15rem;';
                sm.textContent = 'Sistem';
                bubble.appendChild(sm);
            }
            const bodyText = visibleBody(msg.body || '', msg.attachment);
            if (bodyText) {
                const p = document.createElement('p');
                p.textContent = bodyText;
                bubble.appendChild(p);
            }
            appendAttachment(bubble, msg.attachment);
            const t = document.createElement('time');
            t.textContent = fmtTime(msg.created_at);
            bubble.appendChild(t);
            row.appendChild(bubble);
            thread.appendChild(row);
            afterId = Math.max(afterId, Number(msg.id) || 0);
            thread.scrollTop = thread.scrollHeight;
        }

        function ensureEmpty(container, text) {
            if (!container) return;
            if (container.querySelector('a.chat-person')) {
                container.querySelectorAll('.chat-empty').forEach((el) => el.remove());
                return;
            }
            if (!container.querySelector('.chat-empty')) {
                const p = document.createElement('p');
                p.className = 'chat-empty panel-muted';
                p.textContent = text;
                container.appendChild(p);
            }
        }

        function upsertSession(s, archived) {
            const target = archived ? archiveList : list;
            const other = archived ? list : archiveList;
            if (!target || !s || !s.id) return;

            // Diğer listeden kaldır (açık ↔ arşiv geçişi)
            other?.querySelector(`[data-session-id="${s.id}"]`)?.remove();
            ensureEmpty(other, archived ? 'Şu an açık ziyaretçi sohbeti yok.' : 'Henüz kapatılmış sohbet yok.');

            let el = target.querySelector(`[data-session-id="${s.id}"]`);
            if (!el) {
                el = document.createElement('a');
                el.className = 'chat-person' + (archived ? ' is-archived' : '');
                el.dataset.sessionId = String(s.id);
                el.dataset.status = archived ? 'closed' : 'open';
                el.href = sessionHref(s.id);
                el.innerHTML = `
                    <span class="chat-avatar chat-avatar-support">${(s.visitor_name || '?').charAt(0).toUpperCase()}</span>
                    <span class="chat-person-meta">
                        <span class="chat-person-top"><strong></strong><time></time></span>
                        <span class="chat-person-sub"><span class="chat-role"></span><span class="chat-preview"></span></span>
                    </span>`;
                target.querySelectorAll('.chat-empty').forEach((n) => n.remove());
                target.prepend(el);
            }
            el.classList.toggle('is-archived', !!archived);
            el.dataset.status = archived ? 'closed' : 'open';
            el.classList.toggle('is-active', Number(s.id) === sessionId);

            const strong = el.querySelector('strong');
            if (strong) strong.textContent = s.visitor_name || '';
            const phone = el.querySelector('.chat-role');
            if (phone) phone.textContent = s.visitor_phone || '';
            const preview = el.querySelector('.chat-preview');
            if (preview) {
                const agentLabel = s.mode === 'bot' ? 'SSS botu' : (s.agent_name || 'Canlı');
                preview.textContent = archived ? `Arşiv · ${agentLabel}` : agentLabel;
                preview.classList.toggle('is-muted', s.mode === 'bot');
            }
            const timeEl = el.querySelector('time');
            const when = archived
                ? (s.closed_at || s.last_message_at || s.created_at || '')
                : (s.last_message_at || s.created_at || '');
            if (timeEl && when) timeEl.textContent = fmtTime(when, archived);

            const unread = Number(s.unread_count || 0);
            let badge = el.querySelector('.chat-unread');
            if (!archived && unread > 0 && Number(s.id) !== sessionId) {
                el.classList.add('has-unread');
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'chat-unread';
                    el.appendChild(badge);
                }
                badge.textContent = String(unread);
            } else {
                el.classList.remove('has-unread');
                badge?.remove();
            }
            if (target.firstElementChild !== el) target.prepend(el);
            ensureEmpty(target, archived ? 'Henüz kapatılmış sohbet yok.' : 'Şu an açık ziyaretçi sohbeti yok.');
        }

        function syncLists(openSessions, archivedSessions) {
            const openIds = new Set((openSessions || []).map((s) => Number(s.id)));
            const archIds = new Set((archivedSessions || []).map((s) => Number(s.id)));

            list?.querySelectorAll('a.chat-person').forEach((el) => {
                const id = Number(el.dataset.sessionId || 0);
                if (!openIds.has(id)) el.remove();
            });
            archiveList?.querySelectorAll('a.chat-person').forEach((el) => {
                const id = Number(el.dataset.sessionId || 0);
                if (!archIds.has(id)) el.remove();
            });

            (openSessions || []).forEach((s) => upsertSession(s, false));
            (archivedSessions || []).forEach((s) => upsertSession(s, true));

            if (archiveCount) {
                archiveCount.textContent = String((archivedSessions || []).length);
            }
            ensureEmpty(list, 'Şu an açık ziyaretçi sohbeti yok.');
            ensureEmpty(archiveList, 'Henüz kapatılmış sohbet yok.');
        }

        async function poll() {
            if (!api) return;
            try {
                const qs = new URLSearchParams({
                    action: 'poll',
                    role,
                    session_id: String(sessionId || 0),
                    after_id: String(afterId || 0),
                });
                const res = await fetch(`${api}?${qs}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || !data.ok) return;
                if (!isArchivedView) {
                    (data.messages || []).forEach(appendMessage);
                }
                syncLists(data.sessions || [], data.archived || []);
                if (onlineBadge && typeof data.online_count === 'number') {
                    onlineBadge.textContent = `${data.online_count} temsilci online`;
                }
                if (data.nav_badges && typeof window.ttlSetNavBadges === 'function') {
                    window.ttlSetNavBadges(data.nav_badges);
                } else if (typeof data.unread === 'number' && typeof window.ttlSetNavBadge === 'function') {
                    window.ttlSetNavBadge('canli-gorusme', data.unread);
                }
                // Açıkken kapanırsa sayfayı arşiv görünümüne al
                if (
                    sessionId > 0
                    && !isArchivedView
                    && data.session
                    && data.session.status === 'closed'
                ) {
                    window.location.reload();
                }
            } catch (e) { /* ignore */ }
        }

        async function sendMessage() {
            if (sending || sessionId < 1 || isArchivedView) return;
            const text = (bodyInput?.value || '').trim();
            const file = fileInput?.files?.[0] || null;
            if (!text && !file) return;
            sending = true;
            if (sendBtn) sendBtn.disabled = true;
            try {
                const fd = new FormData();
                fd.set('action', 'send');
                fd.set('role', role);
                fd.set('_csrf', csrf);
                fd.set('session_id', String(sessionId));
                fd.set('body', text);
                if (file) fd.set('attachment', file);
                const res = await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
                const data = await res.json().catch(() => null);
                if (!data || !data.ok) {
                    window.alert((data && data.error) || 'Gönderilemedi');
                    return;
                }
                if (data.message) appendMessage(data.message);
                if (bodyInput) bodyInput.value = '';
                clearFileSelection();
            } catch (err) {
                window.alert('Bağlantı hatası');
            } finally {
                sending = false;
                if (sendBtn) sendBtn.disabled = false;
                bodyInput?.focus();
            }
        }

        if (fileInput && filePreview) {
            fileInput.addEventListener('change', () => {
                const f = fileInput.files?.[0];
                if (f) {
                    filePreview.hidden = false;
                    filePreview.textContent = f.name;
                } else {
                    clearFileSelection();
                }
            });
        }

        async function closeSession() {
            const fd = new FormData();
            fd.set('action', 'close');
            fd.set('role', role);
            fd.set('_csrf', csrf);
            fd.set('session_id', String(sessionId));
            try {
                const res = await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
                const data = await res.json().catch(() => null);
                if (data && data.ok) {
                    // Aynı sohbette kal: arşiv görünümü + ziyaretçi bilgileri
                    window.location.reload();
                } else {
                    window.alert((data && data.error) || 'Kapatılamadı');
                }
            } catch (err) {
                window.alert('Bağlantı hatası');
            }
        }

        form?.addEventListener('submit', (e) => {
            e.preventDefault();
            e.stopPropagation();
            sendMessage();
        });
        sendBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            sendMessage();
        });
        bodyInput?.addEventListener('keydown', (e) => {
            // Enter: gönder · Shift+Enter: yeni satır
            if (e.key !== 'Enter' || e.shiftKey || e.isComposing) return;
            e.preventDefault();
            sendMessage();
        });
        bodyInput?.addEventListener('input', () => {
            bodyInput.style.height = 'auto';
            bodyInput.style.height = Math.min(bodyInput.scrollHeight, 128) + 'px';
        });

        // Kapat — panel onay popup’ı
        closeBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const ask = typeof window.ttlConfirm === 'function'
                ? window.ttlConfirm
                : null;
            if (ask) {
                ask(
                    'Bu sohbeti kapatmak istediğinize emin misiniz? Ziyaretçi bilgileri ve mesaj geçmişi arşive taşınır.',
                    'Sohbeti kapat',
                    () => closeSession(),
                    'Sohbeti kapat'
                );
                return;
            }
            closeSession();
        });
        closeForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            e.stopPropagation();
        });

        if (thread) thread.scrollTop = thread.scrollHeight;
        if (isArchivedView && archiveRoot) archiveRoot.open = true;
        poll();
        pollTimer = window.setInterval(poll, 2500);
        window.addEventListener('beforeunload', () => {
            if (pollTimer) window.clearInterval(pollTimer);
        });
    }

    function formatDueCountdown(diffSec) {
        if (diffSec <= 0) {
            return { label: 'Süre doldu', expired: true, urgent: true };
        }
        const days = Math.floor(diffSec / 86400);
        const hours = Math.floor((diffSec % 86400) / 3600);
        const mins = Math.floor((diffSec % 3600) / 60);
        let label;
        if (days > 0) {
            label = days + ' gün ' + hours + ' saat';
        } else if (hours > 0) {
            label = hours + ' saat ' + mins + ' dk';
        } else {
            label = Math.max(1, mins) + ' dk';
        }
        return { label, expired: false, urgent: diffSec < 86400 };
    }

    function initAssignmentCountdowns() {
        const nodes = document.querySelectorAll('[data-live-countdown][data-due-at]');
        if (!nodes.length) return;

        const tick = () => {
            const now = Date.now();
            nodes.forEach((el) => {
                const dueRaw = el.getAttribute('data-due-at') || '';
                const dueMs = Date.parse(dueRaw);
                if (Number.isNaN(dueMs)) return;
                const info = formatDueCountdown(Math.floor((dueMs - now) / 1000));
                const valueEl = el.querySelector('[data-countdown-value]');
                if (valueEl) valueEl.textContent = info.label;
                el.classList.toggle('is-urgent', !!info.urgent && !info.expired);
                el.classList.toggle('is-expired', !!info.expired);
            });
        };

        tick();
        window.setInterval(tick, 30000);
    }

    // initSupportPresence / initGuestLiveChat are defined above this boot block
    function bootPanelUi() {
        try { initConfirmDialog(); } catch (e) { console.error(e); }
        try { initAppointmentNotePopup(); } catch (e) { console.error(e); }
        try { initPanelNav(); } catch (e) { console.error(e); }
        try { initProfilePopup(); } catch (e) { console.error(e); }
        try { initUploads(); } catch (e) { console.error(e); }
        try { initExamTimer(); } catch (e) { console.error(e); }
        try { initPanelCalendars(); } catch (e) { console.error(e); }
        try { initAssignmentCountdowns(); } catch (e) { console.error(e); }
        try { initLiveChat(); } catch (e) { console.error(e); }
        try { initGuestLiveChat(); } catch (e) { console.error(e); }
        try { initSupportPresence(); } catch (e) { console.error(e); }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootPanelUi);
    } else {
        bootPanelUi();
    }

})();
