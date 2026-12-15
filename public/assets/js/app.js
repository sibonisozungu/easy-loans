(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var header = document.getElementById('siteHeader');

    // Public site: mobile navigation toggle.
    var navBtn = document.querySelector('[data-nav-toggle]');
    if (header && navBtn) {
        navBtn.addEventListener('click', function () {
            var open = header.classList.toggle('nav-open');
            navBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    // Public site: header turns solid after scrolling; scroll-to-top button appears.
    var toTop = document.querySelector('[data-scroll-top]');
    function onScroll() {
        var y = window.scrollY || document.documentElement.scrollTop;
        if (header) { header.classList.toggle('scrolled', y > 20); }
        if (toTop) { toTop.classList.toggle('visible', y > 400); }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    if (toTop) {
        toTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
        });
    }

    // Light/dark theme toggle.
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var root = document.documentElement;
            var dark = root.getAttribute('data-theme') === 'dark';
            var next = dark ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) { /* ignore */ }
        });
    });

    // Scroll reveal. Elements are only hidden once JS has run, so no-JS visitors see everything.
    if (!reduceMotion && 'IntersectionObserver' in window) {
        var targets = document.querySelectorAll('.reveal-on-scroll, .block .card, .steps li, .feature, .faq details, .section-head, .tracker, .stat');
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) {
                    var t = en.target;
                    t.classList.add('in');
                    io.unobserve(t);
                    // Once the entrance has played, drop the helper classes so hover effects are instant.
                    setTimeout(function () {
                        t.classList.remove('reveal', 'in');
                        t.style.transitionDelay = '';
                    }, 1000);
                }
            });
        }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });
        targets.forEach(function (el, i) {
            el.classList.add('reveal');
            el.style.transitionDelay = ((i % 4) * 70) + 'ms';
            io.observe(el);
        });
    }

    // Animated counters.
    var counters = document.querySelectorAll('[data-count]');
    function runCounter(el) {
        var end = parseInt(el.getAttribute('data-count'), 10) || 0;
        if (reduceMotion || end <= 1) { el.textContent = String(end); return; }
        var start = null;
        function step(ts) {
            if (start === null) { start = ts; }
            var p = Math.min((ts - start) / 1200, 1);
            el.textContent = String(Math.round(end * p));
            if (p < 1) { requestAnimationFrame(step); }
        }
        requestAnimationFrame(step);
    }
    if ('IntersectionObserver' in window) {
        var co = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { runCounter(en.target); co.unobserve(en.target); }
            });
        }, { threshold: 0.5 });
        counters.forEach(function (c) { co.observe(c); });
    }

    // reCAPTCHA: scale the fixed-size widget to the width of the form fields.
    var fitCaptcha = function () {
        document.querySelectorAll('[data-captcha-wrap]').forEach(function (wrap) {
            var box = wrap.firstElementChild;
            if (!box) { return; }
            var scale = Math.min(Math.max(wrap.clientWidth / 304, 0.6), 1.6);
            box.style.transform = 'scale(' + scale.toFixed(3) + ')';
            wrap.style.height = Math.ceil(78 * scale) + 'px';
        });
    };
    fitCaptcha();
    window.addEventListener('resize', fitCaptcha);
    window.addEventListener('load', fitCaptcha);

    // Print buttons (inline handlers are blocked by the content security policy).
    document.querySelectorAll('[data-print]').forEach(function (el) {
        el.addEventListener('click', function () { window.print(); });
    });

    // Portal: sidebar drawer on small screens.
    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (el) {
        el.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-open');
        });
    });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') {
            document.body.classList.remove('sidebar-open');
            if (header) { header.classList.remove('nav-open'); }
        }
    });
})();

(function () {
    'use strict';
    // Tables: label each cell with its column heading so phones can show rows as cards.
    document.querySelectorAll('table.table:not(.table--compact)').forEach(function (t) {
        var heads = t.querySelectorAll('thead th');
        if (!heads.length || t.querySelector('tbody th')) { return; }
        var labels = Array.prototype.map.call(heads, function (h) { return h.textContent.trim(); });
        t.querySelectorAll('tbody tr').forEach(function (tr) {
            if (tr.children.length !== labels.length) { return; }
            Array.prototype.forEach.call(tr.children, function (td, i) { td.setAttribute('data-label', labels[i]); });
        });
        t.classList.add('table--cards');
    });

    // Flash messages become toasts. Errors stay until closed; the rest fade after a few seconds.
    var flashes = document.querySelectorAll('[data-flash]');
    if (flashes.length) {
        var stack = document.createElement('div');
        stack.className = 'toast-stack';
        stack.setAttribute('aria-live', 'polite');
        document.body.appendChild(stack);
        flashes.forEach(function (el) {
            var keep = el.classList.contains('alert-danger') || el.classList.contains('alert-warning');
            var text = document.createElement('span');
            text.textContent = el.textContent;
            var close = document.createElement('button');
            close.type = 'button'; close.className = 'toast-close'; close.setAttribute('aria-label', 'Dismiss'); close.innerHTML = '&times;';
            el.textContent = '';
            el.appendChild(text); el.appendChild(close);
            el.classList.remove('alert-inline');
            stack.appendChild(el);
            var dismiss = function () { el.classList.add('leaving'); setTimeout(function () { el.remove(); }, 260); };
            close.addEventListener('click', dismiss);
            if (!keep) { setTimeout(dismiss, 6000); }
        });
    }

    // Confirmation dialog for forms and buttons marked data-confirm="Message".
    var dlg = null;
    function ask(message, title, onYes) {
        if (!window.HTMLDialogElement) { if (window.confirm(message)) { onYes(); } return; }
        if (!dlg) {
            dlg = document.createElement('dialog');
            dlg.className = 'confirm';
            dlg.innerHTML = '<h3></h3><p></p><div class="actions"><button type="button" class="btn btn-outline" data-no>Cancel</button><button type="button" class="btn btn-primary" data-yes>Confirm</button></div>';
            document.body.appendChild(dlg);
            dlg.querySelector('[data-no]').addEventListener('click', function () { dlg.close(); });
        }
        dlg.querySelector('h3').textContent = title || 'Are you sure?';
        dlg.querySelector('p').textContent = message;
        var yes = dlg.querySelector('[data-yes]');
        var fresh = yes.cloneNode(true);
        yes.parentNode.replaceChild(fresh, yes);
        fresh.addEventListener('click', function () { dlg.close(); onYes(); });
        dlg.showModal();
    }
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var btn = e.submitter;
        var holder = (btn && btn.hasAttribute('data-confirm')) ? btn : (form.hasAttribute('data-confirm') ? form : null);
        if (!holder || form.dataset.confirmed === '1') { return; }
        e.preventDefault();
        ask(holder.getAttribute('data-confirm'), holder.getAttribute('data-confirm-title'), function () {
            form.dataset.confirmed = '1';
            if (form.requestSubmit && btn) { form.requestSubmit(btn); } else { form.submit(); }
        });
    });
})();
(function () {
    'use strict';
    // Consultant queue: filter chips and search.
    document.querySelectorAll('[data-queue]').forEach(function (box) {
        var rows = box.querySelectorAll('tbody tr[data-bucket]');
        var chips = box.querySelectorAll('[data-chip]');
        var search = box.querySelector('[data-queue-search]');
        var empty = box.querySelector('.queue-empty');
        var current = (box.querySelector('[data-chip].active') || {}).getAttribute ? box.querySelector('[data-chip].active').getAttribute('data-chip') : 'all';
        function apply() {
            var q = search ? search.value.trim().toLowerCase() : '';
            var shown = 0;
            rows.forEach(function (tr) {
                var ok = (current === 'all' || tr.getAttribute('data-bucket') === current) && (!q || tr.getAttribute('data-search').indexOf(q) !== -1);
                tr.hidden = !ok;
                if (ok) { shown++; }
            });
            if (empty) { empty.hidden = shown > 0; }
        }
        chips.forEach(function (c) {
            c.addEventListener('click', function () {
                current = c.getAttribute('data-chip');
                chips.forEach(function (o) { o.classList.toggle('active', o === c); o.setAttribute('aria-pressed', o === c ? 'true' : 'false'); });
                apply();
            });
        });
        if (search) { search.addEventListener('input', apply); }
        apply();
    });
})();

(function () {
    'use strict';
    // Long tables: show the first N rows and a "Show all" button.
    document.querySelectorAll('table[data-limit]').forEach(function (t) {
        var limit = parseInt(t.getAttribute('data-limit'), 10) || 10;
        var rows = t.querySelectorAll('tbody tr');
        if (rows.length <= limit) { return; }
        for (var i = limit; i < rows.length; i++) { rows[i].hidden = true; }
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'btn btn-outline btn-sm show-all';
        btn.textContent = 'Show all ' + rows.length;
        btn.addEventListener('click', function () {
            for (var j = limit; j < rows.length; j++) { rows[j].hidden = false; }
            btn.remove();
        });
        (t.closest('.table-wrap') || t).insertAdjacentElement('afterend', btn);
    });

    // Admin branding page: keep the colour picker and hex box in step and show the contrast ratios.
    var brandHex = document.querySelector('[data-brand-hex]');
    var brandPick = document.querySelector('[data-brand-picker]');
    var brandBox = document.querySelector('[data-brand-contrast]');
    if (brandHex && brandPick && brandBox) {
        var lum = function (hex) {
            var c = [1, 3, 5].map(function (i) {
                var v = parseInt(hex.substr(i, 2), 16) / 255;
                return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
            });
            return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
        };
        var ratio = function (a, b) {
            var x = lum(a), y = lum(b);
            return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
        };
        var label = function (n) { return n.toFixed(1) + ':1 ' + (n >= 4.5 ? '(passes)' : '(too low)'); };
        var update = function (hex) {
            if (!/^#[0-9a-fA-F]{6}$/.test(hex)) { return; }
            var w = ratio('#ffffff', hex), n = ratio('#071a3d', hex);
            brandBox.querySelector('[data-contrast-white]').textContent = label(w);
            brandBox.querySelector('[data-contrast-navy]').textContent = label(n);
            brandBox.querySelector('[data-contrast-warning]').hidden = Math.max(w, n) >= 4.5;
        };
        // "Pick from the logo" locks the colour inputs; "Choose myself" unlocks them.
        var modeBox = document.querySelector('[data-brand-mode]');
        if (modeBox) {
            var setMode = function () {
                var checked = modeBox.querySelector('input[name="brand_color_mode"]:checked');
                var logo = checked && checked.value === 'logo';
                brandPick.disabled = logo;
                brandHex.disabled = logo;
                modeBox.querySelectorAll('[data-mode-hint]').forEach(function (h) { h.hidden = h.getAttribute('data-mode-hint') !== (logo ? 'logo' : 'manual'); });
            };
            modeBox.addEventListener('change', setMode);
            setMode();
        }
        brandPick.addEventListener('input', function () { brandHex.value = brandPick.value; update(brandPick.value); });
        brandHex.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(brandHex.value)) { brandPick.value = brandHex.value; }
            update(brandHex.value);
        });
    }
})();