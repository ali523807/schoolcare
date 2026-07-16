document.addEventListener('DOMContentLoaded', () => {
    const menuButton = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-menu]');

    menuButton?.addEventListener('click', () => {
        const isOpen = menu?.classList.toggle('show') ?? false;
        menuButton.setAttribute('aria-expanded', String(isOpen));
    });

    document.querySelectorAll('[data-menu] a').forEach((link) => {
        link.addEventListener('click', () => {
            menu?.classList.remove('show');
            menuButton?.setAttribute('aria-expanded', 'false');
        });
    });

    document.querySelectorAll('[data-billing]').forEach((button) => {
        button.addEventListener('click', () => {
            const period = button.dataset.billing;
            document.querySelectorAll('[data-billing]').forEach((item) => item.classList.toggle('active', item === button));
            document.querySelectorAll('[data-price]').forEach((price) => { price.textContent = price.dataset[period]; });
            document.querySelectorAll('[data-billing-note]').forEach((note) => { note.textContent = period === 'yearly' ? 'Billed annually' : 'Billed monthly'; });
        });
    });

    document.querySelector('[data-sidebar-toggle]')?.addEventListener('click', () => {
        document.querySelector('[data-dashboard-sidebar]')?.classList.toggle('show');
    });
});
