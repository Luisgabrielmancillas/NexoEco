import '../css/site-messages.css';

const uuid = () => crypto.randomUUID();
function sessionVisit() {
    try {
        let visit = sessionStorage.getItem('site-message-visit');
        if (!visit) sessionStorage.setItem('site-message-visit', visit = uuid());
        return visit;
    } catch { return uuid(); }
}
function buttons(target, values, preview = false) {
    target.replaceChildren();
    (values || []).forEach(button => {
        if (!button.label || !/^(\/(?!\/)[^\\\s]*|#[^\s]*)$/.test(button.url || '')) return;
        const link = document.createElement('a');
        link.textContent = button.label;
        link.href = button.url;
        if (preview) link.addEventListener('click', e => e.preventDefault());
        target.append(link);
    });
}
const root = document.querySelector('[data-site-messages]');
if (root) {
    const dialog = root.querySelector('dialog');
    const notices = root.querySelector('[data-site-notices]');
    const entry = uuid(), session = sessionVisit();
    const firstSeen = new Map(), blocked = new Set();
    let current = null, busy = false, noticeSignature = '';
    root.querySelector('[data-site-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', e => { if (e.target === dialog) { const r = dialog.getBoundingClientRect(); if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dialog.close(); } });
    function render(m) {
        dialog.querySelector('h2').textContent = m.title;
        dialog.querySelector('[data-site-body]').textContent = m.body;
        const img = dialog.querySelector('img');
        img.hidden = !m.image;
        if (m.image) img.src = m.image; else img.removeAttribute('src');
        buttons(dialog.querySelector('[data-site-buttons]'), m.buttons);
    }
    async function refresh() {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(`${root.dataset.feed}?surface=${root.dataset.surface}`, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!response.ok) return;
            const { messages } = await response.json();
            const visibleNotices = messages.filter(m => m.kind === 'notice');
            const signature = JSON.stringify(visibleNotices);
            if (signature !== noticeSignature) {
                noticeSignature = signature;
                notices.replaceChildren();
                notices.hidden = !visibleNotices.length;
                const track = document.createElement('div');
                track.className = 'site-notice-track';
                for (let copy = 0; copy < 2; copy++) visibleNotices.forEach(m => {
                    const span = document.createElement('span');
                    span.textContent = `${m.title}: ${m.body}`;
                    if (copy) span.setAttribute('aria-hidden', 'true');
                    track.append(span);
                });
                notices.append(track);
            }
            if (dialog.open) {
                const updated = messages.find(m => m.id === current);
                if (updated) render(updated); else dialog.close();
                return;
            }
            for (const m of messages.filter(m => m.kind === 'announcement')) {
                if (!firstSeen.has(m.id)) firstSeen.set(m.id, Date.now());
                const visit = m.frequency === 'entry' ? entry : session;
                if (blocked.has(m.id) || Date.now() - firstSeen.get(m.id) < m.delay_seconds * 1000
                    || (m.frequency === 'once' && m.views >= 1)
                    || (m.frequency === 'limited' && m.views >= m.max_views)
                    || (['entry', 'session'].includes(m.frequency) && m.visit === visit)
                    || (m.frequency === 'repeat' && m.last_seen_at && Date.now() < Date.parse(m.last_seen_at.replace(' ', 'T') + 'Z') + m.interval_seconds * 1000)) continue;
                // Do not overlap location, account or other application dialogs.
                if (document.querySelector('dialog[open]')) break;
                const seen = await fetch(`${root.dataset.seen}/${m.id}/visto`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ visit, surface: root.dataset.surface }) });
                if (!seen.ok || !(await seen.json()).allowed) continue;
                if (['entry', 'session', 'once'].includes(m.frequency)) blocked.add(m.id);
                current = m.id;
                render(m);
                dialog.showModal();
                break;
            }
        } catch { /* Retry automatically after transient connection failures. */ }
        finally { busy = false; }
    }
    refresh();
    setInterval(refresh, 3000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
}
const form = document.querySelector('[data-message-preview]');
if (form) {
    const output = document.querySelector('[data-preview-output]');
    let imageUrl;
    const update = () => {
        output.querySelector('[data-preview-title]').textContent = form.elements.title.value;
        output.querySelector('[data-preview-body]').textContent = form.elements.body.value;
        buttons(output.querySelector('[data-preview-buttons]'), [0, 1, 2].map(i => ({ label: form.elements[`buttons[${i}][label]`]?.value, url: form.elements[`buttons[${i}][url]`]?.value })), true);
        const image = output.querySelector('img');
        const file = form.elements.image?.files?.[0];
        if (imageUrl) URL.revokeObjectURL(imageUrl);
        const source = file ? (imageUrl = URL.createObjectURL(file)) : (!form.elements.remove_image?.checked ? form.querySelector('.site-preview-image')?.src : null);
        image.hidden = !source;
        if (source) image.src = source;
    };
    form.addEventListener('input', update);
    update();
}
