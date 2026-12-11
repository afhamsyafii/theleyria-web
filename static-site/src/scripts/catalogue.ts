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
    const results = root.querySelector<HTMLElement>("[data-result-count]");
    const clear = root.querySelector<HTMLButtonElement>("[data-clear-search]");
    const comparison = root.querySelector<HTMLElement>("[data-compare]");
    const groups = Array.from(
        comparison?.querySelectorAll<HTMLElement>("[data-compare-group]") ?? [],
    );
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
        if (results) {
            results.hidden = !items.length;
            results.textContent =
                visible === 1 ? "1 result" : `${visible} results`;
        }
        if (clear) clear.hidden = !category && !search;
        for (const group of groups) {
            group.hidden =
                !!category &&
                !group.dataset.compareGroup?.split(" ").includes(category);
        }
        if (comparison)
            comparison.hidden = groups.every((group) => group.hidden);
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
    for (const filter of filters) {
        filter.addEventListener("click", (event) => {
            if (
                event.button ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            )
                return;
            event.preventDefault();
            if (filter.href !== location.href)
                history.pushState(null, "", filter.href);
            apply();
        });
    }
    clear?.addEventListener("click", () => {
        history.pushState(null, "", location.pathname);
        apply();
        (field ?? filters[0])?.focus();
    });
    window.addEventListener("popstate", apply);
    apply();
}
