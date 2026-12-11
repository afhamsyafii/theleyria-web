export function setupGalleries() {
    for (const gallery of document.querySelectorAll("[data-gallery]")) {
        const dialog = gallery.querySelector<HTMLDialogElement>(
            "[data-gallery-dialog]",
        );
        if (!dialog || typeof dialog.showModal !== "function") continue;
        const buttons = Array.from(
            gallery.querySelectorAll<HTMLButtonElement>("[data-gallery-open]"),
        );
        const photos = buttons.map((button) => button.closest("figure")!);
        const large = dialog.querySelector("[data-gallery-large]")!;
        const caption = dialog.querySelector("[data-gallery-caption]")!;
        const status = dialog.querySelector("[data-gallery-status]")!;
        const position = dialog.querySelector("[data-gallery-position]")!;
        let index = 0;
        let opener: HTMLButtonElement | undefined;

        function show(next: number) {
            index = (next + photos.length) % photos.length;
            const source = photos[index].querySelector("img")!;
            const image = new Image();
            image.className = "lightbox-image";
            image.alt = source.alt;
            image.decoding = "async";
            image.width = Number(source.getAttribute("width"));
            image.height = Number(source.getAttribute("height"));
            image.sizes = "(min-width: 1260px) 1160px, 90vw";
            image.addEventListener("load", () => {
                if (image.parentElement === large) status.textContent = "";
            });
            image.addEventListener("error", () => {
                if (image.parentElement === large) {
                    status.textContent = "This photo could not be loaded.";
                    image.remove();
                }
            });
            status.textContent = "Loading photo…";
            position.textContent = `Photo ${index + 1} of ${photos.length}`;
            caption.textContent =
                photos[index]
                    .querySelector("figcaption")
                    ?.textContent?.trim() ?? "";
            large.replaceChildren(image);
            image.srcset = source.srcset;
            image.src = source.src;
        }

        for (const [photoIndex, button] of buttons.entries()) {
            button.addEventListener("click", () => {
                opener = button;
                show(photoIndex);
                dialog.showModal();
            });
            button.hidden = false;
        }
        dialog
            .querySelector("[data-gallery-close]")
            ?.addEventListener("click", () => dialog.close());
        dialog
            .querySelector("[data-gallery-previous]")
            ?.addEventListener("click", () => show(index - 1));
        dialog
            .querySelector("[data-gallery-next]")
            ?.addEventListener("click", () => show(index + 1));
        dialog.addEventListener("keydown", (event) => {
            if (
                photos.length < 2 ||
                !["ArrowLeft", "ArrowRight"].includes(event.key)
            )
                return;
            event.preventDefault();
            show(index + (event.key === "ArrowLeft" ? -1 : 1));
        });
        dialog.addEventListener("close", () => {
            large.replaceChildren();
            opener?.focus({ preventScroll: true });
        });
    }
}
