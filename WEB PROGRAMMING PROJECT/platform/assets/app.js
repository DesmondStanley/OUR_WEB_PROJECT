/* app.js - small enhancements. Every feature still works without JavaScript. */
const $ = (s, root = document) => root.querySelector(s);
const $$ = (s, root = document) => [...root.querySelectorAll(s)];
const root = document.documentElement;
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ---------- Things that live outside the page content (set up once) ---------- */

// Light / dark theme
$$('[data-theme-toggle]').forEach(btn => btn.addEventListener('click', () => {
    const dark = root.dataset.theme ? root.dataset.theme === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
    root.dataset.theme = dark ? 'light' : 'dark';
    try { localStorage.setItem('theme', root.dataset.theme); } catch (e) {}
}));

// Mobile menu
const setMenu = open => {
    document.body.classList.toggle('menu-open', open);
    $('[data-menu]')?.setAttribute('aria-expanded', open);
};
$('[data-menu]')?.addEventListener('click', () => setMenu(!document.body.classList.contains('menu-open')));
$('[data-menu-close]')?.addEventListener('click', () => setMenu(false));
addEventListener('keydown', e => e.key === 'Escape' && setMenu(false));

// Press "/" to jump to the search box
addEventListener('keydown', e => {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    if (/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName) || document.activeElement?.isContentEditable) return;
    const box = $('[data-filter]');
    if (box) { e.preventDefault(); box.focus(); box.select(); }
});

/* ---------- Smooth updates: swap the page content without a full reload ---------- */

const withTransition = change => (document.startViewTransition && !reduceMotion) ? document.startViewTransition(change) : change();

/** Replace #content with the one in a freshly fetched page. Returns false if a normal page load is needed. */
function swapContent(html, url, push) {
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const incoming = $('#content', doc);
    // A different kind of page (for example the login page after a timeout) needs a normal load
    if (!incoming || doc.body.className !== document.body.className) return false;
    withTransition(() => {
        $('#content').replaceChildren(...incoming.childNodes);
        document.title = doc.title;
        if (push && url !== location.href) history.pushState({}, '', url);
        init($('#content'));
        if (!push || !location.hash) $('#content').scrollTop = 0;
    });
    return true;
}

/** Send a form in the background, then show the page it redirects to. */
async function softSubmit(form, submitter) {
    try {
        const res = await fetch(form.getAttribute('action') || location.href, {
            method: 'POST', body: new URLSearchParams(new FormData(form)), credentials: 'same-origin',
            headers: { 'X-Requested-With': 'fetch' },
        });
        const sameSite = new URL(res.url).origin === location.origin;
        if (!res.ok || !sameSite || !swapContent(await res.text(), res.url, true)) throw new Error('reload');
    } catch (err) {
        form.dataset.hard = '1';
        form.requestSubmit(submitter);       // fall back to the normal form post
    }
}

/** Re-read the current page quietly (used when you return from another website). */
async function refreshContent() {
    try {
        const res = await fetch(location.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } });
        if (res.ok) swapContent(await res.text(), res.url, false);
    } catch (err) {}
}
addEventListener('popstate', () => location.reload());

// Confirm dialog, then stop double submissions
const dialog = $('#confirm-dialog');
let pending = null;
document.addEventListener('submit', e => {
    const form = e.target;
    if (form.dataset.confirm && !form.dataset.confirmed && dialog?.showModal) {
        e.preventDefault();
        pending = form;
        $('#confirm-text').textContent = form.dataset.confirm;
        dialog.showModal();
        return;
    }
    if (form.dataset.sending) { e.preventDefault(); return; }
    if (form.method === 'post') {
        if (form.hasAttribute('data-soft') && !form.dataset.hard && window.fetch) {
            e.preventDefault();
            const button = e.submitter || $('button[type=submit]', form);
            form.dataset.sending = '1';
            button?.classList.add('loading');
            softSubmit(form, button).finally(() => { delete form.dataset.sending; button?.classList.remove('loading'); });
            return;
        }
        form.dataset.sending = '1';
        $('button[type=submit]', form)?.classList.add('loading');
        // Return to the same scroll position after the page reloads
        try { sessionStorage.setItem('scroll', JSON.stringify([location.pathname, scrollY])); } catch (err) {}
    }
});
$('[data-cancel]')?.addEventListener('click', () => dialog.close());
$('[data-ok]')?.addEventListener('click', () => {
    dialog.close();
    pending.dataset.confirmed = '1';
    pending.requestSubmit();
});
try {
    const saved = JSON.parse(sessionStorage.getItem('scroll'));
    sessionStorage.removeItem('scroll');
    if (saved && saved[0] === location.pathname && !location.hash) scrollTo({ top: saved[1], behavior: 'instant' });
} catch (e) {}
// Reset buttons if the user comes back with the browser's Back button
addEventListener('pageshow', e => e.persisted && $$('form').forEach(f => {
    delete f.dataset.sending; delete f.dataset.confirmed;
    $('.loading', f)?.classList.remove('loading');
}));

// Opening a website from the library: remember it as "in progress" and refresh when the member comes back
let leftForWebsite = false;
document.addEventListener('click', e => {
    const link = e.target.closest('[data-opened]');
    if (!link) return;
    const form = $('#opened-form');
    if (form) fetch(location.pathname + location.search, { method: 'POST', body: new URLSearchParams(new FormData(form)), credentials: 'same-origin', keepalive: true }).catch(() => {});
    leftForWebsite = true;
});
document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible' && leftForWebsite) { leftForWebsite = false; refreshContent(); }
});

/* ---------- Things inside the page content (re-run after each smooth update) ---------- */

/** Show only the cards that match the search box and every dropdown, without reloading. */
function refilter(list) {
    const id = '#' + list.id;
    const q = ($(`[data-filter="${id}"]`)?.value || '').trim().toLowerCase();
    const selects = $$(`[data-live="${id}"]`);
    let shown = 0;
    [...list.children].forEach(item => {
        const okSearch = !q || (item.dataset.search || '').toLowerCase().includes(q);
        const okSelects = selects.every(s => !s.value || item.dataset[s.dataset.attr] === s.value);
        item.hidden = !(okSearch && okSelects);
        if (!item.hidden) shown++;
    });
    const none = $('[data-no-results]', list.parentElement);
    if (none) none.hidden = shown > 0;
}

function init(scope = document) {
    // Toast messages
    $$('.toast', scope).forEach(toast => {
        const close = () => { toast.classList.add('hide'); setTimeout(() => toast.remove(), 300); };
        $('[data-dismiss]', toast)?.addEventListener('click', close);
        if (!toast.classList.contains('alert-error')) setTimeout(close, 5000);
    });

    // Instant search and filters (the address bar is kept in step so a refresh keeps your choice)
    $$('[data-filter]', scope).forEach(input => {
        const list = $(input.dataset.filter);
        if (!list) return;
        input.addEventListener('input', () => refilter(list));
        input.addEventListener('keydown', e => e.key === 'Enter' && e.preventDefault());
    });
    $$('[data-live]', scope).forEach(select => {
        const list = $(select.dataset.live);
        if (!list) return;
        select.addEventListener('change', () => {
            refilter(list);
            const url = new URL(location.href);
            select.value ? url.searchParams.set(select.name, select.value) : url.searchParams.delete(select.name);
            history.replaceState({}, '', url);
        });
        refilter(list);
    });
    $$('[data-autosubmit]', scope).forEach(el => el.addEventListener('change', () => el.form.submit()));
    $$('[data-print]', scope).forEach(el => el.addEventListener('click', () => print()));

    // Show / hide password
    $$('[data-reveal]', scope).forEach(btn => btn.addEventListener('click', () => {
        const field = btn.previousElementSibling;
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Hide' : 'Show';
    }));

    // Password strength meter
    $$('[data-strength]', scope).forEach(field => field.addEventListener('input', () => {
        const v = field.value;
        const score = !v ? 0 : [v.length >= 8, /[A-Za-z]/.test(v) && /\d/.test(v), v.length >= 12, /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
        const meter = $('.meter', field.form);
        meter.dataset.score = score;
        $('[data-strength-text]', field.form).textContent =
            !v ? 'At least 8 characters, with a letter and a number.' : ['Too weak', 'Weak', 'Fair', 'Good', 'Strong'][score];
    }));

    // Matching passwords
    $$('[data-match]', scope).forEach(confirm => {
        const first = $('#' + confirm.dataset.match, confirm.form);
        const check = () => confirm.setCustomValidity(confirm.value && confirm.value !== first.value ? 'Passwords do not match.' : '');
        confirm.addEventListener('input', check);
        first.addEventListener('input', check);
    });

    // Character counters
    $$('textarea[data-counter]', scope).forEach(area => {
        const out = document.createElement('small');
        out.className = 'counter';
        area.after(out);
        const update = () => out.textContent = `${area.value.length} / ${area.maxLength}`;
        area.addEventListener('input', update);
        update();
    });

    // Admin: "lesson" or "link to another website" changes the labels in the resource form
    $$('[data-kind-toggle]', scope).forEach(select => {
        const apply = () => {
            const site = select.value === '1';
            $$('[data-kind-label]', select.form).forEach(l => { l.textContent = site ? l.dataset.website : l.dataset.lesson; });
            $('#url', select.form).required = site;
            $('[data-kind-help]', select.form).hidden = !site;
        };
        select.addEventListener('change', apply);
        apply();
    });

    // Profile picture preview and size check
    const file = $('#avatar', scope);
    file?.addEventListener('change', () => {
        const f = file.files[0];
        if (!f) return;
        const note = $('.dropzone small');
        if (f.size > 2 * 1024 * 1024) { note.textContent = 'That file is over 2 MB. Choose a smaller one.'; file.value = ''; return; }
        $('.dropzone strong').textContent = f.name;
        const img = document.createElement('img');
        img.className = 'avatar xl';
        img.alt = 'Preview';
        img.src = URL.createObjectURL(f);
        $('[data-preview]').replaceChildren(img);
    });

    // Count-up numbers and gentle reveal on scroll
    if (!reduceMotion) {
        $$('[data-count]', scope).forEach(el => {
            const end = Number(el.dataset.count), start = performance.now();
            const step = t => {
                const p = Math.min(1, Math.max(0, (t - start) / 700));
                el.textContent = Math.round(end * (1 - (1 - p) ** 3));
                if (p < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        });
        const watcher = new IntersectionObserver(entries => entries.forEach(en => {
            if (en.isIntersecting) { en.target.classList.add('visible'); watcher.unobserve(en.target); }
        }));
        $$('.reveal', scope).forEach(el => { el.classList.add('animate'); watcher.observe(el); });
    }
}
init();
