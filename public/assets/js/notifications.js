/**
 * Panel bildirim zili — panel.js’ten bağımsız çalışır
 */
(() => {
    function boot() {
        const root = document.getElementById('panel-notif');
        if (!root || root.dataset.boot === '1') return;
        root.dataset.boot = '1';

        const api = root.getAttribute('data-api') || '';
        const role = root.getAttribute('data-role') || '';
        const csrf = root.getAttribute('data-csrf') || '';
        const bell = document.getElementById('panel-notif-bell');
        let pop = document.getElementById('panel-notif-pop');
        const list = document.getElementById('panel-notif-list');
        const readAllBtn = document.getElementById('panel-notif-read-all');
        let badge = root.querySelector('[data-notif-badge]');

        if (!bell || !pop) return;

        // Sticky header altında kalmasın
        if (pop.parentElement !== document.body) {
            document.body.appendChild(pop);
        }

        let open = false;
        let items = [];
        let knownIds = new Set();
        let latestId = 0;
        let initialLoaded = false;
        let lastUnread = -1;
        let ignoreDocUntil = 0;
        let audioCtx = null;

        pop.hidden = true;
        pop.classList.remove('is-open');
        bell.setAttribute('aria-expanded', 'false');

        function unlockAudio() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!audioCtx) audioCtx = new Ctx();
                if (audioCtx.state === 'suspended') audioCtx.resume();
            } catch (e) { /* ignore */ }
        }

        function playSound() {
            try {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!audioCtx) audioCtx = new Ctx();
                if (audioCtx.state === 'suspended') audioCtx.resume();

                const t0 = audioCtx.currentTime;
                const master = audioCtx.createGain();
                master.gain.setValueAtTime(0.85, t0);
                master.connect(audioCtx.destination);

                // Daha dolgun, uzun ve yüksek iki tonlu zil
                const notes = [
                    { freq: 523.25, start: 0, dur: 0.55 },   // C5
                    { freq: 659.25, start: 0.18, dur: 0.7 },  // E5
                    { freq: 783.99, start: 0.36, dur: 0.75 }, // G5
                ];

                notes.forEach((note) => {
                    const s = t0 + note.start;
                    const e = s + note.dur;

                    // Ana gövde (sine) + hafif üst harmonik (triangle)
                    [
                        { type: 'sine', gain: 0.7, mult: 1 },
                        { type: 'triangle', gain: 0.28, mult: 2 },
                    ].forEach((layer) => {
                        const osc = audioCtx.createOscillator();
                        const gain = audioCtx.createGain();
                        const filter = audioCtx.createBiquadFilter();

                        osc.type = layer.type;
                        osc.frequency.setValueAtTime(note.freq * layer.mult, s);

                        filter.type = 'lowpass';
                        filter.frequency.setValueAtTime(2400, s);
                        filter.Q.setValueAtTime(0.9, s);

                        gain.gain.setValueAtTime(0.0001, s);
                        gain.gain.exponentialRampToValueAtTime(layer.gain, s + 0.03);
                        gain.gain.exponentialRampToValueAtTime(0.0001, e);

                        osc.connect(filter);
                        filter.connect(gain);
                        gain.connect(master);
                        osc.start(s);
                        osc.stop(e + 0.03);
                    });
                });
            } catch (e) { /* ignore */ }
        }

        function setBadge(n) {
            const count = Math.max(0, parseInt(String(n), 10) || 0);
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'panel-notif-badge';
                badge.setAttribute('data-notif-badge', '');
                bell.appendChild(badge);
            }
            if (count < 1) {
                badge.hidden = true;
                badge.textContent = '';
            } else {
                badge.hidden = false;
                badge.textContent = String(Math.min(99, count));
            }
            return count;
        }

        function placePop() {
            if (!open) return;
            const rect = bell.getBoundingClientRect();
            const width = Math.min(window.innerWidth - 16, 360);
            let left = rect.right - width;
            left = Math.max(8, Math.min(left, window.innerWidth - width - 8));
            let top = rect.bottom + 8;
            if (top + 200 > window.innerHeight) {
                top = Math.max(8, rect.top - 220);
            }
            pop.style.position = 'fixed';
            pop.style.top = Math.round(top) + 'px';
            pop.style.left = Math.round(left) + 'px';
            pop.style.right = 'auto';
            pop.style.width = width + 'px';
            pop.style.zIndex = '4000';
        }

        function fmtTime(iso) {
            if (!iso) return '';
            const d = new Date(String(iso).replace(' ', 'T'));
            if (Number.isNaN(d.getTime())) return '';
            return d.toLocaleString('tr-TR', {
                day: '2-digit',
                month: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
            });
        }

        function render() {
            if (!list) return;
            if (!items.length) {
                list.innerHTML = '<p class="panel-muted panel-notif-empty">Bildirim yok.</p>';
                return;
            }
            const frag = document.createDocumentFragment();
            items.forEach((it) => {
                const row = document.createElement('div');
                row.className = 'panel-notif-item' + (it.read ? '' : ' is-unread');

                if (it.page) {
                    const page = document.createElement('span');
                    page.className = 'panel-notif-page';
                    page.textContent = it.page;
                    row.appendChild(page);
                }

                const title = document.createElement('strong');
                title.textContent = it.title || 'Bildirim';
                row.appendChild(title);

                if (it.body) {
                    const p = document.createElement('p');
                    p.textContent = it.body;
                    row.appendChild(p);
                }

                const time = document.createElement('time');
                time.textContent = fmtTime(it.created_at);
                row.appendChild(time);

                const actions = document.createElement('div');
                actions.className = 'panel-notif-item-actions';
                if (it.href) {
                    const a = document.createElement('a');
                    a.href = it.href;
                    a.textContent = 'Sayfaya git';
                    a.addEventListener('click', () => markRead(it.id));
                    actions.appendChild(a);
                }
                if (!it.read) {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.textContent = 'Okudum';
                    b.addEventListener('click', (ev) => {
                        ev.preventDefault();
                        ev.stopPropagation();
                        markRead(it.id).then(() => render());
                    });
                    actions.appendChild(b);
                }
                row.appendChild(actions);
                frag.appendChild(row);
            });
            list.innerHTML = '';
            list.appendChild(frag);
        }

        function normalize(it) {
            return {
                id: Number(it.id) || 0,
                type: String(it.type || ''),
                title: String(it.title || ''),
                body: String(it.body || ''),
                page: String(it.page || ''),
                href: String(it.href || ''),
                read: !!it.read,
                created_at: String(it.created_at || ''),
            };
        }

        function isAppointmentsListPage() {
            try {
                const u = new URL(window.location.href);
                const route = String(u.searchParams.get('route') || '').replace(/\/+$/, '');
                if (route) {
                    return /(?:^|\/)randevular$/.test(route);
                }
                return /\/randevular\/?(?:\?|$)/.test(u.pathname);
            } catch (e) {
                return false;
            }
        }

        function isAppointmentNotif(it) {
            if (String(it.type || '') === 'appointment') return true;
            if (/randevu/i.test(String(it.title || ''))) return true;
            const href = String(it.href || '');
            return /randevular/i.test(href);
        }

        function maybeRefreshAppointmentsPage(incoming) {
            if (!isAppointmentsListPage()) return;
            const hit = (incoming || []).some((raw) => isAppointmentNotif(normalize(raw)));
            if (!hit) return;
            window.setTimeout(() => {
                window.location.reload();
            }, 450);
        }

        function merge(incoming, incremental) {
            let added = false;
            (incoming || []).forEach((raw) => {
                const it = normalize(raw);
                if (!it.id) return;
                const idx = items.findIndex((x) => x.id === it.id);
                if (idx >= 0) {
                    items[idx] = it;
                } else {
                    items.push(it);
                    if (incremental && initialLoaded && !knownIds.has(it.id) && !it.read) {
                        added = true;
                    }
                }
                knownIds.add(it.id);
                latestId = Math.max(latestId, it.id);
            });
            items.sort((a, b) => b.id - a.id);
            if (items.length > 40) items = items.slice(0, 40);
            return added;
        }

        async function poll(forceFull) {
            if (!api || !role) return;
            try {
                const after = (!initialLoaded || forceFull) ? 0 : latestId;
                const qs = new URLSearchParams({
                    action: 'poll',
                    role,
                    after_id: String(after),
                });
                const res = await fetch(api + '?' + qs.toString(), {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data || data.ok !== true) return;

                const incoming = Array.isArray(data.items) ? data.items : [];
                let added = false;
                if (!initialLoaded || forceFull || after === 0) {
                    items = [];
                    knownIds = new Set();
                    merge(incoming, false);
                    initialLoaded = true;
                } else {
                    added = merge(incoming, true);
                }

                if (typeof data.latest_id === 'number') {
                    latestId = Math.max(latestId, data.latest_id);
                }

                const unread = parseInt(String(data.unread ?? 0), 10) || 0;
                setBadge(unread);
                if (data.nav_badges && typeof window.ttlSetNavBadges === 'function') {
                    window.ttlSetNavBadges(data.nav_badges);
                }
                if (data.nav_deadlines && typeof window.ttlSetNavDeadlines === 'function') {
                    window.ttlSetNavDeadlines(data.nav_deadlines);
                }
                if (open) render();

                if (initialLoaded && (added || (lastUnread >= 0 && unread > lastUnread))) {
                    playSound();
                }
                if (added) {
                    maybeRefreshAppointmentsPage(incoming);
                }
                lastUnread = unread;
            } catch (e) { /* ignore */ }
        }

        async function markRead(id) {
            const fd = new FormData();
            fd.set('action', 'mark_read');
            fd.set('role', role);
            fd.set('_csrf', csrf);
            fd.set('id', String(id));
            try {
                const res = await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
                const data = await res.json();
                const it = items.find((x) => x.id === Number(id));
                if (it) it.read = true;
                if (data && data.ok) {
                    lastUnread = setBadge(data.unread ?? 0);
                }
            } catch (e) { /* ignore */ }
        }

        async function markAll() {
            const fd = new FormData();
            fd.set('action', 'mark_all');
            fd.set('role', role);
            fd.set('_csrf', csrf);
            try {
                await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
                items.forEach((it) => { it.read = true; });
                setBadge(0);
                lastUnread = 0;
                render();
            } catch (e) { /* ignore */ }
        }

        function setOpen(next) {
            open = !!next;
            root.classList.toggle('is-open', open);
            pop.hidden = !open;
            pop.classList.toggle('is-open', open);
            bell.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                ignoreDocUntil = Date.now() + 300;
                placePop();
                render();
                poll(true);
            }
        }

        function toggle(ev) {
            if (ev) {
                ev.preventDefault();
                ev.stopPropagation();
            }
            unlockAudio();
            setOpen(!open);
        }

        // Doğrudan tıklama — capture ile kesin yakala
        bell.addEventListener('click', toggle, true);
        bell.addEventListener('pointerdown', unlockAudio, { passive: true });

        readAllBtn?.addEventListener('click', (ev) => {
            ev.preventDefault();
            ev.stopPropagation();
            markAll();
        });

        document.addEventListener('click', (ev) => {
            if (!open) return;
            if (Date.now() < ignoreDocUntil) return;
            const t = ev.target;
            if (bell.contains(t) || pop.contains(t)) return;
            setOpen(false);
        });

        window.addEventListener('resize', () => { if (open) placePop(); });
        window.addEventListener('scroll', () => { if (open) placePop(); }, true);

        document.addEventListener('pointerdown', unlockAudio, { once: true, passive: true });

        poll(true);
        window.setInterval(() => poll(false), 5000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
