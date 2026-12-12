// Interaksi umum: status kirim form, stepper jumlah, tampil/sembunyi kata sandi, tutup alert, motif hero.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented) {
        return;
    }
    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }
    if (form.method === 'post') {
        form.dataset.submitting = '1';
        const button = event.submitter ?? form.querySelector('[type="submit"]');
        button?.classList.add('is-loading');
    }
});

// Kembali lewat tombol Back memulihkan halaman dari cache, jadi status kirim harus dibersihkan.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach((form) => delete form.dataset.submitting);
    document.querySelectorAll('.is-loading').forEach((button) => button.classList.remove('is-loading'));
});

document.querySelectorAll('[data-stepper]').forEach((stepper) => {
    const input = stepper.querySelector('input');
    const buttons = stepper.querySelectorAll('[data-step]');
    const initial = input.value;
    let timer;

    const sync = () => {
        const value = Number(input.value) || 1;
        buttons.forEach((button) => {
            const limit = Number(button.dataset.step) < 0 ? value <= Number(input.min) : value >= Number(input.max);
            button.disabled = input.disabled || limit;
        });
    };
    const submitSoon = () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            if (input.value !== initial && input.reportValidity()) {
                input.form.requestSubmit();
            }
        }, 600);
    };

    buttons.forEach((button) => button.addEventListener('click', () => {
        const next = (Number(input.value) || 1) + Number(button.dataset.step);
        input.value = Math.min(Number(input.max), Math.max(Number(input.min), next));
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }));
    input.addEventListener('input', () => {
        sync();
        if ('autosubmit' in stepper.dataset) {
            submitSoon();
        }
    });
    input.addEventListener('stepper:sync', sync);
    sync();
});

document.querySelectorAll('input[type="password"]').forEach((input) => {
    const wrap = document.createElement('span');
    wrap.className = 'password-wrap';
    input.before(wrap);
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'password-toggle';
    toggle.textContent = 'Lihat';
    toggle.setAttribute('aria-label', 'Lihat kata sandi');
    toggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        toggle.textContent = show ? 'Tutup' : 'Lihat';
        toggle.setAttribute('aria-label', show ? 'Tutup kata sandi' : 'Lihat kata sandi');
    });
    wrap.append(input, toggle);
});

document.querySelectorAll('.alert-success, .alert-warning').forEach((alert) => {
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'alert-close';
    close.setAttribute('aria-label', 'Tutup pesan');
    close.textContent = '×';
    close.addEventListener('click', () => alert.remove());
    alert.append(close);
});

document.querySelectorAll('[data-hero]').forEach((hero) => {
    hero.addEventListener('pointermove', (event) => {
        const box = hero.getBoundingClientRect();
        hero.style.setProperty('--mx', `${event.clientX - box.left}px`);
        hero.style.setProperty('--my', `${event.clientY - box.top}px`);
    });
});
