/**
 * Temel DevTools / incele caydırıcısı.
 * Not: Tarayıcı araçlarını gerçekten kapatmak mümkün değildir; bu yalnızca
 * sıradan F12 / sağ tık / kısayol kullanımını zorlaştırır.
 */
(function () {
    'use strict';

    if (window.__ttlDevtoolsGuard) return;
    window.__ttlDevtoolsGuard = true;

    var THRESHOLD = 160;
    var open = false;
    var overlay = null;

    function stopEvent(e) {
        e.preventDefault();
        e.stopPropagation();
        return false;
    }

    function isEditableTarget(t) {
        if (!t || !t.tagName) return false;
        var tag = String(t.tagName).toLowerCase();
        if (tag === 'input' || tag === 'textarea' || tag === 'select') return true;
        if (t.isContentEditable) return true;
        return false;
    }

    document.addEventListener('contextmenu', function (e) {
        stopEvent(e);
    }, true);

    document.addEventListener('keydown', function (e) {
        var key = e.key || '';
        var code = e.keyCode || e.which || 0;
        var ctrl = e.ctrlKey || e.metaKey;
        var shift = e.shiftKey;
        var alt = e.altKey;

        // F12
        if (key === 'F12' || code === 123) {
            return stopEvent(e);
        }

        // Ctrl/Cmd + Shift + I / J / C
        if (ctrl && shift && (key === 'I' || key === 'i' || key === 'J' || key === 'j' || key === 'C' || key === 'c' || code === 73 || code === 74 || code === 67)) {
            return stopEvent(e);
        }

        // Ctrl/Cmd + U (kaynak görüntüle)
        if (ctrl && !shift && !alt && (key === 'U' || key === 'u' || code === 85)) {
            return stopEvent(e);
        }

        // Ctrl/Cmd + S
        if (ctrl && !shift && !alt && (key === 'S' || key === 's' || code === 83) && !isEditableTarget(e.target)) {
            return stopEvent(e);
        }

        // Mac: Cmd + Option + I / J / C
        if (e.metaKey && alt && (key === 'I' || key === 'i' || key === 'J' || key === 'j' || key === 'C' || key === 'c' || code === 73 || code === 74 || code === 67)) {
            return stopEvent(e);
        }
    }, true);

    function clearConsole() {
        try {
            if (window.console) {
                if (typeof console.clear === 'function') console.clear();
                ['log', 'debug', 'info', 'warn', 'error', 'table', 'dir', 'dirxml', 'group', 'groupEnd', 'trace'].forEach(function (m) {
                    try {
                        console[m] = function () {};
                    } catch (err) { /* ignore */ }
                });
            }
        } catch (err) { /* ignore */ }
    }

    function ensureOverlay() {
        if (overlay) return overlay;
        overlay = document.createElement('div');
        overlay.id = 'ttl-devtools-block';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.innerHTML = '<div class="ttl-devtools-card"><strong>Geliştirici araçları kapalı</strong><p>Bu sayfada inceleme / konsol / ağ paneli kullanımı engellenmiştir. Devam etmek için araçları kapatın.</p></div>';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:2147483646;display:none;align-items:center;justify-content:center;padding:1.5rem;background:rgba(15,23,42,.92);backdrop-filter:blur(8px);';
        var style = document.createElement('style');
        style.textContent = '#ttl-devtools-block .ttl-devtools-card{max-width:26rem;width:100%;padding:1.5rem 1.35rem;border-radius:16px;background:#fff;color:#0f172a;text-align:center;font-family:Nunito,system-ui,sans-serif;box-shadow:0 20px 50px rgba(0,0,0,.35)}#ttl-devtools-block .ttl-devtools-card strong{display:block;font-size:1.15rem;margin-bottom:.55rem}#ttl-devtools-block .ttl-devtools-card p{margin:0;color:#475569;line-height:1.5;font-size:.95rem}';
        document.documentElement.appendChild(style);
        (document.body || document.documentElement).appendChild(overlay);
        return overlay;
    }

    function setBlocked(on) {
        open = on;
        try {
            var el = ensureOverlay();
            el.style.display = on ? 'flex' : 'none';
            document.documentElement.style.overflow = on ? 'hidden' : '';
        } catch (err) { /* ignore */ }
        if (on) clearConsole();
    }

    function detect() {
        // Mobil / dar ekranda yanlış pozitifleri azalt
        if (window.matchMedia && window.matchMedia('(max-width: 900px)').matches) {
            if (open) setBlocked(false);
            return;
        }
        var widthGap = window.outerWidth - window.innerWidth > THRESHOLD;
        var heightGap = window.outerHeight - window.innerHeight > THRESHOLD;
        var firebug = !!(window.console && window.console.firebug);
        if (widthGap || heightGap || firebug) {
            setBlocked(true);
        } else if (open) {
            setBlocked(false);
        }
    }

    // debugger tuzakları — sadece kısa, sayfayı dondurmasın
    function trap() {
        if (!open) return;
        try {
            // eslint-disable-next-line no-debugger
            (function () {}).constructor('debugger')();
        } catch (err) { /* ignore */ }
    }

    clearConsole();
    setInterval(clearConsole, 1200);
    setInterval(detect, 700);
    setInterval(trap, 2500);

    window.addEventListener('resize', detect);
    window.addEventListener('load', function () {
        clearConsole();
        detect();
    });
})();
