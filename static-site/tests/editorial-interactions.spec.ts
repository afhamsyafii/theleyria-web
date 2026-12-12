import { expect, test } from "@playwright/test";

const fixtureURL = "http://127.0.0.1:4324";

test("portfolio category state is linkable, accessible and supports history and reset", async ({
    page,
}) => {
    await page.goto(`${fixtureURL}/portfolio?category=missing`);
    await expect(page.locator("[data-result-count]")).toHaveText("0 results");
    await expect(page.locator("[data-no-results]")).toBeVisible();
    await page.getByRole("button", { name: "Clear filters" }).click();
    await expect(page).toHaveURL(`${fixtureURL}/portfolio`);
    await expect(page.locator("[data-result-count]")).toHaveText("1 result");
    const category = page.locator('[data-category="fixture-category"]');
    await category.click();
    await expect(category).toHaveAttribute("aria-current", "page");
    await expect(page).toHaveURL(/category=fixture-category/);
    await page.goBack();
    await expect(
        page.getByRole("link", { name: "All collections", exact: true }),
    ).toHaveAttribute("aria-current", "page");
    await page.goForward();
    await expect(category).toHaveAttribute("aria-current", "page");
});

test("FAQ search and category combinations announce results and restore query state", async ({
    page,
}) => {
    await page.goto(`${fixtureURL}/faq?category=fixture-category&q=accordion`);
    await expect(page.getByLabel("Find an answer")).toHaveValue("accordion");
    await expect(page.locator("[data-result-count]")).toHaveText("1 result");
    await page.getByLabel("Find an answer").fill("no such answer");
    await page.getByRole("button", { name: "Search questions" }).click();
    await expect(page.locator("[data-no-results]")).toHaveText(
        "No matching questions.",
    );
    await expect(page.locator("[data-result-count]")).toHaveText("0 results");
    await page
        .getByRole("button", { name: "Clear filters and search" })
        .click();
    await expect(page.getByLabel("Find an answer")).toBeFocused();
    await expect(page.getByLabel("Find an answer")).toHaveValue("");
    await page.goBack();
    await expect(page.getByLabel("Find an answer")).toHaveValue(
        "no such answer",
    );
});

test("reduced-motion gallery retains aspect, caption, focuses the dialog and restores the opener", async ({
    page,
}) => {
    await page.emulateMedia({ reducedMotion: "reduce" });
    await page.goto(`${fixtureURL}/portfolio/phase-02-fixture-portfolio`);
    const gallery = page.locator("[data-gallery]").filter({
        has: page.getByText("Synthetic gallery caption", { exact: true }),
    });
    const opener = gallery.getByRole("button", {
        name: "Enlarge photo 1",
        exact: true,
    });
    await opener.focus();
    await page.keyboard.press("Enter");
    const dialog = page.getByRole("dialog", { name: "Photo viewer" });
    await expect(dialog).toBeVisible();
    await expect(dialog.getByRole("button", { name: "Close" })).toBeFocused();
    await page.keyboard.press("ArrowRight");
    await expect(dialog.getByText("Photo 2 of 2")).toBeVisible();
    await expect(dialog.getByText("Synthetic gallery caption")).toBeVisible();
    await expect
        .poll(() =>
            dialog
                .locator("img")
                .evaluate((image: HTMLImageElement) => image.naturalWidth),
        )
        .toBeGreaterThan(0);
    await page.keyboard.press("ArrowLeft");
    await expect(dialog.getByText("Photo 1 of 2")).toBeVisible();
    await page.keyboard.press("Escape");
    await expect(dialog).toBeHidden();
    await expect(opener).toBeFocused();
});

test("story film stays external and gallery controls work by touch", async ({
    browser,
}) => {
    const context = await browser.newContext({
        viewport: { width: 390, height: 844 },
        isMobile: true,
        hasTouch: true,
    });
    try {
        const external: string[] = [];
        await context.route("**/*", async (route) => {
            if (!route.request().url().startsWith(fixtureURL)) {
                external.push(route.request().url());
                await route.abort();
            } else await route.continue();
        });
        const page = await context.newPage();
        await page.goto(`${fixtureURL}/stories/phase-02-fixture-stories`);
        await expect(
            page.getByRole("link", {
                name: /Watch Synthetic film link on Vimeo/,
            }),
        ).toHaveAttribute("href", "https://vimeo.com/123456789");
        await page
            .getByRole("button", { name: "Enlarge photo 1", exact: true })
            .first()
            .tap();
        const dialog = page.getByRole("dialog", { name: "Photo viewer" });
        const next = dialog.getByRole("button", { name: "Next" });
        expect((await next.boundingBox())?.height).toBeGreaterThanOrEqual(44);
        await next.tap();
        await expect(dialog.getByText("Photo 2 of 2")).toBeVisible();
        await dialog.getByRole("button", { name: "Close" }).tap();
        await expect(dialog).toBeHidden();
        expect(external).toEqual([]);
    } finally {
        await context.close();
    }
});
