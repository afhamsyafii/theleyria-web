export function setupHeader() {
    const header = document.querySelector<HTMLElement>("[data-site-header]");
    const openButton =
        header?.querySelector<HTMLButtonElement>("[data-menu-open]");
    const menu = header?.querySelector<HTMLDialogElement>("dialog");

    if (!header || !openButton || !menu) return;

    const desktop = window.matchMedia("(min-width: 64rem)");
    const updateScroll = () =>
        header.toggleAttribute("data-scrolled", window.scrollY > 24);

    openButton.hidden = false;
    openButton.addEventListener("click", () => {
        menu.showModal();
        openButton.setAttribute("aria-expanded", "true");
    });
    menu.addEventListener("close", () => {
        openButton.setAttribute("aria-expanded", "false");
        if (!desktop.matches) openButton.focus();
    });
    menu.addEventListener("click", (event) => {
        if (event.target === menu) {
            const rect = menu.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right)
                menu.close();
        }
        if (event.target instanceof Element && event.target.closest("a[href]"))
            menu.close();
    });
    desktop.addEventListener("change", () => {
        if (desktop.matches && menu.open) {
            menu.close();
            header
                .querySelector<HTMLAnchorElement>(".header-row .brand-link")
                ?.focus();
        }
    });

    updateScroll();
    window.addEventListener("scroll", updateScroll, { passive: true });
}
