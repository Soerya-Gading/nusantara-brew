// Pembaruan otomatis tiap 10 detik selama halaman terlihat (konsep §9.4), plus tab antrean.
const POLL_MS = 10000;

const fetchPage = async () => {
    const response = await fetch(window.location.href, { credentials: 'same-origin' });
    if (!response.ok || response.redirected) {
        return null;
    }
    return new DOMParser().parseFromString(await response.text(), 'text/html');
};

const poll = (check) => setInterval(() => {
    if (document.visibilityState === 'visible') {
        check().catch(() => {}); // Gangguan jaringan: coba lagi pada putaran berikutnya
    }
}, POLL_MS);

const orderPage = document.querySelector('[data-order-status]');
if (orderPage && !['completed', 'cancelled'].includes(orderPage.dataset.orderStatus)) {
    poll(async () => {
        const next = (await fetchPage())?.querySelector('[data-order-status]');
        if (next && next.dataset.orderStatus !== orderPage.dataset.orderStatus) {
            window.location.reload();
        }
    });
}

const queue = document.querySelector('[data-queue]');
if (queue) {
    const storageKey = `queue-tab:${window.location.pathname}`;

    const selectTab = (id) => {
        const tabs = [...queue.querySelectorAll('.queue-tab')];
        const chosen = tabs.find((tab) => tab.id === id) ?? tabs[0];
        tabs.forEach((tab) => {
            const selected = tab === chosen;
            tab.classList.toggle('active', selected);
            tab.setAttribute('aria-selected', String(selected));
            document.getElementById(tab.getAttribute('aria-controls')).hidden = !selected;
        });
    };
    const ticketCodes = (root) => [...root.querySelectorAll('[data-ticket]')].map((ticket) => ticket.dataset.ticket);
    // Isi tiap panel menentukan apakah antrean berubah
    const signature = (root) => [...root.querySelectorAll('.queue-panel')]
        .map((panel) => ticketCodes(panel).join())
        .join('|');

    queue.addEventListener('click', (event) => {
        const tab = event.target.closest('.queue-tab');
        if (tab) {
            sessionStorage.setItem(storageKey, tab.id);
            selectTab(tab.id);
        }
    });
    selectTab(sessionStorage.getItem(storageKey));

    poll(async () => {
        const next = (await fetchPage())?.querySelector('[data-queue]');
        if (!next || signature(next) === signature(queue) || queue.querySelector('form[data-submitting]')) {
            return;
        }
        const known = new Set(ticketCodes(queue));
        const active = queue.querySelector('.queue-tab.active')?.id;
        queue.innerHTML = next.innerHTML;
        selectTab(active);
        const fresh = [...queue.querySelectorAll('[data-ticket]')].filter((ticket) => !known.has(ticket.dataset.ticket));
        fresh.forEach((ticket) => ticket.classList.add('is-new'));
        document.querySelector('[data-queue-status]').textContent = fresh.length
            ? `${fresh.length} pesanan baru masuk.`
            : 'Antrean diperbarui.';
    });
}
