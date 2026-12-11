const panel = document.querySelector('[data-management-panel]');
if (panel) {
    const button = panel.querySelector('summary');
    const nav = panel.querySelector('nav');
    const hover = matchMedia('(hover: hover) and (pointer: fine)');
    const key = 'cone-management-position';
    let pinned = false;
    let drag = null;
    let suppressClick = false;
    let leaveTimer;
    function orient() {
        const rect = button.getBoundingClientRect();
        const width = Math.min(320, innerWidth - 32);
        const left = Math.max(8, Math.min(rect.left, innerWidth - width - 8));
        nav.style.left = `${left - rect.left}px`;
        nav.style.right = 'auto';
        panel.toggleAttribute('data-down', rect.top < innerHeight / 2);
        const available = panel.hasAttribute('data-down') ? innerHeight - rect.bottom : rect.top;
        nav.style.maxBlockSize = `${Math.max(0, available - 16)}px`;
    }
    function place(x, y) {
        const margin = 8;
        x = Math.max(margin, Math.min(x, innerWidth - button.offsetWidth - margin));
        y = Math.max(margin, Math.min(y, innerHeight - button.offsetHeight - margin));
        Object.assign(panel.style, { left: `${x}px`, top: `${y}px`, right: 'auto', bottom: 'auto' });
        orient();
    }
    try {
        const saved = JSON.parse(localStorage.getItem(key));
        if (saved && Number.isFinite(saved.x) && Number.isFinite(saved.y)) place(saved.x, saved.y);
    } catch { /* Le stockage n'est pas indispensable. */ }
    function close() { pinned = false; panel.open = false; }
    function open() { orient(); panel.open = true; }
    panel.addEventListener('pointerenter', () => {
        clearTimeout(leaveTimer);
        if (hover.matches && !drag) open();
    });
    panel.addEventListener('pointerleave', () => {
        if (!hover.matches) return;
        leaveTimer = setTimeout(() => {
            if (!pinned && !drag && !nav.contains(document.activeElement)) panel.open = false;
        }, 180);
    });
    button.addEventListener('click', event => {
        event.preventDefault();
        if (suppressClick && event.detail !== 0) { suppressClick = false; return; }
        suppressClick = false;
        if (pinned) close();
        else { pinned = true; open(); }
    });
    button.addEventListener('pointerdown', event => {
        if (event.button !== 0 || !event.isPrimary) return;
        suppressClick = false;
        const rect = button.getBoundingClientRect();
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY, left: rect.left, top: rect.top, moved: false };
    });
    window.addEventListener('pointermove', event => {
        if (!drag || drag.id !== event.pointerId) return;
        const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
        if (!drag.moved && Math.hypot(dx, dy) < 7) return;
        if (!drag.moved) {
            drag.moved = true;
            close();
            panel.setAttribute('data-dragging', '');
            button.setPointerCapture(event.pointerId);
        }
        place(drag.left + dx, drag.top + dy);
    });
    function finish(event) {
        if (!drag || drag.id !== event.pointerId) return;
        if (drag.moved) {
            suppressClick = true;
            const rect = button.getBoundingClientRect();
            try { localStorage.setItem(key, JSON.stringify({x: rect.left, y: rect.top})); } catch { }
            panel.removeAttribute('data-dragging');
            if (button.hasPointerCapture(event.pointerId)) button.releasePointerCapture(event.pointerId);
        }
        drag = null;
    }
    window.addEventListener('pointerup', finish);
    window.addEventListener('pointercancel', finish);
    document.addEventListener('pointerdown', event => { if (!panel.contains(event.target)) close(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && panel.open) { close(); button.focus(); }
        if (event.key === 'Escape') suppressClick = false;
    });
    window.addEventListener('resize', () => {
        if (panel.style.left) { const rect = button.getBoundingClientRect(); place(rect.left, rect.top); }
        else orient();
    });
    orient();
}
