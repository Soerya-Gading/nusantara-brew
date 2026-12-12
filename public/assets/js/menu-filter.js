// Pencarian menu dan penanda kategori yang sedang terlihat.
const menuInput = document.querySelector('[data-menu-filter]');
const categoryBlocks = [...document.querySelectorAll('[data-category]')];
const categoryLinks = [...document.querySelectorAll('[data-category-link]')];
const noMenu = document.querySelector('[data-menu-none]');

const linkFor = (block) => categoryLinks.find((link) => link.hash === `#${block.id}`);

const markActive = () => {
    const shown = categoryBlocks.filter((block) => !block.hidden);
    const atBottom = window.scrollY > 0
        && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4;
    const passed = shown.filter((block) => block.getBoundingClientRect().top < 220);
    const current = atBottom ? shown.at(-1) : passed.at(-1) ?? shown[0];
    categoryLinks.forEach((link) => {
        const active = current !== undefined && link.hash === `#${current.id}`;
        link.classList.toggle('active', active);
        if (active) {
            link.setAttribute('aria-current', 'true');
        } else {
            link.removeAttribute('aria-current');
        }
    });
};

menuInput?.addEventListener('input', () => {
    const term = menuInput.value.trim().toLowerCase();
    let visible = 0;
    categoryBlocks.forEach((block) => {
        let inBlock = 0;
        block.querySelectorAll('[data-menu-card]').forEach((card) => {
            const match = card.dataset.search.includes(term);
            card.hidden = !match;
            inBlock += match ? 1 : 0;
        });
        block.hidden = inBlock === 0;
        const link = linkFor(block);
        if (link) {
            link.hidden = inBlock === 0;
        }
        visible += inBlock;
    });
    noMenu.hidden = visible > 0;
    markActive();
});

if (categoryLinks.length) {
    document.addEventListener('scroll', markActive, { passive: true });
    markActive();
}
