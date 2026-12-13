import { expect, test } from "@playwright/test";

for (const viewport of [
    { width: 1440, height: 1000 },
    { width: 768, height: 1024 },
    { width: 375, height: 850 },
]) {
    test(`renders the static shell at ${viewport.width}px`, async ({
        page,
        baseURL,
    }) => {
        const origin = new URL(baseURL ?? "http://127.0.0.1:4321").origin;
        const externalRequests: string[] = [];
        const errors: string[] = [];
        page.on("request", (request) => {
            if (new URL(request.url()).origin !== origin)
                externalRequests.push(request.url());
        });
        page.on("pageerror", (error) => errors.push(error.message));
        await page.setViewportSize(viewport);
        const response = await page.goto("/");
        expect(response?.status()).toBe(200);
        await expect(page).toHaveTitle(
            "TheLeyria | Wedding Photography & Films",
        );
        await expect(page.getByRole("heading", { level: 1 })).toHaveText(/.+/);
        await expect(page.getByRole("contentinfo")).toContainText(
            "Timeless moments. Honest emotions. Beautifully remembered.",
        );
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
            "content",
            "noindex, nofollow",
        );
        await expect(page.locator('link[rel="canonical"]')).toHaveCount(0);
        const logo = page.locator(".header-row img:visible");
        await expect(logo).toHaveAttribute("srcset", /32w.*64w.*96w/);
        expect(
            await logo.evaluate(
                (image: HTMLImageElement) =>
                    image.complete && image.naturalWidth > 0,
            ),
        ).toBe(true);
        const styles = await page.evaluate(async () => {
            const faces = await document.fonts.ready;
            const swatch = document.createElement("span");
            swatch.style.color = "oklch(0.982 0.006 85)";
            document.body.append(swatch);
            const legacyIvory = getComputedStyle(swatch).color;
            swatch.remove();
            return {
                legacyIvory,
                body: getComputedStyle(document.body).fontFamily,
                title: getComputedStyle(document.querySelector("h1")!)
                    .fontFamily,
                ivory: getComputedStyle(document.body).backgroundColor,
                loadedFonts: [...faces]
                    .filter((face) => face.status === "loaded")
                    .map((face) => face.family),
                overflow: document.documentElement.scrollWidth > innerWidth,
            };
        });
        expect(styles.body).toContain("Jost Variable");
        expect(styles.title).toContain("Cormorant Garamond Variable");
        expect(styles.loadedFonts.join(" ")).toContain("Jost Variable");
        expect(styles.loadedFonts.join(" ")).toContain(
            "Cormorant Garamond Variable",
        );
        expect(styles.ivory).toBe(styles.legacyIvory);
        expect(styles.overflow).toBe(false);
        expect(externalRequests).toEqual([]);
        expect(errors).toEqual([]);
        const desktop = viewport.width >= 1024;
        const header = page.getByRole("navigation", { name: "Global" });
        await expect(header.getByText("Homepage")).toHaveCount(1);
        if (desktop) await expect(header.getByText("Homepage")).toBeVisible();
        else await expect(header.getByText("Homepage")).toBeHidden();
        const opener = header.getByRole("button", { name: "Open main menu" });
        if (desktop) await expect(opener).toBeHidden();
        else await expect(opener).toBeVisible();
        await page.keyboard.press("Tab");
        await expect(
            page.getByRole("link", { name: "Skip to content" }),
        ).toBeFocused();
        await page.keyboard.press("Enter");
        await expect(page.getByRole("main")).toBeFocused();
    });
}

test("mobile navigation opens, closes and restores focus", async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 850 });
    await page.goto("/");
    const opener = page.getByRole("button", { name: "Open main menu" });
    const menu = page.getByRole("dialog", { name: "Main menu" });
    await opener.focus();
    await page.keyboard.press("Enter");
    await expect(menu).toBeVisible();
    await expect(opener).toHaveAttribute("aria-expanded", "true");
    const closer = menu.getByRole("button", { name: "Close menu" });
    await expect(closer).toBeFocused();
    await expect(menu.getByRole("link", { name: "Portfolio" })).toHaveAttribute(
        "href",
        "/portfolio",
    );
    await page.keyboard.press("Escape");
    await expect(menu).toBeHidden();
    await expect(opener).toBeFocused();

    await opener.click();
    await closer.click();
    await expect(menu).toBeHidden();
    await expect(opener).toHaveAttribute("aria-expanded", "false");

    await opener.click();
    await page.setViewportSize({ width: 1440, height: 1000 });
    await expect(menu).toBeHidden();
    await expect(
        page
            .getByRole("navigation", { name: "Global" })
            .getByRole("link", { name: "TheLeyria" }),
    ).toBeFocused();
});

test("serves a non-indexable static preview with reduced motion support", async ({
    page,
    request,
}) => {
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto("/");
    await expect(page.locator("h1")).toHaveCSS("animation-name", "none");
    await expect(page.locator("html")).toHaveCSS("scroll-behavior", "auto");
    expect((await request.get("/not-converted")).status()).toBe(404);
    expect(await (await request.get("/robots.txt")).text()).toContain(
        "Disallow: /",
    );
});

test("shows core content with JavaScript disabled", async ({
    browser,
    baseURL,
}) => {
    const context = await browser.newContext({
        javaScriptEnabled: false,
        baseURL,
    });
    try {
        const page = await context.newPage();
        await page.goto("/");
        await expect(page.getByRole("heading", { level: 1 })).toHaveText(/.+/);
        await expect(
            page.locator("main a[href='/portfolio']").first(),
        ).toBeVisible();
        await expect(page.locator("main img").first()).toBeVisible();
    } finally {
        await context.close();
    }
});
