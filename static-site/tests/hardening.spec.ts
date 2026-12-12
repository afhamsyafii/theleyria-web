import { expect, test } from "@playwright/test";
const fixtureURL = "http://127.0.0.1:4324";

test("visible keyboard focus and input boundaries use contrast on light and dark surfaces", async ({
    page,
}) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto("/contact?package=wedding-photography-two-events-premium");
    const field = page.getByLabel("Your name");
    await field.focus();
    await expect(field).toBeFocused();
    await expect(field).toHaveCSS("outline-style", "solid");
    const ratios = await field.evaluate((element) => {
        const canvas = document.createElement("canvas");
        canvas.width = canvas.height = 1;
        const context = canvas.getContext("2d")!;
        const theme = getComputedStyle(document.documentElement);
        const computed = getComputedStyle(element);
        const read = (token: string) => theme.getPropertyValue(token).trim();
        function luminance(color: string) {
            context.clearRect(0, 0, 1, 1);
            context.fillStyle = color;
            context.fillRect(0, 0, 1, 1);
            const data = context.getImageData(0, 0, 1, 1).data;
            const channels = Array.from(data.slice(0, 3), (value) => {
                const normalized = value / 255;
                return normalized <= 0.04045
                    ? normalized / 12.92
                    : ((normalized + 0.055) / 1.055) ** 2.4;
            });
            return (
                0.2126 * channels[0] +
                0.7152 * channels[1] +
                0.0722 * channels[2]
            );
        }
        const contrast = (foreground: string, background: string) => {
            const [a, b] = [luminance(foreground), luminance(background)].sort(
                (x, y) => x - y,
            );
            return (b + 0.05) / (a + 0.05);
        };
        return [
            contrast(computed.outlineColor, read("--ivory")),
            contrast(computed.outlineColor, read("--sand")),
            contrast(read("--focus-light"), read("--ink")),
            contrast(computed.borderColor, read("--ivory")),
            contrast(computed.borderColor, read("--sand")),
        ];
    });
    for (const ratio of ratios) expect(ratio).toBeGreaterThanOrEqual(3);
    await page.setViewportSize({ width: 320, height: 844 });
    await page.evaluate(() => {
        document.documentElement.style.fontSize = "200%";
    });
    expect(
        await page.evaluate(() => document.documentElement.scrollWidth),
    ).toBeLessThanOrEqual(320);
    await page.evaluate(() => {
        document.documentElement.style.fontSize = "";
    });
    await page.keyboard.press("Tab");
    await expect(page.locator("#enquiry-date")).toBeFocused();
    expect(
        await page
            .locator("#enquiry-date")
            .evaluate(
                (el) =>
                    el.getBoundingClientRect().bottom >
                    document.querySelector("header")!.getBoundingClientRect()
                        .bottom,
            ),
    ).toBe(true);
});

test("review, copy fallback, catalogue filtering and gallery work under the static CSP", async ({
    page,
    context,
}) => {
    const external: string[] = [];
    page.on("request", (req) => {
        if (!req.url().startsWith("http://127.0.0.1:"))
            external.push(req.url());
    });
    await context.addInitScript(() => {
        const violations: string[] = [];
        Object.assign(window, { cspViolations: violations });
        document.addEventListener("securitypolicyviolation", (event) =>
            violations.push(event.violatedDirective),
        );
        Object.defineProperty(navigator, "clipboard", {
            value: {
                writeText: async () => {
                    throw new Error("Clipboard test fallback");
                },
            },
        });
    });
    await page.goto("/contact?package=wedding-photography-two-events-premium");
    const policy = await page
        .locator('meta[http-equiv="content-security-policy"]')
        .getAttribute("content");
    expect(policy).toContain("default-src 'none'");
    expect(policy).toMatch(/'sha256-[^']+'/);
    expect(policy).not.toMatch(/unsafe-inline|unsafe-eval/);
    await page.getByLabel("Your name").fill("Fixture");
    await page.getByLabel("Event location").fill("Kluang");
    await page.getByRole("button", { name: "Review enquiry message" }).click();
    await page.getByRole("button", { name: "Copy message" }).click();
    await expect(page.locator("[data-copy-status]")).toContainText(
        "Use your device",
    );
    expect(
        await page.evaluate(() => window.getSelection()?.toString()),
    ).toContain("Name: Fixture");
    await expect(
        page.getByRole("button", { name: "Continue to WhatsApp" }),
    ).toHaveCount(0);
    expect(
        await page.evaluate(() => Reflect.get(window, "cspViolations")),
    ).toEqual([]);
    await page.goto(`${fixtureURL}/portfolio/phase-02-fixture-portfolio`);
    await page
        .getByRole("button", { name: "Enlarge photo 1", exact: true })
        .first()
        .click();
    await expect(page.getByRole("dialog")).toBeVisible();
    await page.keyboard.press("Escape");
    await expect(page.getByRole("dialog")).toHaveCount(0);
    expect(
        await page.evaluate(() => Reflect.get(window, "cspViolations")),
    ).toEqual([]);
    await page.goto("/packages?category=engagement-photography");
    await expect(page.locator("[data-catalogue-item]:visible")).toHaveCount(1);
    expect(
        await page.evaluate(() => Reflect.get(window, "cspViolations")),
    ).toEqual([]);
    expect(external).toEqual([]);
});

test("fixture exact, quotation-only and unpriced packages agree across page and enquiry", async ({
    page,
}) => {
    for (const [slug, label] of [
        ["phase-05-fixture-exact", "SGD 375.00"],
        ["phase-02-fixture-comparison", "By quotation"],
        ["phase-05-fixture-unpriced", ""],
    ]) {
        await page.goto(`${fixtureURL}/packages/${slug}`);
        if (label)
            await expect(page.getByText(label, { exact: true })).toBeVisible();
        await page
            .getByRole("link", { name: "Enquire about this package" })
            .click();
        if (label)
            await expect(page.locator("[data-selection-price]")).toHaveText(
                label,
            );
        else await expect(page.locator("[data-selection-price]")).toBeHidden();
        await page.getByLabel("Your name").fill("Fixture");
        await page.getByLabel("Event location").fill("Kluang");
        await page
            .getByRole("button", { name: "Review enquiry message" })
            .click();
        if (label)
            await expect(page.locator("[data-message]")).toContainText(
                `Price: ${label}`,
            );
        else
            await expect(page.locator("[data-message]")).not.toContainText(
                /price:/i,
            );
    }
});
