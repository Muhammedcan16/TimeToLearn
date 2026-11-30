document.addEventListener('DOMContentLoaded', () => {
    initSiteMotion();
    initMobileNav();
    initScrollReveal();
    initHeaderScroll();
    initCounters();
    initHeroJourney();
    initSectionCarousels();
    initTestimonialCarousel();
    initCatalogFilters();
    initInviewSections();
    initParallax();
    initAppointmentCalendar();
    initFaqAccordion();
    initCourseDetailCalendar();
    initProcessStory();
    initApproachStory();
    initTurkeyMap();
    initHomeAlerts();
    initLivestreamCountdowns();
    initLivestreamJoinGate();
    initLivestreamRecordingModal();
    initInstructorAboutTilt();
    initYasalBilgilerModal();
    initLevelQuiz();
    initAuthStage();
    initGuestChatWidget();
});

/* ─── Auth split-screen stage ─── */
function initAuthStage() {
    const scene = document.getElementById('auth-stage-scene');
    if (!scene) return;

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    requestAnimationFrame(() => {
        scene.classList.add('is-ready');
        scene.querySelectorAll('.auth-float-progress').forEach((el) => {
            el.classList.add('is-ready');
        });
    });

    if (reduce) return;

    const floats = scene.querySelectorAll('.auth-float');
    scene.addEventListener('pointermove', (e) => {
        const rect = scene.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
        const y = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
        floats.forEach((el, i) => {
            const depth = (i + 1) * 3.5;
            el.style.translate = `${x * depth}px ${y * depth}px`;
        });
    });

    scene.addEventListener('pointerleave', () => {
        floats.forEach((el) => {
            el.style.translate = '0px 0px';
        });
    });
}

/* ─── Site-wide motion & polish ─── */
function initSiteMotion() {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.body.classList.add('is-loaded');

    // Ensure common blocks animate even without manual reveal classes
    document.querySelectorAll(
        '.showcase-card:not(.reveal), .path-card:not(.reveal), .principle-card:not(.reveal), ' +
        '.instructor-page-card:not(.reveal), .kesit-card:not(.reveal), .faq-item:not(.reveal), ' +
        '.process-step:not(.reveal), .feature-card:not(.reveal), .course-card:not(.reveal)'
    ).forEach((el, i) => {
        el.classList.add('reveal');
        if (!el.dataset.delay) el.dataset.delay = String(Math.min(i % 6, 5) * 70);
    });

    if (prefersReduced) return;

    document.querySelectorAll('.reveal-group').forEach((group) => {
        group.querySelectorAll('.reveal').forEach((el, i) => {
            if (!el.dataset.delay) {
                el.dataset.delay = String(i * 70);
            }
        });
    });

    if (window.innerWidth > 1024) {
        const tiltSelector = '.feature-card, .course-card, .showcase-card, .instructor-carousel-card, .path-card, .principle-card, .instructor-page-card, .kesit-card';
        document.querySelectorAll(tiltSelector).forEach((card) => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = (e.clientX - rect.left) / rect.width - 0.5;
                const y = (e.clientY - rect.top) / rect.height - 0.5;
                card.style.transform = `translateY(-4px) perspective(700px) rotateX(${-y * 5}deg) rotateY(${x * 5}deg)`;
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = '';
            });
        });
    }

    // Scroll progress
    const progress = document.getElementById('scroll-progress');
    if (progress) {
        const updateProgress = () => {
            const scrollTop = window.scrollY;
            const docHeight = document.documentElement.scrollHeight - window.innerHeight;
            const pct = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
            progress.style.width = `${pct}%`;
        };
        updateProgress();
        window.addEventListener('scroll', updateProgress, { passive: true });
    }
}

function initInviewSections() {
    const targets = document.querySelectorAll('.section-header, .trust-strip, .footer-trust, .cta-inner, #trust-strip');
    if (!targets.length) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced) {
        targets.forEach((el) => el.classList.add('is-inview'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-inview');
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.2 }
    );

    targets.forEach((el) => observer.observe(el));
}

function initParallax() {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || window.innerWidth < 900) return;

    const ambient = document.querySelector('.ambient-bg');
    const heroVisual = document.querySelector('.hero-visual');
    if (ambient) ambient.classList.add('parallax-soft');
    if (heroVisual) heroVisual.classList.add('parallax-soft');

    let ticking = false;
    window.addEventListener('scroll', () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            const y = window.scrollY;
            if (ambient) ambient.style.transform = `translate3d(0, ${y * 0.04}px, 0)`;
            if (heroVisual && y < window.innerHeight) {
                heroVisual.style.transform = `translate3d(0, ${y * 0.08}px, 0)`;
            }
            ticking = false;
        });
    }, { passive: true });
}

/* ─── Mobile navigation ─── */
function initMobileNav() {
    const toggle = document.getElementById('nav-toggle');
    const nav = document.getElementById('main-nav');
    const backdrop = document.getElementById('nav-backdrop');
    if (!toggle || !nav) return;

    const setOpen = (isOpen) => {
        nav.classList.toggle('open', isOpen);
        toggle.classList.toggle('open', isOpen);
        toggle.setAttribute('aria-expanded', String(isOpen));
        toggle.setAttribute('aria-label', isOpen ? 'Menüyü kapat' : 'Menüyü aç');
        document.documentElement.classList.toggle('nav-open', isOpen);
        document.body.classList.toggle('nav-open', isOpen);
        if (backdrop) {
            backdrop.hidden = !isOpen;
            backdrop.classList.toggle('is-open', isOpen);
        }
    };

    toggle.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        setOpen(!nav.classList.contains('open'));
    });

    backdrop?.addEventListener('click', () => setOpen(false));

    nav.querySelectorAll('.nav-link, .nav-auth-mobile a, [data-open-guest-chat]').forEach((link) => {
        link.addEventListener('click', () => setOpen(false));
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (document.getElementById('gc-panel') && !document.getElementById('gc-panel').hidden) {
                return;
            }
            setOpen(false);
        }
    });

    window.ttlCloseSiteNav = () => setOpen(false);

    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) setOpen(false);
    });
}

/* ─── Scroll reveal ─── */
function initScrollReveal() {
    const elements = document.querySelectorAll('.reveal, .reveal-right, .reveal-scale');
    if (!elements.length) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (prefersReduced) {
        elements.forEach((el) => el.classList.add('visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;

                const el = entry.target;
                const delay = parseInt(el.dataset.delay || '0', 10);

                setTimeout(() => el.classList.add('visible'), delay);
                observer.unobserve(el);
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
    );

    elements.forEach((el) => observer.observe(el));

    // Hero elements: trigger immediately on load
    document.querySelectorAll('.hero .reveal, .hero .reveal-right, .cd-hero .reveal, .cd-hero .reveal-right, .id-hero .reveal').forEach((el) => {
        const delay = parseInt(el.dataset.delay || '0', 10);
        setTimeout(() => el.classList.add('visible'), 100 + delay);
    });

    // Page hero: trigger on load
    document.querySelectorAll('.page-hero .reveal').forEach((el) => {
        const delay = parseInt(el.dataset.delay || '0', 10);
        setTimeout(() => el.classList.add('visible'), 80 + delay);
    });
}

/* ─── Header scroll effect ─── */
function initHeaderScroll() {
    const header = document.getElementById('site-header');
    if (!header) return;

    const onScroll = () => {
        header.classList.toggle('scrolled', window.scrollY > 20);
    };

    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
}

/* ─── Animated counters ─── */
function initCounters() {
    const counters = document.querySelectorAll('[data-count]');
    if (!counters.length) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const animate = (el) => {
        const target = parseInt(el.dataset.count, 10);
        const suffix = el.dataset.suffix || '';
        if (prefersReduced) {
            el.textContent = String(target) + suffix;
            return;
        }

        const duration = 1800;
        const start = performance.now();

        const step = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = String(Math.floor(eased * target)) + (progress === 1 ? suffix : '');
            if (progress < 1) requestAnimationFrame(step);
            else el.textContent = String(target) + suffix;
        };

        requestAnimationFrame(step);
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                animate(entry.target);
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.5 }
    );

    counters.forEach((el) => observer.observe(el));
}

/* ─── Hero journey animation ─── */
function initHeroJourney() {
    const widget = document.getElementById('journey-widget');
    if (!widget) return;

    const slides = widget.querySelectorAll('.journey-slide');
    const stepItems = widget.querySelectorAll('.journey-step');
    const stepLabel = document.getElementById('journey-step-label');
    const progressFill = document.getElementById('journey-progress-fill');
    const labels = ['Kayıt Ol', 'Ara & Seç', 'Üye Ol', 'Takvim', 'Canlı Ders'];

    let current = 0;
    const total = slides.length;
    const duration = 4000;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function goTo(index) {
        slides[current]?.classList.remove('active');
        slides[current]?.classList.add('exit');
        stepItems[current]?.classList.remove('active');
        stepItems[current]?.classList.add('done');

        current = index;

        slides.forEach((slide, i) => {
            slide.classList.toggle('exit', i !== current);
            slide.classList.toggle('active', i === current);
        });

        stepItems.forEach((step, i) => {
            step.classList.toggle('active', i === current);
            step.classList.toggle('done', i < current);
        });

        if (stepLabel) stepLabel.textContent = labels[current];
        if (progressFill) progressFill.style.width = `${((current + 1) / total) * 100}%`;
    }

    if (!prefersReduced) {
        setInterval(() => {
            const next = (current + 1) % total;
            if (next === 0) {
                stepItems.forEach((step) => step.classList.remove('done'));
            }
            goTo(next);
        }, duration);
    }

    if (progressFill) progressFill.style.width = `${(1 / total) * 100}%`;

    initDeviceShowcase();
}

function initDeviceShowcase() {
    const showcase = document.getElementById('device-showcase');
    if (!showcase) return;

    const frame = document.getElementById('device-frame');
    const devices = ['desktop', 'tablet', 'phone'];

    let index = 0;
    let timer = null;
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function setDevice(device) {
        index = devices.indexOf(device);
        if (index < 0) index = 0;
        device = devices[index];

        showcase.dataset.device = device;

        if (frame && !prefersReduced) {
            frame.classList.remove('is-switching');
            void frame.offsetWidth;
            frame.classList.add('is-switching');
        }
    }

    function nextDevice() {
        setDevice(devices[(index + 1) % devices.length]);
    }

    function resetTimer() {
        clearInterval(timer);
        if (!prefersReduced) {
            timer = setInterval(nextDevice, 7000);
        }
    }

    setDevice('desktop');
    resetTimer();
}

/* ─── Section carousels (kurslar, eğitmenler) ─── */
function initSectionCarousels() {
    document.querySelectorAll('.section-carousel').forEach((carousel) => {
        const track = carousel.querySelector('.carousel-track');
        const slides = Array.from(carousel.querySelectorAll('.carousel-slide'));
        const prevBtn = carousel.querySelector('.carousel-prev');
        const nextBtn = carousel.querySelector('.carousel-next');
        const dotsContainer = carousel.querySelector('.carousel-dots');

        if (!track || slides.length === 0) return;

        const perView = parseInt(carousel.dataset.perView || '3', 10);
        const perViewTablet = parseInt(carousel.dataset.perViewTablet || '2', 10);
        const perViewMobile = parseInt(carousel.dataset.perViewMobile || '1', 10);
        const autoplayMs = parseInt(carousel.dataset.autoplay || '5000', 10);
        const dotLabel = carousel.dataset.dotLabel || 'Slayt';

        let currentIndex = 0;
        let autoplayTimer = null;

        const getSlidesPerView = () => {
            if (window.innerWidth <= 640) return perViewMobile;
            if (window.innerWidth <= 1024) return perViewTablet;
            return perView;
        };

        const getMaxIndex = () => Math.max(0, slides.length - getSlidesPerView());

        function updateSlideWidths() {
            const pct = 100 / getSlidesPerView();
            slides.forEach((slide) => {
                slide.style.flex = `0 0 ${pct}%`;
            });
        }

        function buildDots() {
            if (!dotsContainer) return;
            dotsContainer.innerHTML = '';
            const max = getMaxIndex();

            for (let i = 0; i <= max; i++) {
                const dot = document.createElement('button');
                dot.type = 'button';
                dot.className = `carousel-dot${i === currentIndex ? ' active' : ''}`;
                dot.setAttribute('aria-label', `${dotLabel} ${i + 1}`);
                dot.addEventListener('click', () => goTo(i));
                dotsContainer.appendChild(dot);
            }
        }

        function update() {
            const max = getMaxIndex();
            if (currentIndex > max) currentIndex = 0;

            updateSlideWidths();
            const offset = (currentIndex * 100) / getSlidesPerView();
            track.style.transform = `translateX(-${offset}%)`;

            if (prevBtn) prevBtn.disabled = currentIndex === 0;
            if (nextBtn) nextBtn.disabled = currentIndex >= max;

            dotsContainer?.querySelectorAll('.carousel-dot').forEach((dot, i) => {
                dot.classList.toggle('active', i === currentIndex);
            });
        }

        function goTo(index) {
            currentIndex = index;
            update();
            resetAutoplay();
        }

        function next() {
            const max = getMaxIndex();
            currentIndex = currentIndex >= max ? 0 : currentIndex + 1;
            update();
            resetAutoplay();
        }

        function prev() {
            const max = getMaxIndex();
            currentIndex = currentIndex <= 0 ? max : currentIndex - 1;
            update();
            resetAutoplay();
        }

        function resetAutoplay() {
            clearInterval(autoplayTimer);
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!prefersReduced && autoplayMs > 0) {
                autoplayTimer = setInterval(next, autoplayMs);
            }
        }

        prevBtn?.addEventListener('click', prev);
        nextBtn?.addEventListener('click', next);

        carousel.addEventListener('mouseenter', () => clearInterval(autoplayTimer));
        carousel.addEventListener('mouseleave', resetAutoplay);
        carousel.addEventListener('focusin', () => clearInterval(autoplayTimer));
        carousel.addEventListener('focusout', (e) => {
            if (!carousel.contains(e.relatedTarget)) resetAutoplay();
        });

        let touchStartX = 0;
        carousel.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0]?.clientX || 0;
            clearInterval(autoplayTimer);
        }, { passive: true });
        carousel.addEventListener('touchend', (e) => {
            const dx = (e.changedTouches[0]?.clientX || 0) - touchStartX;
            if (Math.abs(dx) > 48) {
                if (dx < 0) next();
                else prev();
            } else {
                resetAutoplay();
            }
        }, { passive: true });

        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                buildDots();
                update();
            }, 150);
        });

        buildDots();
        update();
        resetAutoplay();
    });
}

/* ─── Katalog filtre (kurs / eğitmen / kesit) ─── */
function initCatalogFilters() {
    document.querySelectorAll('[data-catalog-filter]').forEach((toolbar) => {
        const gridId = toolbar.getAttribute('data-grid');
        const grid = gridId ? document.getElementById(gridId) : null;
        if (!grid) return;

        const searchInput = toolbar.querySelector('[data-catalog-search]');
        const categoryWrap = toolbar.querySelector('[data-catalog-categories]');
        const emptyEl = toolbar.parentElement
            ? toolbar.parentElement.querySelector('[data-catalog-empty]')
            : null;
        const items = Array.from(grid.querySelectorAll('.catalog-item, [data-category]'));

        let activeCategory = 'all';
        let query = '';

        function normalize(text) {
            return String(text || '')
                .toLocaleLowerCase('tr-TR')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '');
        }

        function apply() {
            const q = normalize(query.trim());
            let visible = 0;

            items.forEach((item) => {
                const category = item.getAttribute('data-category') || '';
                const haystack = normalize(item.getAttribute('data-search') || item.textContent || '');
                const matchCategory = activeCategory === 'all' || category === activeCategory;
                const matchSearch = q === '' || haystack.includes(q);
                const show = matchCategory && matchSearch;
                item.classList.toggle('is-hidden', !show);
                item.hidden = !show;
                if (show) visible += 1;
            });

            if (emptyEl) {
                emptyEl.hidden = visible > 0;
            }
        }

        if (categoryWrap) {
            categoryWrap.addEventListener('click', (e) => {
                const btn = e.target.closest('.filter-btn');
                if (!btn) return;
                categoryWrap.querySelectorAll('.filter-btn').forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                activeCategory = btn.getAttribute('data-filter') || 'all';
                apply();
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', () => {
                query = searchInput.value || '';
                apply();
            });
        }

        apply();
    });
}

/* ─── Testimonials carousel ─── */
function initTestimonialCarousel() {
    const carousel = document.getElementById('testimonials-carousel');
    if (!carousel) return;

    const track = carousel.querySelector('.testimonials-track');
    const slides = Array.from(carousel.querySelectorAll('.testimonial-slide'));
    const prevBtn = carousel.querySelector('.carousel-prev');
    const nextBtn = carousel.querySelector('.carousel-next');
    const dotsContainer = carousel.querySelector('.carousel-dots');

    if (!track || slides.length === 0) return;

    let currentIndex = 0;
    let autoplayTimer = null;

    const getSlidesPerView = () => {
        if (window.innerWidth <= 768) return 1;
        if (window.innerWidth <= 1100) return 2;
        return 3;
    };
    const getMaxIndex = () => Math.max(0, slides.length - getSlidesPerView());

    function updateSlideWidths() {
        const pct = 100 / getSlidesPerView();
        slides.forEach((slide) => {
            slide.style.flex = `0 0 ${pct}%`;
        });
    }

    function buildDots() {
        if (!dotsContainer) return;
        dotsContainer.innerHTML = '';
        const max = getMaxIndex();

        for (let i = 0; i <= max; i++) {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = `carousel-dot${i === currentIndex ? ' active' : ''}`;
            dot.setAttribute('aria-label', `Yorum ${i + 1}`);
            dot.addEventListener('click', () => goTo(i));
            dotsContainer.appendChild(dot);
        }
    }

    function update() {
        const max = getMaxIndex();
        if (currentIndex > max) currentIndex = 0;

        updateSlideWidths();
        const offset = (currentIndex * 100) / getSlidesPerView();
        track.style.transform = `translateX(-${offset}%)`;

        if (prevBtn) prevBtn.disabled = currentIndex === 0;
        if (nextBtn) nextBtn.disabled = currentIndex >= max;

        dotsContainer?.querySelectorAll('.carousel-dot').forEach((dot, i) => {
            dot.classList.toggle('active', i === currentIndex);
        });
    }

    function goTo(index) {
        currentIndex = index;
        update();
        resetAutoplay();
    }

    function next() {
        const max = getMaxIndex();
        currentIndex = currentIndex >= max ? 0 : currentIndex + 1;
        update();
        resetAutoplay();
    }

    function prev() {
        const max = getMaxIndex();
        currentIndex = currentIndex <= 0 ? max : currentIndex - 1;
        update();
        resetAutoplay();
    }

    function resetAutoplay() {
        clearInterval(autoplayTimer);
        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!prefersReduced) {
            autoplayTimer = setInterval(next, 5000);
        }
    }

    prevBtn?.addEventListener('click', prev);
    nextBtn?.addEventListener('click', next);

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            buildDots();
            update();
        }, 150);
    });

    buildDots();
    update();
    resetAutoplay();
}

/* ─── Ön görüşme randevu takvimi ─── */
function initAppointmentCalendar() {
    const board = document.getElementById('appointment-board');
    if (!board) return;

    const dataEl = document.getElementById('appt-availability-data');
    let availability = { days: [], duration: 30, meeting_types: {} };
    try {
        availability = JSON.parse(dataEl?.textContent || '{}');
    } catch (_) {}

    const dayMap = {};
    (availability.days || []).forEach((d) => { dayMap[d.date] = d; });

    const availableDates = Object.keys(dayMap).sort();
    if (!availableDates.length) {
        const slotsTitle = document.getElementById('appt-slots-title');
        if (slotsTitle) slotsTitle.textContent = 'Şu an uygun slot bulunmuyor.';
        return;
    }

    const monthLabel = document.getElementById('appt-month-label');
    const daysEl = document.getElementById('appt-days');
    const slotsEl = document.getElementById('appt-slots');
    const slotsTitle = document.getElementById('appt-slots-title');
    const selectedBox = document.getElementById('appt-selected');
    const selectedText = document.getElementById('appt-selected-text');
    const dateInput = document.getElementById('appt-date');
    const timeInput = document.getElementById('appt-time');
    const submitBtn = document.getElementById('appt-submit');
    const form = document.getElementById('appointment-form');
    const errorEl = document.getElementById('appt-error');
    const successEl = document.getElementById('appt-success');
    const prevBtn = document.getElementById('appt-prev');
    const nextBtn = document.getElementById('appt-next');

    const monthNames = ['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'];
    const firstAvail = availableDates[0];
    let viewYear = Number(firstAvail.slice(0, 4));
    let viewMonth = Number(firstAvail.slice(5, 7)) - 1;
    let selectedDate = '';
    let selectedTime = '';

    function pad(n) { return String(n).padStart(2, '0'); }

    function renderMonth() {
        monthLabel.textContent = `${monthNames[viewMonth]} ${viewYear}`;
        daysEl.innerHTML = '';

        const first = new Date(viewYear, viewMonth, 1);
        // Monday-first offset
        let startOffset = (first.getDay() + 6) % 7;
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

        for (let i = 0; i < startOffset; i++) {
            const empty = document.createElement('span');
            empty.className = 'appt-day is-empty';
            daysEl.appendChild(empty);
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const dateStr = `${viewYear}-${pad(viewMonth + 1)}-${pad(d)}`;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'appt-day';
            btn.textContent = String(d);
            btn.dataset.date = dateStr;

            const info = dayMap[dateStr];
            if (!info) {
                btn.classList.add('is-disabled');
                btn.disabled = true;
            } else {
                btn.classList.add('is-available');
                btn.setAttribute('aria-label', `${info.weekday} ${info.label}`);
                btn.addEventListener('click', () => selectDate(dateStr));
            }

            if (dateStr === selectedDate) btn.classList.add('is-selected');
            daysEl.appendChild(btn);
        }

        const hasPrev = availableDates.some((d) => {
            const y = Number(d.slice(0, 4));
            const m = Number(d.slice(5, 7)) - 1;
            return y < viewYear || (y === viewYear && m < viewMonth);
        });
        const hasNext = availableDates.some((d) => {
            const y = Number(d.slice(0, 4));
            const m = Number(d.slice(5, 7)) - 1;
            return y > viewYear || (y === viewYear && m > viewMonth);
        });
        prevBtn.disabled = !hasPrev;
        nextBtn.disabled = !hasNext;
    }

    function selectDate(dateStr) {
        selectedDate = dateStr;
        selectedTime = '';
        dateInput.value = dateStr;
        timeInput.value = '';
        renderMonth();
        renderSlots();
        updateSelected();
    }

    function renderSlots() {
        slotsEl.innerHTML = '';
        const info = dayMap[selectedDate];
        if (!info) {
            slotsTitle.textContent = 'Önce bir gün seçin';
            return;
        }

        slotsTitle.textContent = `${info.weekday}, ${info.label}: uygun saatler`;
        info.times.forEach((time) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'appt-slot' + (time === selectedTime ? ' is-selected' : '');
            btn.textContent = time;
            btn.setAttribute('role', 'option');
            btn.addEventListener('click', () => {
                selectedTime = time;
                timeInput.value = time;
                renderSlots();
                updateSelected();
            });
            slotsEl.appendChild(btn);
        });
    }

    function updateSelected() {
        const ready = Boolean(selectedDate && selectedTime);
        submitBtn.disabled = !ready;
        if (!ready) {
            selectedBox.hidden = true;
            return;
        }
        const info = dayMap[selectedDate];
        selectedBox.hidden = false;
        selectedText.textContent = `${info.weekday} ${info.label} · ${selectedTime}`;
    }

    prevBtn.addEventListener('click', () => {
        viewMonth -= 1;
        if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
        renderMonth();
    });

    nextBtn.addEventListener('click', () => {
        viewMonth += 1;
        if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
        renderMonth();
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        errorEl.hidden = true;
        successEl.hidden = true;

        if (!selectedDate || !selectedTime) {
            errorEl.textContent = 'Lütfen gün ve saat seçin.';
            errorEl.hidden = false;
            return;
        }

        const payload = {
            name: (document.getElementById('appt-name')?.value || '').trim(),
            phone: (document.getElementById('appt-phone')?.value || '').trim(),
            email: (document.getElementById('appt-email')?.value || '').trim(),
            type: form.querySelector('input[name="type"]:checked')?.value || '',
            note: (document.getElementById('appt-note')?.value || '').trim(),
            date: selectedDate,
            time: selectedTime,
            _csrf: board.dataset.csrf || '',
        };

        submitBtn.disabled = true;
        submitBtn.textContent = 'Gönderiliyor...';

        try {
            const res = await fetch(board.dataset.api, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': board.dataset.csrf || '',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.error || 'Randevu oluşturulamadı.');
            }

            // Slotu yerelden kaldır
            dayMap[selectedDate].times = dayMap[selectedDate].times.filter((t) => t !== selectedTime);
            if (!dayMap[selectedDate].times.length) {
                delete dayMap[selectedDate];
                const idx = availableDates.indexOf(selectedDate);
                if (idx >= 0) availableDates.splice(idx, 1);
            }

            successEl.textContent = data.message || 'Randevunuz alındı.';
            successEl.hidden = false;
            form.reset();
            form.querySelector('input[name="type"]')?.setAttribute('checked', 'checked');
            const firstType = form.querySelector('input[name="type"]');
            if (firstType) firstType.checked = true;
            selectedDate = '';
            selectedTime = '';
            dateInput.value = '';
            timeInput.value = '';
            renderMonth();
            renderSlots();
            updateSelected();
        } catch (err) {
            errorEl.textContent = err.message || 'Bir hata oluştu.';
            errorEl.hidden = false;
            submitBtn.disabled = false;
        } finally {
            submitBtn.textContent = 'Randevu Planla';
            updateSelected();
        }
    });

    renderMonth();
    // İlk uygun günü otomatik seç
    selectDate(firstAvail);
}

/* ─── Metrics story animations ─── */
function initMetricsStory() {
    const section = document.getElementById('metrics-story');
    if (!section) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const activate = () => {
        section.classList.add('is-inview');

        section.querySelectorAll('.metric-ring-fill').forEach((ring) => {
            const pct = parseInt(ring.dataset.progress || '0', 10);
            const circumference = 2 * Math.PI * 32;
            ring.style.strokeDasharray = String(circumference);
            if (prefersReduced) {
                ring.style.strokeDashoffset = String(circumference * (1 - pct / 100));
                return;
            }
            requestAnimationFrame(() => {
                ring.style.strokeDashoffset = String(circumference * (1 - pct / 100));
            });
        });
    };

    if (prefersReduced) {
        activate();
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                activate();
                observer.unobserve(entry.target);
            });
        },
        { threshold: 0.25 }
    );

    observer.observe(section);
}

/* ─── Eğitim süreci: tanışma → canlı oturum → kayıt ─── */
function initProcessStory() {
    const story = document.getElementById('process-story');
    if (!story) return;

    const stage = story.querySelector('.process-stage');
    const scenes = Array.from(story.querySelectorAll('.process-scene'));
    const steps = Array.from(document.querySelectorAll('#process-steps .process-step'));
    const fill = document.getElementById('process-progress-fill');
    const timerEl = document.getElementById('call-timer');

    if (!stage || scenes.length === 0) return;

    const modes = ['chat', 'call', 'done'];
    const devices = ['desktop', 'tablet', 'phone'];
    const deviceLabels = { desktop: 'Bilgisayar', tablet: 'Tablet', phone: 'Telefon' };
    const dwell = [5800, 6400, 5600];
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const deviceEl = document.getElementById('process-device');
    const deviceFrame = deviceEl?.querySelector('.story-device-frame');
    const deviceLabel = deviceEl?.querySelector('[data-device-label]');

    let current = 0;
    let timer = null;
    let callTick = null;
    let callSeconds = 12;
    let inView = false;

    function setDevice(device) {
        if (!deviceEl || deviceEl.dataset.device === device) return;
        deviceEl.dataset.device = device;
        if (deviceLabel) deviceLabel.textContent = deviceLabels[device] || device;
        if (deviceFrame && !prefersReduced) {
            deviceFrame.classList.remove('is-switching');
            void deviceFrame.offsetWidth;
            deviceFrame.classList.add('is-switching');
        }
    }

    function replay(scene) {
        scene.classList.remove('is-active');
        void scene.offsetWidth;
        scene.classList.add('is-active');
    }

    function stopCallClock() {
        if (callTick) {
            clearInterval(callTick);
            callTick = null;
        }
    }

    function startCallClock() {
        stopCallClock();
        callSeconds = 12;
        if (!timerEl || prefersReduced) return;
        const paint = () => {
            const m = String(Math.floor(callSeconds / 60)).padStart(2, '0');
            const s = String(callSeconds % 60).padStart(2, '0');
            timerEl.textContent = `${m}:${s}`;
        };
        paint();
        callTick = setInterval(() => {
            callSeconds += 1;
            paint();
        }, 1000);
    }

    function goTo(index, { restart = true } = {}) {
        current = (index + scenes.length) % scenes.length;
        stage.dataset.mode = modes[current];
        setDevice(devices[current]);

        scenes.forEach((scene, i) => {
            if (i === current) {
                if (restart) replay(scene);
                else scene.classList.add('is-active');
            } else {
                scene.classList.remove('is-active');
            }
        });

        steps.forEach((step, i) => step.classList.toggle('is-active', i === current));

        if (fill) {
            fill.style.width = `${((current + 1) / scenes.length) * 100}%`;
        }

        if (current === 1) startCallClock();
        else stopCallClock();

        scheduleNext();
    }

    function scheduleNext() {
        clearTimeout(timer);
        if (prefersReduced || !inView) return;
        timer = setTimeout(() => goTo(current + 1), dwell[current]);
    }

    steps.forEach((step, i) => {
        const activate = () => goTo(i);
        step.addEventListener('click', activate);
        step.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                activate();
            }
        });
    });

    if (prefersReduced) {
        goTo(0, { restart: false });
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                inView = entry.isIntersecting;
                if (inView) {
                    goTo(current, { restart: true });
                } else {
                    clearTimeout(timer);
                    stopCallClock();
                }
            });
        },
        { threshold: 0.35 }
    );

    observer.observe(story);
}

/* ─── Eğitim yaklaşımı hikâyesi ─── */
function initApproachStory() {
    const story = document.getElementById('approach-story');
    if (!story) return;

    const scenes = Array.from(story.querySelectorAll('.approach-scene'));
    const steps = Array.from(story.querySelectorAll('.approach-step'));
    const fill = document.getElementById('approach-progress-fill');
    if (!scenes.length) return;

    const dwell = [5200, 5200, 5200, 5600];
    const devices = ['desktop', 'tablet', 'phone', 'tablet'];
    const deviceLabels = { desktop: 'Bilgisayar', tablet: 'Tablet', phone: 'Telefon' };
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const deviceEl = document.getElementById('approach-device');
    const deviceFrame = deviceEl?.querySelector('.story-device-frame');
    const deviceLabel = deviceEl?.querySelector('[data-device-label]');
    let current = 0;
    let timer = null;
    let inView = false;

    function setDevice(device) {
        if (!deviceEl || deviceEl.dataset.device === device) return;
        deviceEl.dataset.device = device;
        if (deviceLabel) deviceLabel.textContent = deviceLabels[device] || device;
        if (deviceFrame && !prefersReduced) {
            deviceFrame.classList.remove('is-switching');
            void deviceFrame.offsetWidth;
            deviceFrame.classList.add('is-switching');
        }
    }

    function replay(scene) {
        scene.classList.remove('is-active');
        void scene.offsetWidth;
        scene.classList.add('is-active');
    }

    function goTo(index) {
        current = (index + scenes.length) % scenes.length;
        setDevice(devices[current]);

        scenes.forEach((scene, i) => {
            if (i === current) replay(scene);
            else scene.classList.remove('is-active');
        });

        steps.forEach((step, i) => {
            const on = i === current;
            step.classList.toggle('is-active', on);
            step.setAttribute('aria-selected', on ? 'true' : 'false');
        });

        if (fill) fill.style.width = `${((current + 1) / scenes.length) * 100}%`;
        scheduleNext();
    }

    function scheduleNext() {
        clearTimeout(timer);
        if (prefersReduced || !inView) return;
        timer = setTimeout(() => goTo(current + 1), dwell[current]);
    }

    steps.forEach((step, i) => {
        step.addEventListener('click', () => goTo(i));
    });

    if (prefersReduced) {
        goTo(0);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                inView = entry.isIntersecting;
                if (inView) goTo(current);
                else clearTimeout(timer);
            });
        },
        { threshold: 0.3 }
    );

    observer.observe(story);
}

/* ─── Türkiye iller haritası ─── */
function initTurkeyMap() {
    const root = document.getElementById('turkey-map');
    if (!root) return;

    let counts = {};
    try {
        counts = JSON.parse(root.dataset.cityCounts || '{}') || {};
    } catch (e) {
        counts = {};
    }

    const tooltip = document.getElementById('tr-map-tooltip');
    const groups = Array.from(root.querySelectorAll('g[data-city-name]'));
    if (!groups.length) return;

    const positive = Object.values(counts)
        .map((n) => Number(n) || 0)
        .filter((n) => n > 0);
    const maxCount = Math.max(...positive, 1);

    function densityLevel(count) {
        if (count <= 0) return 0;
        const ratio = count / maxCount;
        if (ratio >= 0.7) return 4;
        if (ratio >= 0.4) return 3;
        if (ratio >= 0.2) return 2;
        return 1;
    }

    groups.forEach((g) => {
        const name = g.getAttribute('data-city-name') || '';
        const count = Number(counts[name] || 0);
        const density = densityLevel(count);
        g.setAttribute('data-students', String(count));
        g.setAttribute('data-density', String(density));
        g.classList.toggle('has-students', count > 0);
        g.setAttribute('tabindex', '0');
        g.setAttribute('role', 'button');
        g.setAttribute('aria-label', `${name}: ${count} öğrenci`);
    });

    function showTip(name, count, clientX, clientY) {
        if (!tooltip) return;
        tooltip.hidden = false;
        tooltip.innerHTML = `<strong>${name}</strong><span>${count} öğrenci</span>`;
        const rect = root.getBoundingClientRect();
        let left = clientX - rect.left;
        let top = clientY - rect.top - 12;
        const tipW = tooltip.offsetWidth || 140;
        const tipH = tooltip.offsetHeight || 48;
        left = Math.max(tipW / 2 + 8, Math.min(rect.width - tipW / 2 - 8, left));
        top = Math.max(tipH + 8, top);
        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${top}px`;
    }

    function hideTip() {
        if (!tooltip) return;
        tooltip.hidden = true;
    }

    groups.forEach((g) => {
        const activate = (e) => {
            const name = g.getAttribute('data-city-name') || '';
            const count = Number(g.getAttribute('data-students') || 0);
            groups.forEach((other) => other.classList.toggle('is-active', other === g));
            const point = e.touches?.[0] || e;
            const x = point.clientX ?? (root.getBoundingClientRect().left + root.clientWidth / 2);
            const y = point.clientY ?? (root.getBoundingClientRect().top + 40);
            showTip(name, count, x, y);
        };

        g.addEventListener('mouseenter', activate);
        g.addEventListener('mousemove', activate);
        g.addEventListener('focus', (e) => {
            const box = g.getBoundingClientRect();
            activate({
                clientX: box.left + box.width / 2,
                clientY: box.top + box.height / 2,
            });
        });
        g.addEventListener('mouseleave', () => {
            g.classList.remove('is-active');
            hideTip();
        });
        g.addEventListener('blur', () => {
            g.classList.remove('is-active');
            hideTip();
        });
        g.addEventListener('click', activate);
    });

    root.addEventListener('mouseleave', () => {
        groups.forEach((g) => g.classList.remove('is-active'));
        hideTip();
    });
}

/* ─── Ana sayfa ders / canlı yayın pop-up ─── */
function initHomeAlerts() {
    const root = document.getElementById('home-alert');
    const dataEl = document.getElementById('home-alerts-data');
    if (!root || !dataEl) return;

    const titleEl = document.getElementById('home-alert-title');
    const textEl = document.getElementById('home-alert-text');
    const textSoloEl = document.getElementById('home-alert-text-solo');
    const timerEl = document.getElementById('home-alert-timer');
    const kickerEl = document.getElementById('home-alert-kicker');
    const countdownEl = document.getElementById('home-alert-countdown');
    const linkEl = document.getElementById('home-alert-link');
    const storagePrefix = 'ttl_home_alert_v3:';
    const api = window.TTL_HOME_ALERTS_API || '';
    let hideTimer = null;
    let countdownTimer = null;
    let halfReshowTimer = null;
    let queue = [];
    let showing = false;
    let currentItem = null;

    function formatStreamCountdown(remainingSec, status) {
        if (status === 'ended') return 'Yayın sona erdi';
        if (remainingSec <= 0 || status === 'live') return 'Canlı yayın başladı';
        const total = Math.max(0, remainingSec);
        const days = Math.floor(total / 86400);
        const hours = Math.floor((total % 86400) / 3600);
        const minutes = Math.floor((total % 3600) / 60);
        return `${days} gün ${hours} saat ${minutes} dakika kaldı`;
    }

    function stopCountdownTick() {
        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
    }

    function startCountdownTick(item) {
        stopCountdownTick();
        if (!countdownEl || item.kind !== 'stream' || !item.startsTs) {
            if (timerEl) timerEl.hidden = true;
            return;
        }
        if (timerEl) timerEl.hidden = false;
        const render = () => {
            const remaining = item.startsTs - Math.floor(Date.now() / 1000);
            countdownEl.textContent = formatStreamCountdown(remaining, item.status || 'scheduled');
        };
        render();
        // Son 30 dk: her saniye güncelle ki dakika değişimi görünür olsun
        const intervalMs = item.phase === 'half' ? 1000 : 15000;
        countdownTimer = window.setInterval(render, intervalMs);
    }

    function seenKey(key) {
        return storagePrefix + key;
    }

    function hasSeen(key) {
        try {
            return localStorage.getItem(seenKey(key)) === '1';
        } catch (e) {
            return false;
        }
    }

    function markSeen(key) {
        try {
            localStorage.setItem(seenKey(key), '1');
        } catch (e) { /* ignore */ }
    }

    function unmarkSeen(key) {
        try {
            localStorage.removeItem(seenKey(key));
        } catch (e) { /* ignore */ }
    }

    function streamPhaseKey(streamId, phase) {
        // Son 30 dk: her takvim dakikası için ayrı anahtar → başlayana kadar her dk tekrar çıkar
        if (phase === 'half') {
            const minuteBucket = Math.floor(Date.now() / 60000);
            return `stream:${streamId}:half:${minuteBucket}`;
        }
        return `stream:${streamId}:${phase}`;
    }

    /** Öncelik: kurs dersi (1 kez) → sonra canlı yayın */
    function prioritizeQueue(items) {
        const lessons = [];
        const streams = [];
        (items || []).forEach((item) => {
            if (item.kind === 'lesson') lessons.push(item);
            else streams.push(item);
        });
        return lessons.concat(streams);
    }

    function buildQueue(payload) {
        const lessons = [];
        const streams = [];

        (payload.lessons || []).forEach((lesson) => {
            const key = `lesson:${lesson.id}`;
            if (hasSeen(key)) return;
            lessons.push({
                key,
                kind: 'lesson',
                phase: '',
                kicker: 'Ders başladı',
                title: lesson.course_title || 'Kurs',
                text: lesson.message || '',
                url: lesson.url || '',
                ttlSec: 0,
            });
        });

        (payload.streams || []).forEach((stream) => {
            const phases = Array.from(stream.phases || []);
            const order = { started: 0, half: 1, hour: 2, day: 3 };
            phases.sort((a, b) => (order[a.phase] ?? 9) - (order[b.phase] ?? 9));
            for (let i = 0; i < phases.length; i += 1) {
                const phase = phases[i];
                const key = streamPhaseKey(stream.id, phase.phase);
                if (hasSeen(key)) continue;
                streams.push({
                    key,
                    kind: 'stream',
                    phase: phase.phase || '',
                    kicker: phase.kicker || 'Canlı yayın',
                    title: stream.title || 'Canlı yayın',
                    text: phase.message || 'Başlamasına kalan süre',
                    countdown: phase.countdown || '',
                    startsTs: Number(stream.starts_ts || 0),
                    status: stream.status || 'scheduled',
                    url: stream.url || '',
                    ttlSec: Number(phase.ttl_sec || 0),
                });
                break;
            }
        });

        // Çakışmada önce ders popup'ı, kapanınca canlı yayın
        return lessons.concat(streams);
    }

    function scheduleHalfReshow(item) {
        if (halfReshowTimer) {
            clearTimeout(halfReshowTimer);
            halfReshowTimer = null;
        }
        if (!item || item.phase !== 'half' || !item.startsTs) return;
        const remaining = item.startsTs - Math.floor(Date.now() / 1000);
        if (remaining <= 0) return;
        // Bir sonraki dakika kovasının başına kadar bekle (en az ~1 sn, en fazla 60 sn)
        const msIntoMinute = Date.now() % 60000;
        const waitMs = Math.max(1000, 60000 - msIntoMinute + 200);
        halfReshowTimer = window.setTimeout(() => {
            halfReshowTimer = null;
            poll();
        }, waitMs);
    }

    function hide(options) {
        const opts = options || {};
        const closed = currentItem;
        root.hidden = true;
        document.body.classList.remove('home-alert-open');
        showing = false;
        currentItem = null;
        stopCountdownTick();
        if (hideTimer) {
            clearTimeout(hideTimer);
            hideTimer = null;
        }
        if (!opts.skipHalfReshow) {
            scheduleHalfReshow(closed);
        }
        if (!opts.skipShowNext) {
            window.setTimeout(showNext, 350);
        }
    }

    function showItem(item) {
        if (!item || showing) return;
        showing = true;
        currentItem = item;
        markSeen(item.key);
        if (kickerEl) kickerEl.textContent = item.kicker || 'Bilgilendirme';
        if (titleEl) titleEl.textContent = item.title || '';

        if (item.kind === 'stream') {
            if (textSoloEl) textSoloEl.hidden = true;
            if (textEl) textEl.textContent = item.text || 'Başlamasına kalan süre';
            startCountdownTick(item);
        } else {
            stopCountdownTick();
            if (timerEl) timerEl.hidden = true;
            if (textSoloEl) {
                textSoloEl.hidden = !(item.text || '');
                textSoloEl.textContent = item.text || '';
            }
        }

        if (linkEl) {
            if (item.url) {
                linkEl.hidden = false;
                linkEl.href = item.url;
                linkEl.textContent = item.kind === 'stream' ? 'Yayına git' : 'Kursa git';
            } else {
                linkEl.hidden = true;
            }
        }
        root.hidden = false;
        document.body.classList.add('home-alert-open');
        root.querySelector('.home-alert-close')?.focus();

        if (item.ttlSec > 0) {
            hideTimer = window.setTimeout(() => hide(), item.ttlSec * 1000);
        }
    }

    function showNext() {
        if (showing) return;
        queue = prioritizeQueue(queue);
        const next = queue.shift();
        if (next) showItem(next);
    }

    function applyPayload(payload) {
        if (!payload || !payload.ok) return;
        queue = buildQueue(payload);
        showNext();
    }

    /**
     * Canlı yayın gösterilirken yeni ders gelirse: yayını geri al,
     * önce dersi göster, sonra aynı yayın uyarısını tekrar sıraya koy.
     */
    function preferLessonOverStream(fresh) {
        const pendingLessons = fresh.filter((item) => item.kind === 'lesson');
        if (!pendingLessons.length) return false;
        if (!showing || !currentItem || currentItem.kind !== 'stream') return false;

        const deferredStream = currentItem;
        unmarkSeen(deferredStream.key);
        hide({ skipHalfReshow: true, skipShowNext: true });

        const keys = new Set(pendingLessons.map((item) => item.key));
        const rest = fresh.filter((item) => item.kind !== 'lesson' || !keys.has(item.key));
        // Ertelenen yayın bu dakikada tekrar çıkabilsin
        const hasStream = rest.some((item) => item.key === deferredStream.key);
        queue = prioritizeQueue(
            pendingLessons.concat(hasStream ? rest : [deferredStream].concat(rest))
        );
        showNext();
        return true;
    }

    try {
        applyPayload(JSON.parse(dataEl.textContent || '{}'));
    } catch (e) {
        // ignore
    }

    root.querySelectorAll('[data-home-alert-close]').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            hide();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !root.hidden) {
            e.preventDefault();
            hide();
        }
    });

    async function poll() {
        if (!api) return;
        try {
            const res = await fetch(api, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            const fresh = buildQueue(data);

            if (preferLessonOverStream(fresh)) {
                return;
            }

            if (!showing) {
                applyPayload(data);
            } else {
                const keys = new Set(queue.map((q) => q.key));
                if (currentItem) keys.add(currentItem.key);
                fresh.forEach((item) => {
                    if (!keys.has(item.key)) queue.push(item);
                });
                queue = prioritizeQueue(queue);
            }
        } catch (err) { /* ignore */ }
    }

    window.setInterval(poll, 30000);
}

/* ─── Canlı yayın geri sayım ─── */
function initLivestreamCountdowns() {
    const nodes = Array.from(document.querySelectorAll('[data-lv-countdown]'));
    if (!nodes.length) return;

    function formatCountdown(remainingSec, status) {
        if (status === 'ended') return 'Yayın sona erdi';
        if (remainingSec <= 0 || status === 'live') return 'Canlı yayın başladı';
        const total = Math.max(0, remainingSec);
        const days = Math.floor(total / 86400);
        const hours = Math.floor((total % 86400) / 3600);
        const minutes = Math.floor((total % 3600) / 60);
        return `${days} gün ${hours} saat ${minutes} dakika kaldı`;
    }

    function tick() {
        const now = Math.floor(Date.now() / 1000);
        nodes.forEach((el) => {
            const startsTs = parseInt(el.getAttribute('data-starts-ts') || '0', 10);
            const status = el.getAttribute('data-status') || 'scheduled';
            if (!startsTs) return;
            const remaining = startsTs - now;
            el.textContent = formatCountdown(remaining, status);
            if (remaining <= 0 && status === 'scheduled') {
                el.setAttribute('data-status', 'live');
            }
        });
    }

    tick();
    window.setInterval(tick, 30000);
}

/* ─── Yayına katıl: süre dolmadan kilit + buton üstü uyarı ─── */
function initLivestreamJoinGate() {
    const nodes = Array.from(document.querySelectorAll('[data-lv-join-locked]'));
    if (!nodes.length) return;

    let floatingTip = document.getElementById('lv-join-floating-tip');
    if (!floatingTip) {
        floatingTip = document.createElement('div');
        floatingTip.id = 'lv-join-floating-tip';
        floatingTip.className = 'lv-join-floating-tip';
        floatingTip.hidden = true;
        document.body.appendChild(floatingTip);
    }

    let tipTimer = null;
    let tipAnchor = null;

    function formatWaitLabel(remainingSec) {
        if (!Number.isFinite(remainingSec) || remainingSec === Number.POSITIVE_INFINITY) {
            return 'Yayın henüz başlamadı';
        }
        const total = Math.max(0, remainingSec);
        const mins = Math.max(1, Math.ceil(total / 60));
        if (mins < 60) return `Son ${mins} dk`;
        const hours = Math.floor(mins / 60);
        const m = mins % 60;
        if (hours < 24) {
            return m > 0 ? `Son ${hours} sa ${m} dk` : `Son ${hours} sa`;
        }
        const days = Math.floor(hours / 24);
        const h = hours % 24;
        return h > 0 ? `Son ${days} gün ${h} sa` : `Son ${days} gün`;
    }

    function remainingOf(el) {
        const startsTs = parseInt(el.getAttribute('data-starts-ts') || '0', 10);
        const status = el.getAttribute('data-status') || 'scheduled';
        if (status === 'live') return 0;
        if (!startsTs) return Number.POSITIVE_INFINITY;
        return startsTs - Math.floor(Date.now() / 1000);
    }

    function unlock(el) {
        const url = el.getAttribute('data-join-url') || '';
        if (!url || el.dataset.unlocked === '1') return;
        el.dataset.unlocked = '1';
        hideTip();
        const isSm = el.classList.contains('btn-sm');
        const link = document.createElement('a');
        link.className = isSm ? 'btn btn-outline btn-sm' : 'btn btn-primary';
        link.href = url;
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = isSm ? 'Katıl' : 'Yayına katıl';
        el.replaceWith(link);
    }

    function placeTip(el) {
        const rect = el.getBoundingClientRect();
        floatingTip.hidden = false;
        // Ölçüm için bir kez yerleştir
        const tipW = floatingTip.offsetWidth || 120;
        const tipH = floatingTip.offsetHeight || 36;
        let left = rect.left + rect.width / 2 - tipW / 2;
        left = Math.max(8, Math.min(left, window.innerWidth - tipW - 8));
        let top = rect.top - tipH - 10;
        const below = top < 8;
        if (below) {
            top = rect.bottom + 10;
            floatingTip.classList.add('is-below');
        } else {
            floatingTip.classList.remove('is-below');
        }
        floatingTip.style.left = `${Math.round(left)}px`;
        floatingTip.style.top = `${Math.round(top)}px`;
    }

    function hideTip() {
        window.clearTimeout(tipTimer);
        tipTimer = null;
        tipAnchor = null;
        floatingTip.hidden = true;
        floatingTip.textContent = '';
        floatingTip.classList.remove('is-below');
        document.querySelectorAll('.lv-join-locked.is-tip-open').forEach((el) => {
            el.classList.remove('is-tip-open');
        });
    }

    function showTip(el, remaining, stickyMs) {
        tipAnchor = el;
        floatingTip.textContent = formatWaitLabel(remaining);
        el.classList.add('is-tip-open');
        placeTip(el);
        window.clearTimeout(tipTimer);
        if (stickyMs > 0) {
            tipTimer = window.setTimeout(hideTip, stickyMs);
        }
    }

    function onActivate(el, e) {
        e.preventDefault();
        e.stopPropagation();
        const remaining = remainingOf(el);
        if (remaining <= 0) {
            const url = el.getAttribute('data-join-url') || '';
            unlock(el);
            if (url) window.open(url, '_blank', 'noopener');
            return;
        }
        showTip(el, remaining, 2500);
    }

    nodes.forEach((el) => {
        el.addEventListener('click', (e) => onActivate(el, e));
        el.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') onActivate(el, e);
        });
        el.addEventListener('mouseenter', () => {
            const remaining = remainingOf(el);
            if (remaining <= 0) return;
            showTip(el, remaining, 0);
        });
        el.addEventListener('mouseleave', () => {
            if (tipAnchor === el && !tipTimer) hideTip();
        });
    });

    window.addEventListener('scroll', () => {
        if (tipAnchor && !floatingTip.hidden) placeTip(tipAnchor);
    }, { passive: true });
    window.addEventListener('resize', () => {
        if (tipAnchor && !floatingTip.hidden) placeTip(tipAnchor);
    });

    window.setInterval(() => {
        document.querySelectorAll('[data-lv-join-locked]').forEach((el) => {
            if (remainingOf(el) <= 0) unlock(el);
        });
    }, 5000);
}

/* ─── Video izleme popup (canlı yayın kaydı + kesitler) ─── */
function initLivestreamRecordingModal() {
    const triggers = Array.from(document.querySelectorAll('[data-lv-recording]'));
    const modal = document.getElementById('lv-recording-modal');
    if (!modal || !triggers.length) return;

    const titleEl = document.getElementById('lv-recording-title');
    const frameEl = document.getElementById('lv-recording-frame');
    if (!frameEl) return;

    function youtubeId(url) {
        const raw = String(url || '').trim();
        if (/^[a-zA-Z0-9_-]{11}$/.test(raw)) return raw;
        try {
            const u = new URL(raw);
            if (u.hostname.includes('youtu.be')) {
                return u.pathname.replace(/^\//, '').split('/')[0] || '';
            }
            if (u.hostname.includes('youtube.com') || u.hostname.includes('youtube-nocookie.com')) {
                if (u.pathname.startsWith('/embed/')) {
                    return u.pathname.split('/')[2] || '';
                }
                if (u.pathname.startsWith('/shorts/')) {
                    return u.pathname.split('/')[2] || '';
                }
                return u.searchParams.get('v') || '';
            }
        } catch (e) { /* ignore */ }
        return '';
    }

    function vimeoId(url) {
        try {
            const u = new URL(url);
            if (!u.hostname.includes('vimeo.com')) return '';
            const parts = u.pathname.split('/').filter(Boolean);
            const id = parts.find((p) => /^\d+$/.test(p));
            return id || '';
        } catch (e) {
            return '';
        }
    }

    function isDirectVideo(url) {
        return /\.(mp4|webm|ogg|mov)(\?|#|$)/i.test(url);
    }

    function buildPlayer(url) {
        const yt = youtubeId(url);
        if (yt) {
            const iframe = document.createElement('iframe');
            iframe.src = `https://www.youtube.com/embed/${encodeURIComponent(yt)}?autoplay=1&rel=0`;
            iframe.title = 'Video';
            iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            return iframe;
        }

        const vim = vimeoId(url);
        if (vim) {
            const iframe = document.createElement('iframe');
            iframe.src = `https://player.vimeo.com/video/${encodeURIComponent(vim)}?autoplay=1`;
            iframe.title = 'Video';
            iframe.allow = 'autoplay; fullscreen; picture-in-picture';
            iframe.allowFullscreen = true;
            return iframe;
        }

        if (isDirectVideo(url)) {
            const video = document.createElement('video');
            video.src = url;
            video.controls = true;
            video.autoplay = true;
            video.playsInline = true;
            return video;
        }

        const iframe = document.createElement('iframe');
        iframe.src = url;
        iframe.title = 'Video';
        iframe.allow = 'autoplay; fullscreen; picture-in-picture';
        iframe.allowFullscreen = true;
        return iframe;
    }

    function open(url, title) {
        if (!url) return;
        frameEl.innerHTML = '';
        if (titleEl) titleEl.textContent = title || 'Video';
        frameEl.appendChild(buildPlayer(url));
        modal.hidden = false;
        document.body.classList.add('lv-recording-open');
        modal.querySelector('.lv-recording-close')?.focus();
    }

    function close() {
        modal.hidden = true;
        document.body.classList.remove('lv-recording-open');
        frameEl.innerHTML = '';
    }

    triggers.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            open(
                btn.getAttribute('data-lv-recording-url') || '',
                btn.getAttribute('data-lv-recording-title') || 'Video'
            );
        });
    });

    modal.querySelectorAll('[data-lv-recording-close]').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            close();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) {
            e.preventDefault();
            close();
        }
    });
}

/* ─── Eğitmen detay: Hakkında kartına hafif mouse tilt ─── */
function initInstructorAboutTilt() {
    const card = document.querySelector('[data-id-tilt]');
    if (!card) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (window.matchMedia('(pointer: coarse)').matches) return;

    const maxTilt = 4.5;

    function onMove(e) {
        const rect = card.getBoundingClientRect();
        const x = (e.clientX - rect.left) / rect.width;
        const y = (e.clientY - rect.top) / rect.height;
        const rotateY = (x - 0.5) * maxTilt * 2;
        const rotateX = (0.5 - y) * maxTilt * 2;
        card.classList.add('is-tilting');
        card.style.transition = 'box-shadow 0.25s ease';
        card.style.transform = `perspective(900px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg)`;
    }

    function onLeave() {
        card.classList.remove('is-tilting');
        card.style.transition = 'transform 0.45s ease, box-shadow 0.25s ease';
        card.style.transform = 'perspective(900px) rotateX(0deg) rotateY(0deg)';
    }

    card.addEventListener('mousemove', onMove);
    card.addEventListener('mouseleave', onLeave);
}

/* ─── FAQ accordion: tek açık madde ─── */
function initFaqAccordion() {
    const list = document.getElementById('faq-list');
    if (!list) return;

    const items = Array.from(list.querySelectorAll('details.faq-item'));
    if (!items.length) return;

    items.forEach((item) => {
        item.addEventListener('toggle', () => {
            if (!item.open) return;
            items.forEach((other) => {
                if (other !== item) other.open = false;
            });
        });
    });
}

/* ─── Kurs detay: müfredat takvimi (tek açık hafta) ─── */
function initCourseDetailCalendar() {
    const root = document.querySelector('[data-cd-calendar]');
    if (!root) return;

    const weeks = Array.from(root.querySelectorAll('details.cd-week'));
    if (!weeks.length) return;

    weeks.forEach((week) => {
        week.addEventListener('toggle', () => {
            if (!week.open) return;
            weeks.forEach((other) => {
                if (other !== week) other.open = false;
            });
        });
    });
}

/* ─── Yazılım alan keşfi + seviye quiz ─── */
function initLevelQuiz() {
    const modal = document.getElementById('level-quiz-modal');
    if (!modal) return;

    // Popup site-main stacking context dışında kalsın (telefon/tablet dahil)
    if (modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }

    const tracks = {
        frontend: {
            key: 'frontend',
            label: 'Web Frontend',
            blurb: 'Arayüz, görsel deneyim ve etkileşim',
            desc: 'Görsel düzen, kullanıcı deneyimi ve tarayıcıda çalışan arayüzler seni daha çok çekiyor. HTML/CSS/JS ve modern arayüz araçlarıyla ilerlemek senin için doğal bir yol.',
            keywords: ['web', 'frontend', 'react', 'html', 'css', 'arayüz', 'ui'],
        },
        backend: {
            key: 'backend',
            label: 'Backend',
            blurb: 'API, veri ve sunucu mantığı',
            desc: 'Verinin işlenmesi, kurallar ve sistemin arka planındaki mantık ilgini çekiyor. API, veritabanı ve servis geliştirme ile ilerlemek sana uygun görünüyor.',
            keywords: ['python', 'backend', 'veri', 'api', 'sunucu', 'makine', 'data'],
        },
        devops: {
            key: 'devops',
            label: 'DevOps',
            blurb: 'Otomasyon, yayın ve altyapı',
            desc: 'Süreçleri otomatikleştirmek, sistemleri ayakta tutmak ve kodu güvenle canlıya almak seni motive ediyor. CI/CD, bulut ve otomasyon yolunda ilerlemen mantıklı.',
            keywords: ['devops', 'bulut', 'cloud', 'docker', 'ops', 'altyapı'],
        },
        game: {
            key: 'game',
            label: 'Oyun Geliştirme',
            blurb: 'Mekanik, seviye ve oynanış',
            desc: 'Etkileşimli deneyim, oyun hissi ve mekanik tasarlamak seni heyecanlandırıyor. Oyun motoru ve prototipleme odaklı bir yolla ilerleyebilirsin.',
            keywords: ['oyun', 'game', 'unity', 'unreal'],
        },
        cyber: {
            key: 'cyber',
            label: 'Siber Güvenlik',
            blurb: 'Koruma, analiz ve güvenli sistemler',
            desc: 'Sistemleri korumak, riskleri görmek ve zayıf noktaları kapatmak tarzına uyuyor. Lab pratiği ve güvenli yazılım odaklı bir yolla ilerlemek sana yakışır.',
            keywords: ['siber', 'güvenlik', 'cyber', 'security', 'pentest'],
        },
    };

    const levels = {
        beginner: {
            key: 'beginner',
            label: 'Başlangıç',
            blurb: 'Temelleri sağlam kurma zamanı',
            desc: 'Bu alanda yeni veya temel kavramları pekiştirme aşamasındasın. Adım adım ilerleyen, uygulamalı giriş programları sana en çok fayda sağlar.',
            match: ['Başlangıç', 'Tüm Seviyeler', 'Giriş'],
        },
        intermediate: {
            key: 'intermediate',
            label: 'Orta',
            blurb: 'Pratiği büyütme ve proje üretme',
            desc: 'Temelleri biliyorsun; şimdi daha gerçekçi projeler, araçlar ve iş akışlarıyla seviye atlama zamanı. Orta seviye programlar sana uygun.',
            match: ['Orta', 'Tüm Seviyeler'],
        },
        advanced: {
            key: 'advanced',
            label: 'İleri',
            blurb: 'Derinleşme ve uzmanlaşma',
            desc: 'Bu alanda kendine güveniyorsun. Mimari, performans, güvenlik ve ileri pratiklerle derinleşen programlar kariyerini hızlandırır.',
            match: ['İleri', 'İleri Seviye', 'Orta', 'Tüm Seviyeler'],
        },
    };

    const areaQuestions = [
        {
            q: 'Bir projede en çok neye odaklanmak isterdin?',
            options: [
                { t: 'Güzel, akıcı ve anlaşılır bir arayüz', track: 'frontend' },
                { t: 'Verinin doğru işlenmesi ve API mantığı', track: 'backend' },
                { t: 'Sistemin sorunsuz ayakta kalması', track: 'devops' },
                { t: 'Oynanış, karakter ve seviye hissi', track: 'game' },
                { t: 'Güvenlik, koruma ve riskleri azaltmak', track: 'cyber' },
            ],
        },
        {
            q: 'Boş bir günde hangisini denemek daha çekici gelir?',
            options: [
                { t: 'Bir landing / panel arayüzü tasarlamak', track: 'frontend' },
                { t: 'Küçük bir API veya veritabanı denemek', track: 'backend' },
                { t: 'Otomatik çalışan bir script / pipeline kurmak', track: 'devops' },
                { t: 'Zıplayan karakterli mini bir oyun yapmak', track: 'game' },
                { t: 'Basit bir güvenlik lab’ı / bulmaca çözmek', track: 'cyber' },
            ],
        },
        {
            q: 'Hangisi seni daha çok motive eder?',
            options: [
                { t: 'Kullanıcının “vay be, çok net” demesi', track: 'frontend' },
                { t: 'Sistemin hızlı ve hatasız çalışması', track: 'backend' },
                { t: 'Tek tıkla güvenli yayın almak', track: 'devops' },
                { t: 'Oyuncunun oyuna bağlanması', track: 'game' },
                { t: 'Açığı bulup sistemi güvene almak', track: 'cyber' },
            ],
        },
        {
            q: 'Hangi ortam / araç seni daha meraklandırır?',
            options: [
                { t: 'Tarayıcı, tasarım ve arayüz araçları', track: 'frontend' },
                { t: 'API testleri, SQL ve sunucu tarafı', track: 'backend' },
                { t: 'Docker, bulut paneli, CI araçları', track: 'devops' },
                { t: 'Oyun editörü ve sahne / fizik araçları', track: 'game' },
                { t: 'Terminal, lab ortamı, güvenlik araçları', track: 'cyber' },
            ],
        },
        {
            q: 'Bir ekipte hangi rolü almak isterdin?',
            options: [
                { t: 'Arayüzü tasarlayan / kodlayan kişi', track: 'frontend' },
                { t: 'Servisleri ve veriyi yöneten kişi', track: 'backend' },
                { t: 'Yayın ve altyapıyı düzenleyen kişi', track: 'devops' },
                { t: 'Oyunu / mekanikleri üreten kişi', track: 'game' },
                { t: 'Güvenliği kontrol eden kişi', track: 'cyber' },
            ],
        },
        {
            q: 'Önümüzdeki dönemde hangisini öğrenmek seni daha heyecanlandırır?',
            options: [
                { t: 'Modern arayüz ve etkileşim teknikleri', track: 'frontend' },
                { t: 'API tasarımı ve veri modelleme', track: 'backend' },
                { t: 'Otomasyon, izleme ve deploy süreçleri', track: 'devops' },
                { t: 'Oyun mekaniği ve prototipleme', track: 'game' },
                { t: 'Güvenli kod ve güvenlik testleri', track: 'cyber' },
            ],
        },
    ];

    const skillQuestionsByTrack = {
        frontend: [
            {
                q: 'HTML / CSS konusunda kendine en yakın hangisi?',
                options: [
                    { t: 'Sayfa iskeleti ve basit stiller yazabiliyorum', score: 1 },
                    { t: 'Responsive düzen ve bileşenleri rahat kuruyorum', score: 2 },
                    { t: 'Karmaşık layout, animasyon ve erişilebilirlik yönetiyorum', score: 3 },
                ],
            },
            {
                q: 'JavaScript tarafında neredesin?',
                options: [
                    { t: 'Temel değişken, fonksiyon ve olayları biliyorum', score: 1 },
                    { t: 'DOM, fetch ve küçük etkileşimli arayüzler yazıyorum', score: 2 },
                    { t: 'Modüler yapı, state ve performans konularına hakimim', score: 3 },
                ],
            },
            {
                q: 'Bir arayüz projesinde hangisini yapabilirsin?',
                options: [
                    { t: 'Hazır bir tasarımdan basit sayfa çıkarırım', score: 1 },
                    { t: 'Bileşenli, yeniden kullanılabilir arayüz kurarım', score: 2 },
                    { t: 'Ölçeklenebilir UI mimarisi ve gelişmiş state yönetimi uygularım', score: 3 },
                ],
            },
            {
                q: 'Framework / araç deneyimin nasıl?',
                options: [
                    { t: 'Henüz framework denemedim veya çok yeniyim', score: 1 },
                    { t: 'React / Vue benzeri bir araçla proje yaptım', score: 2 },
                    { t: 'İleri pattern’ler, test ve build süreçleriyle çalışıyorum', score: 3 },
                ],
            },
        ],
        backend: [
            {
                q: 'Programlama temelin nasıl?',
                options: [
                    { t: 'Temel sözdizimi ve küçük scriptler yazabiliyorum', score: 1 },
                    { t: 'Fonksiyonlar, veri yapıları ve dosya/API çağrıları yapıyorum', score: 2 },
                    { t: 'Katmanlı yapı, hata yönetimi ve test yazabiliyorum', score: 3 },
                ],
            },
            {
                q: 'Veritabanı / veri konusunda neredesin?',
                options: [
                    { t: 'Tablo ve basit sorguları yeni öğreniyorum', score: 1 },
                    { t: 'CRUD, ilişkiler ve temel sorguları kurabiliyorum', score: 2 },
                    { t: 'İndeks, optimizasyon ve model tasarımı yapabiliyorum', score: 3 },
                ],
            },
            {
                q: 'API geliştirmeye bakışın?',
                options: [
                    { t: 'API’nin ne olduğunu biliyorum, az denedim', score: 1 },
                    { t: 'REST endpoint’leri yazıp test edebiliyorum', score: 2 },
                    { t: 'Auth, validasyon ve servis mimarisi kurabiliyorum', score: 3 },
                ],
            },
            {
                q: 'Bir backend görevini nasıl çözersin?',
                options: [
                    { t: 'Adım adım rehberle ilerlerim', score: 1 },
                    { t: 'Kendi başıma çalışan bir servis çıkarırım', score: 2 },
                    { t: 'Ölçek, güvenlik ve bakımını düşünerek tasarlarım', score: 3 },
                ],
            },
        ],
        devops: [
            {
                q: 'Komut satırı / Linux konusunda durumun?',
                options: [
                    { t: 'Temel komutları yeni kullanıyorum', score: 1 },
                    { t: 'Script yazıp servisleri yönetebiliyorum', score: 2 },
                    { t: 'Otomasyon ve sistem yönetiminde rahatım', score: 3 },
                ],
            },
            {
                q: 'Konteyner / bulut deneyimin?',
                options: [
                    { t: 'Docker / bulutu henüz denemedim veya az denedim', score: 1 },
                    { t: 'Konteyner ayağa kaldırıp basit deploy yapabiliyorum', score: 2 },
                    { t: 'CI/CD, izleme ve altyapıyı uçtan uca kurabiliyorum', score: 3 },
                ],
            },
            {
                q: 'Yayın sürecinde hangisini bilirsin?',
                options: [
                    { t: 'Manuel yükleme / paylaşma seviyesindeyim', score: 1 },
                    { t: 'Pipeline’ın ne işe yaradığını bilip basit akış kurarım', score: 2 },
                    { t: 'Güvenli, tekrarlanabilir release süreçleri tasarlarım', score: 3 },
                ],
            },
            {
                q: 'Bir sistem sorunu çıksa ne yaparsın?',
                options: [
                    { t: 'Log’lara bakıp yardım alarak ilerlerim', score: 1 },
                    { t: 'Metrik / log ile kök nedeni bulmaya çalışırım', score: 2 },
                    { t: 'İzleme, alarm ve otomatik iyileştirme kurarım', score: 3 },
                ],
            },
        ],
        game: [
            {
                q: 'Oyun motoru deneyimin nasıl?',
                options: [
                    { t: 'Editörü yeni açıyorum / tutorial seviyesindeyim', score: 1 },
                    { t: 'Basit sahneler, hareket ve çarpışma kurabiliyorum', score: 2 },
                    { t: 'Sistemler, UI ve performansla bütün oyun parçaları üretiyorum', score: 3 },
                ],
            },
            {
                q: 'Oyun programlama bilgin?',
                options: [
                    { t: 'Temel script sözdizimini öğreniyorum', score: 1 },
                    { t: 'Mekanik ve olay akışlarını kodlayabiliyorum', score: 2 },
                    { t: 'Mimari, state ve optimizasyon uyguluyorum', score: 3 },
                ],
            },
            {
                q: 'Bir seviye / oynanış tasarlarken?',
                options: [
                    { t: 'Hazır örnekleri uyarlayarak ilerlerim', score: 1 },
                    { t: 'Kendi mekaniğimi prototipleyebilirim', score: 2 },
                    { t: 'Dengeli, test edilmiş ve genişletilebilir sistem kurarım', score: 3 },
                ],
            },
            {
                q: 'Tamamladığın oyun işi var mı?',
                options: [
                    { t: 'Henüz tamamlanmış bir oyunum yok', score: 1 },
                    { t: 'Küçük bir prototip / mini oyun bitirdim', score: 2 },
                    { t: 'Birden fazla tamamlanmış veya yayınlanmış işim var', score: 3 },
                ],
            },
        ],
        cyber: [
            {
                q: 'Ağ / sistem temelin nasıl?',
                options: [
                    { t: 'Temel kavramları yeni öğreniyorum', score: 1 },
                    { t: 'IP, port, protokol ve basit lab’ları biliyorum', score: 2 },
                    { t: 'Analiz, sertleştirme ve izleme konularına hakimim', score: 3 },
                ],
            },
            {
                q: 'Güvenlik araçları deneyimin?',
                options: [
                    { t: 'Araç isimlerini duyuyorum, az denedim', score: 1 },
                    { t: 'Lab ortamında tarama / temel test yapabiliyorum', score: 2 },
                    { t: 'Raporlayarak uçtan uca güvenlik testi yürütebiliyorum', score: 3 },
                ],
            },
            {
                q: 'Güvenli kod / zafiyet konusunda?',
                options: [
                    { t: 'Temel riskleri biliyorum', score: 1 },
                    { t: 'Yaygın zafiyetleri tanıyıp basit önlem alabiliyorum', score: 2 },
                    { t: 'OWASP odaklı analiz ve iyileştirme yapabiliyorum', score: 3 },
                ],
            },
            {
                q: 'Bir güvenlik senaryosunda yaklaşımın?',
                options: [
                    { t: 'Rehber ve örneklerle adım adım giderim', score: 1 },
                    { t: 'Hipotez kurup lab’da doğrularım', score: 2 },
                    { t: 'Metodolojiyle test, önceliklendirme ve raporlarım', score: 3 },
                ],
            },
        ],
    };

    function sceneHtml(kind) {
        const scenes = {
            frontend: `
                <div class="lq-scene lq-scene-frontend">
                    <div class="lq-browser">
                        <div class="lq-browser-bar"><span></span><span></span><span></span></div>
                        <div class="lq-browser-body">
                            <div class="lq-web-nav"></div>
                            <div class="lq-web-hero"></div>
                            <div class="lq-web-cards"><i></i><i></i><i></i></div>
                        </div>
                    </div>
                    <div class="lq-cursor" aria-hidden="true"></div>
                </div>`,
            backend: `
                <div class="lq-scene lq-scene-backend">
                    <div class="lq-client">Client</div>
                    <div class="lq-packets"><i></i><i></i><i></i></div>
                    <div class="lq-server">
                        <span>API</span>
                        <div class="lq-db"></div>
                    </div>
                </div>`,
            devops: `
                <div class="lq-scene lq-scene-devops">
                    <div class="lq-pipe"><b>Build</b></div>
                    <div class="lq-pipe-line"></div>
                    <div class="lq-pipe"><b>Test</b></div>
                    <div class="lq-pipe-line"></div>
                    <div class="lq-pipe"><b>Deploy</b></div>
                </div>`,
            game: `
                <div class="lq-scene lq-scene-game">
                    <div class="lq-game-sky"></div>
                    <div class="lq-coin"></div>
                    <div class="lq-hero"></div>
                    <div class="lq-ground"></div>
                </div>`,
            cyber: `
                <div class="lq-scene lq-scene-cyber">
                    <div class="lq-terminal"><span></span><span></span><span></span></div>
                    <div class="lq-shield"><i></i></div>
                    <div class="lq-lock"></div>
                </div>`,
        };
        return scenes[kind] || scenes.frontend;
    }

    let coursesCatalog = [];
    try {
        const raw = document.getElementById('level-quiz-courses-data')?.textContent || '[]';
        coursesCatalog = JSON.parse(raw);
        if (!Array.isArray(coursesCatalog)) coursesCatalog = [];
    } catch (err) {
        coursesCatalog = [];
    }

    const panels = {
        intro: modal.querySelector('[data-panel="intro"]'),
        question: modal.querySelector('[data-panel="question"]'),
        areaResult: modal.querySelector('[data-panel="area-result"]'),
        finalResult: modal.querySelector('[data-panel="final-result"]'),
    };
    const qSceneEl = document.getElementById('level-quiz-q-scene');
    const areaSceneEl = document.getElementById('level-quiz-area-scene');
    const finalSceneEl = document.getElementById('level-quiz-final-scene');
    const qEl = document.getElementById('level-quiz-question');
    const stepEl = document.getElementById('level-quiz-step');
    const phaseEl = document.getElementById('level-quiz-phase');
    const optionsEl = document.getElementById('level-quiz-options');
    const progressBar = document.getElementById('level-quiz-progress-bar');
    const nextBtn = modal.querySelector('[data-level-quiz-next]');
    const prevBtn = modal.querySelector('[data-level-quiz-prev]');
    const areaTitle = document.getElementById('level-quiz-area-title');
    const areaTrack = document.getElementById('level-quiz-area-track');
    const areaDesc = document.getElementById('level-quiz-area-desc');
    const areaAlt = document.getElementById('level-quiz-area-alt');
    const finalTitle = document.getElementById('level-quiz-final-title');
    const finalTrack = document.getElementById('level-quiz-final-track');
    const finalDesc = document.getElementById('level-quiz-final-desc');
    const finalBadges = document.getElementById('level-quiz-final-badges');
    const recsWrap = document.getElementById('level-quiz-recs');
    const recList = document.getElementById('level-quiz-rec-list');
    const focusableSelector = 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])';

    let phase = 'area'; // area | skill
    let index = 0;
    let areaAnswers = [];
    let skillAnswers = [];
    let chosenTrackKey = 'frontend';
    let chosenLevelKey = 'beginner';
    let lastFocus = null;
    let activeQuestions = areaQuestions;

    function showPanel(name) {
        const map = {
            intro: panels.intro,
            question: panels.question,
            'area-result': panels.areaResult,
            'final-result': panels.finalResult,
        };
        Object.entries(map).forEach(([key, el]) => {
            if (!el) return;
            el.hidden = key !== name;
        });
    }

    function setScene(el, kind) {
        if (!el) return;
        el.innerHTML = sceneHtml(kind);
        el.dataset.scene = kind;
    }

    function currentAnswers() {
        return phase === 'skill' ? skillAnswers : areaAnswers;
    }

    function setCurrentAnswer(value) {
        if (phase === 'skill') skillAnswers[index] = value;
        else areaAnswers[index] = value;
    }

    function openModal() {
        lastFocus = document.activeElement;
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('level-quiz-open');
        resetAll();
        showPanel('intro');
        modal.querySelector('[data-level-quiz-start]')?.focus();
    }

    function closeModal() {
        modal.hidden = true;
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('level-quiz-open');
        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }
    }

    function resetAll() {
        phase = 'area';
        index = 0;
        areaAnswers = Array(areaQuestions.length).fill(null);
        skillAnswers = [];
        chosenTrackKey = 'frontend';
        chosenLevelKey = 'beginner';
        activeQuestions = areaQuestions;
        if (nextBtn) {
            nextBtn.disabled = true;
            nextBtn.textContent = 'Devam';
        }
    }

    function scoreTracks() {
        const scores = { frontend: 0, backend: 0, devops: 0, game: 0, cyber: 0 };
        areaAnswers.forEach((trackKey) => {
            if (trackKey && scores[trackKey] !== undefined) scores[trackKey] += 1;
        });
        return Object.entries(scores)
            .sort((a, b) => b[1] - a[1] || 0)
            .map(([key, score]) => ({ key, score }));
    }

    function scoreSkillLevel() {
        const vals = skillAnswers.filter((v) => typeof v === 'number');
        if (!vals.length) return 'beginner';
        const avg = vals.reduce((a, b) => a + b, 0) / vals.length;
        if (avg < 1.67) return 'beginner';
        if (avg < 2.4) return 'intermediate';
        return 'advanced';
    }

    function normalizeLevel(label) {
        const s = String(label || '').toLowerCase();
        if (s.includes('ileri')) return 'advanced';
        if (s.includes('orta')) return 'intermediate';
        if (s.includes('başlang') || s.includes('giriş')) return 'beginner';
        if (s.includes('tüm')) return 'any';
        return 'other';
    }

    function levelMatches(courseLevelKey, targetLevelKey) {
        if (courseLevelKey === 'any') return true;
        if (targetLevelKey === 'beginner') return courseLevelKey === 'beginner';
        if (targetLevelKey === 'intermediate') return courseLevelKey === 'intermediate';
        if (targetLevelKey === 'advanced') {
            return courseLevelKey === 'advanced' || courseLevelKey === 'intermediate';
        }
        return false;
    }

    function scoreCourseForTrack(course, trackKey, levelKey) {
        const track = tracks[trackKey] || tracks.frontend;
        const keywords = track.keywords || [];
        const hay = `${course.title || ''} ${course.category || ''}`.toLowerCase();
        let score = 0;
        keywords.forEach((kw) => {
            if (hay.includes(String(kw).toLowerCase())) score += 3;
        });
        const courseLevel = normalizeLevel(course.level);
        if (courseLevel === levelKey) score += 4;
        else if (courseLevel === 'any') score += 2;
        else if (levelKey === 'advanced' && courseLevel === 'intermediate') score += 3;
        else if (levelKey === 'intermediate' && courseLevel === 'beginner') score += 1;
        else if (levelKey === 'intermediate' && courseLevel === 'advanced') score += 1;
        else if (levelKey === 'beginner' && courseLevel === 'intermediate') score += 1;
        return score;
    }

    /** @returns {{ picks: array }} */
    function recommendCourses(trackKey, levelKey) {
        const exactPool = coursesCatalog.filter((course) => (
            levelMatches(normalizeLevel(course.level), levelKey)
        ));

        const rank = (list) => list
            .map((course) => ({ course, score: scoreCourseForTrack(course, trackKey, levelKey) }))
            .sort((a, b) => b.score - a.score || String(a.course.title || '').localeCompare(String(b.course.title || ''), 'tr'));

        let ranked = rank(exactPool);
        let picks = ranked.filter((x) => x.score > 0).slice(0, 3).map((x) => x.course);
        if (picks.length === 0 && ranked.length) {
            picks = ranked.slice(0, 3).map((x) => x.course);
        }
        if (picks.length > 0) {
            return { picks };
        }

        // Aynı seviyede yoksa alana yakın mevcut programlardan öner
        ranked = rank(coursesCatalog);
        picks = ranked.filter((x) => x.score > 0).slice(0, 3).map((x) => x.course);
        if (picks.length === 0) {
            picks = coursesCatalog.slice(0, 3);
        }
        return { picks };
    }

    function renderQuestion() {
        const item = activeQuestions[index];
        if (!item || !qEl || !optionsEl || !stepEl) return;

        showPanel('question');
        if (phaseEl) {
            phaseEl.textContent = phase === 'skill'
                ? `Seviye ölçümü · ${tracks[chosenTrackKey]?.label || ''}`
                : 'Alan keşfi';
        }
        stepEl.textContent = `Soru ${index + 1} / ${activeQuestions.length}`;
        qEl.textContent = item.q;
        setScene(qSceneEl, chosenTrackKey || item.options[0]?.track || 'frontend');

        if (progressBar) {
            progressBar.style.width = `${((index + 1) / activeQuestions.length) * 100}%`;
        }
        if (prevBtn) prevBtn.hidden = false;
        if (nextBtn) {
            const last = index === activeQuestions.length - 1;
            nextBtn.textContent = last
                ? (phase === 'skill' ? 'Sonucu Gör' : 'Alanı Gör')
                : 'Devam';
            nextBtn.disabled = currentAnswers()[index] === null || currentAnswers()[index] === undefined;
        }

        optionsEl.innerHTML = '';
        item.options.forEach((opt, i) => {
            const id = `level-opt-${phase}-${index}-${i}`;
            const label = document.createElement('label');
            label.className = 'level-quiz-option';
            label.htmlFor = id;
            const input = document.createElement('input');
            input.type = 'radio';
            input.name = `level-q-${phase}-${index}`;
            input.id = id;
            const value = phase === 'skill' ? String(opt.score) : opt.track;
            input.value = value;
            const current = currentAnswers()[index];
            const selected = phase === 'skill' ? current === opt.score : current === opt.track;
            if (selected) {
                input.checked = true;
                label.classList.add('is-selected');
            }
            input.addEventListener('change', () => {
                if (phase === 'skill') setCurrentAnswer(opt.score);
                else {
                    setCurrentAnswer(opt.track);
                    setScene(qSceneEl, opt.track);
                }
                optionsEl.querySelectorAll('.level-quiz-option').forEach((el) => el.classList.remove('is-selected'));
                label.classList.add('is-selected');
                if (nextBtn) nextBtn.disabled = false;
            });
            if (phase === 'area') {
                label.addEventListener('mouseenter', () => {
                    if (currentAnswers()[index] == null) setScene(qSceneEl, opt.track);
                });
            }
            const span = document.createElement('span');
            span.textContent = opt.t;
            label.append(input, span);
            optionsEl.appendChild(label);
        });
    }

    function showAreaResult() {
        const ranked = scoreTracks();
        const winner = tracks[ranked[0]?.key] || tracks.frontend;
        const runner = ranked[1] && ranked[1].score > 0
            ? tracks[ranked[1].key]
            : null;
        chosenTrackKey = winner.key;

        showPanel('area-result');
        setScene(areaSceneEl, winner.key);
        if (areaTitle) {
            areaTitle.textContent = winner.label;
            areaTitle.dataset.level = winner.key;
        }
        if (areaTrack) areaTrack.textContent = winner.blurb;
        if (areaDesc) areaDesc.textContent = winner.desc;
        if (areaAlt) {
            if (runner && runner.key !== winner.key && ranked[1].score >= ranked[0].score - 1) {
                areaAlt.hidden = false;
                areaAlt.textContent = ranked[1].score === ranked[0].score
                    ? `Bu sonuç yakın çıktı: ${runner.label} da güçlü bir alternatif olabilir.`
                    : `İkinci yakın alan: ${runner.label}.`;
            } else {
                areaAlt.hidden = true;
                areaAlt.textContent = '';
            }
        }
        modal.querySelector('[data-level-quiz-skill-start]')?.focus();
    }

    function startSkillPhase() {
        phase = 'skill';
        index = 0;
        activeQuestions = skillQuestionsByTrack[chosenTrackKey] || skillQuestionsByTrack.frontend;
        skillAnswers = Array(activeQuestions.length).fill(null);
        if (nextBtn) {
            nextBtn.disabled = true;
            nextBtn.textContent = 'Devam';
        }
        renderQuestion();
    }

    function showFinalResult() {
        chosenLevelKey = scoreSkillLevel();
        const track = tracks[chosenTrackKey] || tracks.frontend;
        const level = levels[chosenLevelKey] || levels.beginner;
        const recommendation = recommendCourses(chosenTrackKey, chosenLevelKey);
        const picks = recommendation.picks || [];

        showPanel('final-result');
        setScene(finalSceneEl, track.key);
        if (finalTitle) {
            finalTitle.textContent = `${track.label} · ${level.label}`;
            finalTitle.dataset.level = track.key;
        }
        if (finalTrack) finalTrack.textContent = `${track.blurb} · ${level.blurb}`;
        if (finalDesc) {
            finalDesc.textContent = `${track.desc} ${level.desc}`;
        }
        if (finalBadges) {
            finalBadges.innerHTML = `
                <span class="level-quiz-badge">${track.label}</span>
                <span class="level-quiz-badge is-level">${level.label} seviye</span>
            `;
        }
        if (recList && recsWrap) {
            const heading = recsWrap.querySelector('h4');
            if (heading) heading.textContent = 'Sana uygun eğitimler';
            if (picks.length) {
                recsWrap.hidden = false;
                recList.innerHTML = picks.map((c) => {
                    let href = String(c.url || '#');
                    if (!/^(\/|https?:\/\/)/i.test(href)) href = '#';
                    const icon = String(c.icon || '📘');
                    const title = String(c.title || 'Kurs');
                    const cat = String(c.category || 'Kurs');
                    const level = String(c.level || '');
                    const duration = c.duration ? ` · ${String(c.duration)}` : '';
                    const a = document.createElement('a');
                    a.className = 'level-quiz-rec';
                    a.href = href;
                    a.innerHTML = `
                        <span class="level-quiz-rec-icon" aria-hidden="true"></span>
                        <span class="level-quiz-rec-body">
                            <strong></strong>
                            <em></em>
                        </span>
                    `;
                    a.querySelector('.level-quiz-rec-icon').textContent = icon;
                    a.querySelector('strong').textContent = title;
                    a.querySelector('em').textContent = `${cat} · ${level}${duration}`;
                    return a.outerHTML;
                }).join('');
            } else {
                recsWrap.hidden = true;
                recList.innerHTML = '';
            }
        }
        modal.querySelector('[data-panel="final-result"] .btn-primary')?.focus();
    }

    document.querySelectorAll('[data-level-quiz-open]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openModal();
        });
    });

    modal.querySelectorAll('[data-level-quiz-close]').forEach((el) => {
        el.addEventListener('click', closeModal);
    });

    modal.querySelector('[data-level-quiz-start]')?.addEventListener('click', () => {
        resetAll();
        renderQuestion();
    });

    modal.querySelectorAll('[data-level-quiz-restart]').forEach((btn) => {
        btn.addEventListener('click', () => {
            resetAll();
            showPanel('intro');
            modal.querySelector('[data-level-quiz-start]')?.focus();
        });
    });

    modal.querySelector('[data-level-quiz-skill-start]')?.addEventListener('click', () => {
        startSkillPhase();
    });

    nextBtn?.addEventListener('click', () => {
        if (currentAnswers()[index] == null) return;
        if (index >= activeQuestions.length - 1) {
            if (phase === 'area') showAreaResult();
            else showFinalResult();
            return;
        }
        index += 1;
        renderQuestion();
    });

    prevBtn?.addEventListener('click', () => {
        if (index <= 0) {
            if (phase === 'skill') {
                showAreaResult();
                return;
            }
            showPanel('intro');
            modal.querySelector('[data-level-quiz-start]')?.focus();
            return;
        }
        index -= 1;
        renderQuestion();
    });

    document.addEventListener('keydown', (e) => {
        if (modal.hidden) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal();
            return;
        }
        if (e.key !== 'Tab') return;
        const focusables = Array.from(modal.querySelectorAll(focusableSelector))
            .filter((el) => !el.hasAttribute('disabled') && !el.hidden && el.offsetParent !== null);
        if (focusables.length < 2) return;
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    });
}

/* ─── 5651 Yasal Bilgiler / vergi levhası modal ─── */
function initYasalBilgilerModal() {
    const modal = document.getElementById('yasal-bilgiler-modal');
    const openBtn = document.getElementById('yasal-bilgiler-open');
    if (!modal || !openBtn) return;

    const focusableSelector = 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])';
    let lastFocus = null;

    function openModal() {
        lastFocus = document.activeElement;
        modal.hidden = false;
        document.body.classList.add('yasal-modal-open');
        const closeBtn = modal.querySelector('.legal-modal-close');
        closeBtn?.focus();
    }

    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('yasal-modal-open');
        if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
        }
    }

    openBtn.addEventListener('click', openModal);

    modal.querySelectorAll('[data-yasal-close]').forEach((el) => {
        el.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (e) => {
        if (modal.hidden) return;
        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal();
            return;
        }
        if (e.key !== 'Tab') return;

        const focusables = Array.from(modal.querySelectorAll(focusableSelector))
            .filter((el) => !el.hasAttribute('disabled') && el.offsetParent !== null);
        if (!focusables.length) return;

        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    });

    // /yasal-bilgiler sayfası veya #yasal-bilgiler ile gelindiyse aç
    const params = new URLSearchParams(window.location.search);
    const route = params.get('route') || '';
    if (route === 'yasal-bilgiler' || window.location.hash === '#yasal-bilgiler') {
        openModal();
    }
}

/* Ödeme alanları canlı önizleme + yöntem seçimi */
(function initPayCardPreview() {
    const form = document.getElementById('pay-form');
    if (!form) return;

    const nameInput = document.getElementById('holder_text');
    const numberInput = document.getElementById('acct_ref');
    const expInput = document.getElementById('thru_code');
    const cvcDisplay = document.getElementById('chk_val_display');
    const cvcHidden = document.getElementById('chk_val');

    const outName = document.getElementById('pay-card-name');
    const outNumber = document.getElementById('pay-card-number');
    const outExp = document.getElementById('pay-card-exp');
    const outCvc = document.getElementById('pay-card-cvc');
    const outBrand = document.getElementById('pay-card-brand');

    const panelCard = document.getElementById('pay-panel-card');
    const panelTransfer = document.getElementById('pay-panel-transfer');
    const cardVisual = document.getElementById('pay-card-visual');
    const receiptVisual = document.getElementById('pay-receipt-visual');
    const visualSlot = document.getElementById('pay-visual-slot');
    const submitBtn = document.getElementById('pay-submit');
    const methodOptions = form.querySelectorAll('.pay-method-option');
    const transferConfirm = form.querySelector('input[name="transfer_confirm"]');
    const ibanCopy = document.getElementById('pay-iban-copy');
    const ibanValue = document.getElementById('pay-iban-value');

    if (submitBtn && !submitBtn.getAttribute('data-price-label')) {
        const match = (submitBtn.textContent || '').match(/(.+?)\söde ve kaydol/);
        submitBtn.setAttribute('data-price-label', match ? match[1].trim() : (submitBtn.textContent || '').trim());
    }
    if (submitBtn && form.dataset.finalPrice) {
        const n = Number(form.dataset.finalPrice);
        if (Number.isFinite(n)) {
            submitBtn.setAttribute(
                'data-price-label',
                new Intl.NumberFormat('tr-TR').format(n) + ' ₺'
            );
        }
    }

    function currentMethod() {
        const checked = form.querySelector('input[name="payment_method"]:checked');
        return checked ? checked.value : 'havale';
    }

    function setRequired(el, on) {
        if (!el) return;
        if (on) el.setAttribute('required', 'required');
        else el.removeAttribute('required');
    }

    function syncMethodUI() {
        const method = currentMethod();
        const isCard = method === 'banka_karti' || method === 'kredi_karti';
        const isTransfer = method === 'havale';

        form.dataset.payMethod = method;
        methodOptions.forEach((opt) => {
            const input = opt.querySelector('input[type="radio"]');
            opt.classList.toggle('is-active', !!(input && input.checked));
        });

        if (panelCard) panelCard.hidden = !isCard;
        if (panelTransfer) panelTransfer.hidden = !isTransfer;
        if (cardVisual) cardVisual.hidden = !isCard;
        if (receiptVisual) {
            receiptVisual.hidden = !isTransfer;
            if (isTransfer) {
                const paper = receiptVisual.querySelector('.pay-receipt-paper');
                if (paper) {
                    paper.style.animation = 'none';
                    // reflow to replay
                    void paper.offsetWidth;
                    paper.style.animation = '';
                }
            }
        }
        if (visualSlot) visualSlot.dataset.mode = isTransfer ? 'transfer' : 'card';

        setRequired(nameInput, isCard);
        setRequired(numberInput, isCard);
        setRequired(expInput, isCard);
        setRequired(cvcDisplay, isCard);
        setRequired(transferConfirm, isTransfer);

        if (outBrand) {
            outBrand.textContent = method === 'banka_karti' ? 'Banka Kartı' : 'Kredi Kartı';
        }

        if (submitBtn) {
            const price = submitBtn.getAttribute('data-price-label') || '';
            submitBtn.textContent = isTransfer
                ? 'Havale bildirimi gönder'
                : (price ? `${price} öde ve kaydol` : 'Öde ve kaydol');
        }
    }

    form.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
        radio.addEventListener('change', syncMethodUI);
    });

    if (ibanCopy && ibanValue) {
        ibanCopy.addEventListener('click', async () => {
            const text = (ibanValue.textContent || '').replace(/\s+/g, '');
            try {
                await navigator.clipboard.writeText(text);
                const prev = ibanCopy.textContent;
                ibanCopy.textContent = 'Kopyalandı';
                setTimeout(() => {
                    ibanCopy.textContent = prev || 'Kopyala';
                }, 1400);
            } catch (e) {
                // ignore
            }
        });
    }

    syncMethodUI();

    if (!nameInput || !numberInput || !expInput || !cvcDisplay || !cvcHidden) return;
    if (!outName || !outNumber || !outExp || !outCvc) return;

    let cvcRaw = '';

    [nameInput, numberInput, expInput, cvcDisplay].forEach((el) => {
        el.setAttribute('autocomplete', 'off');
        el.setAttribute('spellcheck', 'false');
        el.setAttribute('data-lpignore', 'true');
        el.setAttribute('data-1p-ignore', 'true');
        el.setAttribute('data-form-type', 'other');
        el.setAttribute('readonly', 'readonly');
        el.addEventListener('focus', () => el.removeAttribute('readonly'));
    });

    function formatCardNumber(digits) {
        return digits.replace(/(\d{4})(?=\d)/g, '$1 ').trim();
    }

    function formatExp(digits) {
        if (digits.length <= 2) return digits;
        return digits.slice(0, 2) + '/' + digits.slice(2);
    }

    function digitsBeforeCaret(value, caret) {
        return value.slice(0, Math.max(0, caret || 0)).replace(/\D/g, '').length;
    }

    function caretAfterDigits(formatted, digitCount) {
        if (digitCount <= 0) return 0;
        let seen = 0;
        for (let i = 0; i < formatted.length; i += 1) {
            if (/\d/.test(formatted[i])) {
                seen += 1;
                if (seen >= digitCount) return i + 1;
            }
        }
        return formatted.length;
    }

    function maskCvc(raw) {
        if (!raw) return '';
        if (raw.length === 1) return raw;
        return raw[0] + '•'.repeat(raw.length - 1);
    }

    function syncName() {
        const name = (nameInput.value || '').trim();
        outName.textContent = name ? name.toUpperCase() : 'AD SOYAD';
    }

    function syncNumber() {
        const prev = numberInput.value;
        const caret = numberInput.selectionStart ?? prev.length;
        const digitPos = digitsBeforeCaret(prev, caret);
        const digits = prev.replace(/\D+/g, '').slice(0, 16);
        const formatted = formatCardNumber(digits);
        if (prev !== formatted) {
            numberInput.value = formatted;
            const nextCaret = caretAfterDigits(formatted, digitPos);
            numberInput.setSelectionRange(nextCaret, nextCaret);
        }
        outNumber.textContent = formatted || '•••• •••• •••• ••••';
    }

    function syncExp() {
        const prev = expInput.value;
        const caret = expInput.selectionStart ?? prev.length;
        const digitPos = digitsBeforeCaret(prev, caret);
        const digits = prev.replace(/\D+/g, '').slice(0, 4);
        const formatted = formatExp(digits);
        if (prev !== formatted) {
            expInput.value = formatted;
            const nextCaret = caretAfterDigits(formatted, digitPos);
            expInput.setSelectionRange(nextCaret, nextCaret);
        }
        outExp.textContent = formatted || 'AA/YY';
    }

    function syncCvc() {
        cvcHidden.value = cvcRaw;
        const masked = maskCvc(cvcRaw);
        cvcDisplay.value = masked;
        outCvc.textContent = masked || '•••';
    }

    nameInput.addEventListener('input', syncName);
    numberInput.addEventListener('input', syncNumber);
    expInput.addEventListener('input', syncExp);

    cvcDisplay.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace') {
            e.preventDefault();
            cvcRaw = cvcRaw.slice(0, -1);
            syncCvc();
        } else if (e.key === 'Delete') {
            e.preventDefault();
            cvcRaw = '';
            syncCvc();
        }
    });

    cvcDisplay.addEventListener('beforeinput', (e) => {
        if (e.inputType === 'insertText' && e.data) {
            const d = e.data.replace(/\D+/g, '');
            e.preventDefault();
            if (!d) return;
            cvcRaw = (cvcRaw + d).replace(/\D+/g, '').slice(0, 3);
            syncCvc();
        } else if (e.inputType === 'insertFromPaste') {
            e.preventDefault();
            const pasted = String(e.data || '').replace(/\D+/g, '').slice(0, 3);
            if (pasted) {
                cvcRaw = pasted;
                syncCvc();
            }
        } else if (e.inputType === 'deleteContentBackward' || e.inputType === 'deleteContentForward') {
            e.preventDefault();
            cvcRaw = cvcRaw.slice(0, -1);
            syncCvc();
        }
    });

    syncName();
    syncNumber();
    syncExp();
    syncCvc();
})();

/* ─── Guest live chat widget ─── */
function initGuestChatWidget() {
    const root = document.getElementById('gc-widget');
    if (!root) return;

    const api = root.dataset.api || '';
    const csrf = root.dataset.csrf || '';
    const launcher = document.getElementById('gc-launcher');
    const panel = document.getElementById('gc-panel');
    const closeBtn = document.getElementById('gc-panel-close');
    const backdrop = document.getElementById('gc-backdrop');
    const stepIntro = document.getElementById('gc-step-intro');
    const stepChat = document.getElementById('gc-step-chat');
    const startForm = document.getElementById('gc-start-form');
    const startError = document.getElementById('gc-start-error');
    const sendForm = document.getElementById('gc-send-form');
    const input = document.getElementById('gc-input');
    const fileInput = document.getElementById('gc-attach');
    const messagesEl = document.getElementById('gc-messages');
    const faqsEl = document.getElementById('gc-faqs');
    const subEl = document.getElementById('gc-panel-sub');
    const onlineDot = document.getElementById('gc-online-dot');
    const modePill = document.getElementById('gc-mode-pill');
    const restartBtn = document.getElementById('gc-restart');
    const endBtn = document.getElementById('gc-end');
    const introStatus = document.getElementById('gc-intro-status');
    const agentLine = document.getElementById('gc-agent-line');
    const launcherLabel = document.getElementById('gc-launcher-label');

    const storageKey = 'ttl_guest_chat_token';
    let token = localStorage.getItem(storageKey) || '';
    let afterId = 0;
    let mode = 'live';
    let pollTimer = null;
    let open = false;
    let agentsOnline = false;

    // Panel kapalı başlasın (CSS display çakışmasına karşı)
    if (panel) panel.hidden = true;
    if (backdrop) backdrop.hidden = true;

    function setOpen(next) {
        open = !!next;
        if (panel) panel.hidden = !open;
        if (backdrop) backdrop.hidden = !open;
        if (launcher) launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.body.classList.toggle('gc-open', open);
        if (open) {
            if (typeof window.ttlCloseSiteNav === 'function') {
                window.ttlCloseSiteNav();
            }
            if (token) {
                showChat();
                poll();
            } else {
                showIntro();
                fetchStatus();
            }
        }
    }

    window.ttlOpenGuestChat = () => setOpen(true);
    window.ttlCloseGuestChat = () => setOpen(false);

    function showIntro() {
        if (stepIntro) stepIntro.hidden = false;
        if (stepChat) stepChat.hidden = true;
        if (modePill) modePill.hidden = true;
        if (agentLine) {
            agentLine.hidden = true;
            agentLine.textContent = '';
        }
        if (subEl) {
            subEl.textContent = agentsOnline
                ? 'Aktif müşteri temsilcimiz çevrimiçi'
                : 'Size yardımcı olalım';
        }
    }

    function showChat() {
        if (stepIntro) stepIntro.hidden = true;
        if (stepChat) stepChat.hidden = false;
        updateModePill();
    }

    function agentDisplayName(session) {
        if (!session) return '';
        return String(session.agent_display_name || session.agent_name || '').trim();
    }

    function applyAgentUi(session) {
        const name = agentDisplayName(session);
        if (mode === 'live' && name) {
            if (subEl) subEl.textContent = `${name} ile görüşüyorsunuz`;
            if (agentLine) {
                agentLine.hidden = false;
                agentLine.textContent = `Temsilciniz: ${name}`;
            }
            if (modePill) {
                modePill.hidden = false;
                modePill.className = 'gc-status-pill is-online';
                modePill.textContent = `${name} · canlı`;
            }
            return;
        }
        if (agentLine) {
            agentLine.hidden = true;
            agentLine.textContent = '';
        }
        updateModePill();
        if (subEl) {
            subEl.textContent = mode === 'bot'
                ? 'Çevrimdışı · sık sorulan sorular'
                : 'Çevrimiçi canlı görüşme';
        }
    }

    function updateModePill() {
        if (!modePill) return;
        modePill.hidden = false;
        if (mode === 'bot') {
            modePill.className = 'gc-status-pill is-offline';
            modePill.textContent = 'Çevrimdışı görüşme · SSS';
            return;
        }
        // Temsilci adı applyAgentUi ile yazıldıysa dokunma
        if (agentLine && !agentLine.hidden) return;
        modePill.className = 'gc-status-pill is-online';
        modePill.textContent = 'Çevrimiçi canlı görüşme';
    }

    function setOnlineUi(online, statusText) {
        agentsOnline = !!online;
        if (onlineDot) onlineDot.hidden = !online;
        if (launcher) launcher.classList.toggle('is-online', online);
        if (launcherLabel) {
            launcherLabel.textContent = online ? 'Canlı Destek · Aktif' : 'Canlı Destek';
        }
        if (introStatus) {
            introStatus.dataset.online = online ? '1' : '0';
            introStatus.textContent = statusText
                || (online
                    ? 'Aktif müşteri temsilcimiz çevrimiçi'
                    : 'Şu an temsilci çevrimdışı');
        }
        if (subEl && !token && open) {
            subEl.textContent = online
                ? 'Aktif müşteri temsilcimiz çevrimiçi'
                : 'Size yardımcı olalım';
        }
    }

    function fmtTime(iso) {
        if (!iso) return '';
        const d = new Date(String(iso).replace(' ', 'T'));
        if (Number.isNaN(d.getTime())) return '';
        return d.toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });
    }

    function appendMsg(msg, scroll) {
        if (!messagesEl || !msg || !msg.id) return;
        if (messagesEl.querySelector(`[data-msg-id="${msg.id}"]`)) return;
        const el = document.createElement('div');
        el.className = `gc-msg ${msg.sender === 'visitor' ? 'is-visitor' : 'is-agent'}`;
        el.dataset.msgId = String(msg.id);
        const att = msg.attachment;
        let body = String(msg.body || '').trim();
        if (att) {
            const name = String(att.name || 'Dosya');
            if (body === `📎 ${name}` || body === '📎 Dosya') body = '';
        }
        if (body) {
            const p = document.createElement('span');
            p.className = 'gc-msg-text';
            p.textContent = body;
            el.appendChild(p);
        }
        if (att && att.url) {
            const a = document.createElement('a');
            a.href = att.url;
            a.target = '_blank';
            a.rel = 'noopener';
            a.className = 'gc-attach' + (att.is_image ? ' is-image' : '');
            if (att.is_image) {
                const img = document.createElement('img');
                img.src = att.url;
                img.alt = att.name || '';
                img.loading = 'lazy';
                a.appendChild(img);
            } else {
                a.textContent = att.name || 'Dosya indir';
                a.setAttribute('download', '');
            }
            el.appendChild(a);
        }
        const t = document.createElement('time');
        t.textContent = fmtTime(msg.created_at);
        el.appendChild(t);
        messagesEl.appendChild(el);
        afterId = Math.max(afterId, Number(msg.id) || 0);
        if (scroll !== false) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    function renderFaqs(list) {
        if (!faqsEl) return;
        faqsEl.innerHTML = '';
        if (!list || !list.length || mode !== 'bot') {
            faqsEl.hidden = true;
            return;
        }
        faqsEl.hidden = false;
        list.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'gc-faq-btn';
            btn.textContent = item.q;
            btn.addEventListener('click', () => sendMessage('', item.id));
            faqsEl.appendChild(btn);
        });
    }

    async function fetchStatus() {
        try {
            const res = await fetch(`${api}?action=status`, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (data && data.ok) {
                setOnlineUi(!!data.online, data.status_text || '');
            }
        } catch (e) { /* ignore */ }
    }

    async function poll() {
        if (!token || !open) return;
        try {
            const qs = new URLSearchParams({ action: 'poll', token, after_id: String(afterId) });
            const res = await fetch(`${api}?${qs}`, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            if (!data || !data.ok) {
                if (res.status === 404) {
                    token = '';
                    localStorage.removeItem(storageKey);
                    showIntro();
                }
                return;
            }
            mode = data.mode || 'live';
            if (data.session && data.session.status === 'closed') {
                resetToIntro();
                if (subEl) subEl.textContent = 'Görüşme sonlandırıldı';
                return;
            }
            applyAgentUi(data.session || null);
            (data.messages || []).forEach((m) => appendMsg(m, true));
            renderFaqs(data.faqs || []);
            showChat();
        } catch (e) { /* ignore */ }
    }

    async function startChat(name, phone) {
        const fd = new FormData();
        fd.set('action', 'start');
        fd.set('_csrf', csrf);
        fd.set('name', name);
        fd.set('phone', phone);
        const res = await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
        const data = await res.json();
        if (!data || !data.ok) {
            throw new Error((data && data.error) || 'Başlatılamadı');
        }
        token = data.session.token;
        localStorage.setItem(storageKey, token);
        mode = data.mode || 'live';
        afterId = 0;
        if (messagesEl) messagesEl.innerHTML = '';
        (data.messages || []).forEach((m) => appendMsg(m, true));
        renderFaqs(data.faqs || []);
        applyAgentUi(data.session || null);
        showChat();
        if (input) input.focus();
    }

    async function sendMessage(body, faqId) {
        if (!token) return;
        const file = (!faqId && fileInput?.files?.[0]) || null;
        const text = (body || '').trim();
        if (!text && !file && !faqId) return;
        const fd = new FormData();
        fd.set('action', 'send');
        fd.set('_csrf', csrf);
        fd.set('token', token);
        fd.set('body', text);
        if (faqId) fd.set('faq_id', faqId);
        if (file) fd.set('attachment', file);
        const res = await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
        const data = await res.json();
        if (!data || !data.ok) {
            window.alert((data && data.error) || 'Gönderilemedi');
            return;
        }
        if (data.message) appendMsg(data.message, true);
        if (data.bot_message) appendMsg(data.bot_message, true);
        if (input) input.value = '';
        if (fileInput) fileInput.value = '';
    }

    function resetToIntro() {
        token = '';
        afterId = 0;
        mode = 'live';
        localStorage.removeItem(storageKey);
        if (messagesEl) messagesEl.innerHTML = '';
        if (faqsEl) {
            faqsEl.innerHTML = '';
            faqsEl.hidden = true;
        }
        if (sendForm) sendForm.hidden = false;
        if (input) {
            input.value = '';
            input.disabled = false;
            input.style.height = '';
        }
        showIntro();
        fetchStatus();
    }

    async function closeSession() {
        if (!token) {
            resetToIntro();
            return true;
        }
        try {
            const fd = new FormData();
            fd.set('action', 'close');
            fd.set('_csrf', csrf);
            fd.set('token', token);
            const res = await fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' });
            const data = await res.json();
            if (!data || !data.ok) {
                window.alert((data && data.error) || 'Görüşme sonlandırılamadı');
                return false;
            }
        } catch (e) {
            window.alert('Görüşme sonlandırılamadı');
            return false;
        }
        resetToIntro();
        return true;
    }

    launcher?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        setOpen(!open);
    });
    closeBtn?.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        setOpen(false);
    });
    backdrop?.addEventListener('click', () => setOpen(false));

    document.querySelectorAll('[data-open-guest-chat]').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            setOpen(true);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && open) {
            e.preventDefault();
            setOpen(false);
        }
    });

    startForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (startError) startError.hidden = true;
        const name = (document.getElementById('gc-name')?.value || '').trim();
        const phone = (document.getElementById('gc-phone')?.value || '').trim();
        const btn = startForm.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;
        try {
            await startChat(name, phone);
        } catch (err) {
            if (startError) {
                startError.textContent = err.message || 'Hata';
                startError.hidden = false;
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    });

    sendForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const body = (input?.value || '').trim();
        const hasFile = !!(fileInput?.files?.[0]);
        if (!body && !hasFile) return;
        sendMessage(body);
    });

    // Enter: gönder · Shift+Enter: yeni satır
    input?.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter' || e.shiftKey || e.isComposing) return;
        e.preventDefault();
        if (typeof sendForm?.requestSubmit === 'function') sendForm.requestSubmit();
        else sendForm?.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
    });
    input?.addEventListener('input', () => {
        if (!input) return;
        input.style.height = 'auto';
        input.style.height = Math.min(input.scrollHeight, 112) + 'px';
    });

    restartBtn?.addEventListener('click', async () => {
        if (token && !window.confirm('Mevcut görüşme kapanacak ve yeni sohbet başlatılacak. Devam edilsin mi?')) {
            return;
        }
        restartBtn.disabled = true;
        if (endBtn) endBtn.disabled = true;
        try {
            await closeSession();
        } finally {
            restartBtn.disabled = false;
            if (endBtn) endBtn.disabled = false;
        }
    });

    endBtn?.addEventListener('click', async () => {
        if (!token) {
            resetToIntro();
            return;
        }
        endBtn.disabled = true;
        if (restartBtn) restartBtn.disabled = true;
        try {
            const ok = await closeSession();
            if (ok && subEl) {
                subEl.textContent = 'Görüşme sonlandırıldı';
            }
        } finally {
            endBtn.disabled = false;
            if (restartBtn) restartBtn.disabled = false;
        }
    });

    // Sayfa yüklenince panel kapalı kalsın; eski oturum varsa sadece token hatırlanır
    showIntro();
    if (token) {
        // Panel kapalı; kullanıcı zile basınca sohbet devam eder
    }
    fetchStatus();
    pollTimer = window.setInterval(() => {
        fetchStatus();
        if (open && token) poll();
    }, 3000);
    window.addEventListener('beforeunload', () => {
        if (pollTimer) window.clearInterval(pollTimer);
    });
}
