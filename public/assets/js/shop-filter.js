// Saring kartu kedai yang sudah tampil. Tanpa JavaScript, form tetap mencari lewat server.
const shopCards = [...document.querySelectorAll('[data-shop-card]')];
const shopInput = document.querySelector('[data-shop-filter]');
const openChips = document.querySelectorAll('[data-shop-open]');
const noShop = document.querySelector('[data-shop-none]');
let openOnly = false;

const filterShops = () => {
    const term = shopInput ? shopInput.value.trim().toLowerCase() : '';
    let visible = 0;
    shopCards.forEach((card) => {
        const match = card.dataset.search.includes(term) && (!openOnly || card.dataset.open === '1');
        card.hidden = !match;
        visible += match ? 1 : 0;
    });
    if (noShop) {
        noShop.hidden = visible > 0;
    }
};

shopInput?.addEventListener('input', filterShops);
openChips.forEach((chip) => chip.addEventListener('click', () => {
    openOnly = chip.dataset.shopOpen === '1';
    openChips.forEach((other) => {
        other.classList.toggle('active', other === chip);
        other.setAttribute('aria-pressed', String(other === chip));
    });
    filterShops();
}));
