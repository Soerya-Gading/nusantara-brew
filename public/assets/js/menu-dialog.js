// Dialog detail menu: jumlah porsi dan subtotal. Harga dan stok final tetap ditentukan server.
const dialog = document.getElementById('menu-dialog');

if (dialog) {
    const nameEl = document.getElementById('menu-dialog-name');
    const descEl = document.getElementById('menu-dialog-description');
    const priceEl = document.getElementById('menu-dialog-price');
    const stockEl = document.getElementById('menu-dialog-stock');
    const noteEl = document.getElementById('menu-dialog-note');
    const idInput = document.getElementById('menu-dialog-id');
    const addBtn = document.getElementById('menu-dialog-add');
    const closeBtn = document.getElementById('menu-dialog-close');
    const imageWrap = document.getElementById('menu-dialog-img-wrap');
    const imageEl = document.getElementById('menu-dialog-img');
    const qtyEl = document.getElementById('menu-dialog-qty');
    const subtotalEl = document.getElementById('menu-dialog-subtotal');
    let unitPrice = 0;

    const updateSubtotal = () => {
        const quantity = Math.max(1, Number(qtyEl.value) || 1);
        subtotalEl.textContent = 'Rp ' + (unitPrice * quantity).toLocaleString('id-ID');
    };
    qtyEl.addEventListener('input', updateSubtotal);

    document.querySelectorAll('[data-menu-dialog]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const data = trigger.dataset;
            const inStock = data.available === '1';
            const available = inStock && data.open === '1';

            if (idInput && data.id) {
                idInput.value = data.id;
            }
            nameEl.textContent = data.name;
            descEl.textContent = data.description;
            priceEl.textContent = data.price;
            stockEl.textContent = inStock ? `Stok: ${data.stock}` : 'Habis';
            unitPrice = Number(data.unitPrice) || 0;
            qtyEl.value = 1;
            qtyEl.max = Math.max(1, Math.min(99, Number(data.stock)));
            qtyEl.disabled = !available;
            updateSubtotal();
            qtyEl.dispatchEvent(new Event('stepper:sync'));

            if (imageWrap && imageEl) {
                if (data.image) {
                    imageEl.src = data.image;
                    imageEl.alt = `Foto ${data.name}`;
                    imageWrap.hidden = false;
                } else {
                    imageEl.removeAttribute('src');
                    imageEl.alt = '';
                    imageWrap.hidden = true;
                }
            }

            noteEl.hidden = available;
            noteEl.textContent = inStock ? 'Kedai sedang tidak menerima pesanan.' : 'Menu ini sedang habis.';
            if (addBtn) {
                addBtn.disabled = !available;
            }

            if (typeof dialog.showModal === 'function') {
                dialog.showModal();
            } else {
                dialog.setAttribute('open', '');
            }
        });
    });

    closeBtn.addEventListener('click', () => dialog.close());

    // Klik area gelap di luar panel menutup dialog.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
}
