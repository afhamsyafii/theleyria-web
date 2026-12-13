import { expect, test } from "@playwright/test";

const email = "theleyria@gmail.com";
const phone = "+60 13-417 9637";

for (const path of ["/", "/about", "/contact"]) {
    test(`the footer displays the approved contact links on ${path}`, async ({
        page,
    }) => {
        await page.goto(path);
        const footer = page.getByRole("contentinfo");
        await expect(footer).toContainText("Kluang, Johor, Malaysia");
        await expect(footer).toContainText("Malaysia and Singapore");
        await expect(footer.getByRole("link", { name: email })).toHaveAttribute(
            "href",
            `mailto:${email}`,
        );
        await expect(footer.getByRole("link", { name: phone })).toHaveAttribute(
            "href",
            "tel:+60134179637",
        );
        for (const [name, url] of [
            ["Instagram", "https://www.instagram.com/theleyria/"],
            ["Facebook", "https://www.facebook.com/theleyria/"],
        ]) {
            const link = footer.getByRole("link", { name });
            await expect(link).toHaveAttribute("href", url);
            await expect(link).toHaveAttribute("rel", "noopener noreferrer");
            await link.focus();
            await expect(link).toBeFocused();
        }
    });
}

test("the Contact page exposes approved details without opening live handoff or indexing", async ({
    page,
}) => {
    const response = await page.goto("/contact");
    const main = page.getByRole("main");
    await expect(main.getByRole("link", { name: email })).toHaveAttribute(
        "href",
        `mailto:${email}`,
    );
    await expect(main.getByRole("link", { name: phone })).toHaveAttribute(
        "href",
        "tel:+60134179637",
    );
    await expect(main.getByRole("link", { name: "Instagram" })).toHaveAttribute(
        "href",
        "https://www.instagram.com/theleyria/",
    );
    await expect(main.getByRole("link", { name: "Facebook" })).toHaveAttribute(
        "href",
        "https://www.facebook.com/theleyria/",
    );
    await expect(main).toContainText("Available for enquiries daily");
    await expect(main).not.toContainText(
        /TikTok|Studio address|Registration number|Opening hours|24 hours/i,
    );
    await expect(
        page.locator('a[href*="wa.me"], a[href*="whatsapp.com"]'),
    ).toHaveCount(0);
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
        "content",
        "noindex, nofollow",
    );
    await expect(page.locator('link[rel="canonical"]')).toHaveCount(0);
    expect(await response?.text()).not.toMatch(
        /12025550123|phase-\d+-fixture|theleyria\.com/i,
    );
    expect((await page.request.get("/sitemap.xml")).status()).toBe(404);
});

test("the homepage headline remains and the studio description is consistent", async ({
    page,
}) => {
    await page.goto("/");
    await expect(page.getByRole("heading", { level: 1 })).toHaveText(
        "The moments between the moments you planned.",
    );
    const description =
        "Based in Kluang, Johor, TheLeyria is a wedding photography and cinematic filmmaking studio capturing meaningful celebrations across Malaysia and Singapore.";
    await expect(page.getByRole("main")).toContainText(description);
    await page.goto("/about");
    await expect(page.getByRole("main")).toContainText(description);
    await expect(page.getByRole("main")).toContainText(
        "Combining documentary storytelling with an editorial sensibility",
    );
});
