export function setupCatalogue() {
    const root = document.querySelector("[data-catalogue]");
    if (!root) return;

    const items = Array.from(
        root.querySelectorAll<HTMLElement>("[data-catalogue-item]"),
    );
    const filters = Array.from(
        root.querySelectorAll<HTMLAnchorElement>("[data-category]"),
    );
    const form = root.querySelector<HTMLFormElement>("form");
    const field = form?.querySelector<HTMLInputElement>("input[type=search]");
    const noResults = root.querySelector<HTMLElement>("[data-no-results]");
    const key = field?.name ?? "q";

    function apply() {
        const params = new URLSearchParams(window.location.search);
        const category = params.get("category") ?? "";
        const search = (params.get(key) ?? "").slice(0, 200);
        if (field) field.value = search;

        for (const filter of filters) {
            if (filter.dataset.category === category)
                filter.setAttribute("aria-current", "page");
            else filter.removeAttribute("aria-current");
            const href = new URL(filter.href);
            if (search) href.searchParams.set(key, search);
            else href.searchParams.delete(key);
            filter.href = href.pathname + href.search;
        }
        let visible = 0;
        for (const item of items) {
            item.hidden = Boolean(
                (category && item.dataset.itemCategory !== category) ||
                (search.trim() &&
                    !item.dataset.itemSearch
                        ?.toLowerCase()
                        .includes(search.trim().toLowerCase())),
            );
            if (!item.hidden) visible++;
        }
        if (noResults) noResults.hidden = visible !== 0;
    }

    form?.addEventListener("submit", (event) => {
        event.preventDefault();
        const url = new URL(window.location.href);
        url.searchParams.delete("page");
        if (field?.value.trim()) url.searchParams.set(key, field.value.trim());
        else url.searchParams.delete(key);
        history.pushState(null, "", url);
        apply();
    });
    window.addEventListener("popstate", apply);
    apply();
}
