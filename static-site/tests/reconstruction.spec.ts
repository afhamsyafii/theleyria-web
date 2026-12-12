import { expect, test } from "@playwright/test";
import { readFile, readdir } from "node:fs/promises";
import { join } from "node:path";

const fixtureURL = "http://127.0.0.1:4324";
const publicRoutes = [
    "/",
    "/about",
    "/experience",
    "/portfolio",
    "/stories",
    "/services",
    "/packages",
    "/journal",
    "/faq",
    "/contact",
];
const detailKinds = ["portfolio", "stories", "services", "packages", "journal"];
const policies = ["privacy-policy", "terms-and-conditions", "cookie-policy"];
const viewports = [
    [320, 740],
    [375, 850],
    [390, 844],
    [430, 932],
    [768, 1024],
    [1024, 768],
    [1280, 800],
    [1440, 1000],
    [1920, 1080],
];

for (const [width, height] of viewports) {
    test(`all public pages fit at ${width} × ${height}`, async ({
        page,
        baseURL,
    }) => {
        const consoleErrors: string[] = [];
        const externalRequests: string[] = [];
        page.on("pageerror", (error) => consoleErrors.push(error.message));
        page.on("console", (message) => {
            if (message.type() === "error") consoleErrors.push(message.text());
        });
        page.on("request", (request) => {
            if (new URL(request.url()).origin !== baseURL)
                externalRequests.push(request.url());
        });
        await page.setViewportSize({ width, height });
        for (const path of publicRoutes) {
            const response = await page.goto(path);
            expect(response?.status(), path).toBe(200);
            await expect(
                page.getByRole("heading", { level: 1 }),
                path,
            ).toHaveCount(1);
            await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
                "content",
                "noindex, nofollow",
            );
            await expect(
                page.locator('meta[name="description"]'),
            ).not.toHaveAttribute("content", "");
            await expect(page.locator('link[rel="canonical"]')).toHaveCount(0);
            expect(
                await page.evaluate(() => document.documentElement.scrollWidth),
                path,
            ).toBeLessThanOrEqual(width);
            const hero = page.locator("main img").first();
            await expect
                .poll(() =>
                    hero.evaluate(
                        (img: HTMLImageElement) =>
                            img.complete && img.naturalWidth > 0,
                    ),
                )
                .toBe(true);
            const header = page.getByRole("navigation", { name: "Global" });
            const control =
                width >= 1024
                    ? header.getByRole("link", { name: "Contact" })
                    : header.getByRole("button", { name: "Open main menu" });
            await expect(control).toBeVisible();
            const bounds = await control.boundingBox();
            expect(bounds!.x).toBeGreaterThanOrEqual(0);
            expect(bounds!.x + bounds!.width).toBeLessThanOrEqual(width);
        }
        expect(consoleErrors).toEqual([]);
        expect(externalRequests).toEqual([]);
    });
}

test("desktop, mobile and footer navigation resolve actual pages", async ({
    page,
}) => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto("/");
    await page
        .getByRole("navigation", { name: "Global" })
        .getByRole("link", { name: "Portfolio" })
        .click();
    await expect(page).toHaveURL(/\/portfolio$/);
    await expect(
        page
            .getByRole("navigation", { name: "Global" })
            .getByRole("link", { name: "Portfolio" }),
    ).toHaveAttribute("aria-current", "page");
    await page.setViewportSize({ width: 375, height: 850 });
    await page.getByRole("button", { name: "Open main menu" }).click();
    await page
        .getByRole("navigation", { name: "Mobile" })
        .getByRole("link", { name: "Packages" })
        .click();
    await expect(page).toHaveURL(/\/packages$/);
    await expect(page.getByRole("dialog")).toBeHidden();
    await page
        .getByRole("navigation", { name: "Footer" })
        .getByRole("link", { name: "Journal" })
        .click();
    await expect(page).toHaveURL(/\/journal$/);
    await page
        .getByRole("navigation", { name: "Global" })
        .getByRole("link", { name: "TheLeyria" })
        .click();
    await expect(page).toHaveURL(/\/$/);
});

test("ordinary contact prepares an enquiry without sending or persisting customer data", async ({
    page,
}) => {
    const requests: string[] = [];
    page.on("request", (request) => {
        if (
            request.method() !== "GET" ||
            request.url().includes("wa.me") ||
            request.url().includes("Synthetic+Customer")
        )
            requests.push(request.url());
    });
    await page.goto("/contact?package_id=42");
    await expect(
        page.getByText(/WhatsApp enquiries are currently unavailable/),
    ).toBeVisible();
    await page.getByLabel("Your name").fill("Synthetic Customer");
    await page.getByLabel("Event location").fill("Synthetic venue");
    await page.getByRole("button", { name: "Review enquiry message" }).click();
    await expect(
        page.getByRole("heading", { name: "Review your message" }),
    ).toBeFocused();
    await expect(page.getByText(/Name: Synthetic Customer/)).toBeVisible();
    await expect(
        page.getByRole("button", { name: "Continue to WhatsApp" }),
    ).toHaveCount(0);
    expect(requests).toEqual([]);
    expect(
        await page.evaluate(() => [
            localStorage.length,
            sessionStorage.length,
            document.cookie,
        ]),
    ).toEqual([0, 0, ""]);
});

test("release routes and files exclude fixtures and return a branded 404", async ({
    page,
    request,
}) => {
    const ordinary = JSON.parse(
        await readFile("src/data/public-content.json", "utf8"),
    ) as {
        policies: { slug: string }[];
    };
    for (const slug of policies) {
        const response = await request.get(`/${slug}`);
        expect(response.status(), slug).toBe(
            ordinary.policies.some((policy) => policy.slug === slug)
                ? 200
                : 404,
        );
    }
    for (const path of [
        ...detailKinds.map((kind) => `/${kind}/phase-02-fixture-${kind}`),
        "/admin",
        "/login",
        "/photographs/1/thumb",
        "/sitemap.xml",
    ])
        expect((await request.get(path)).status(), path).toBe(404);
    const response = await page.goto("/unknown");
    expect(response?.status()).toBe(404);
    await expect(
        page.getByRole("heading", { name: "Page not found" }),
    ).toBeVisible();
    const linkedPaths = new Set<string>();
    for (const path of publicRoutes) {
        await page.goto(path);
        for (const href of await page
            .locator('a[href^="/"]')
            .evaluateAll((anchors) =>
                anchors.map((anchor) => (anchor as HTMLAnchorElement).pathname),
            ))
            linkedPaths.add(href);
    }
    for (const href of linkedPaths) {
        expect((await request.get(href)).status(), href).toBe(200);
    }
    const files = await readdir("dist", {
        recursive: true,
        withFileTypes: true,
    });
    for (const file of files.filter((entry) => entry.isFile())) {
        const isGeneratedControl =
            file.parentPath === "dist" &&
            ["_headers", "_redirects"].includes(file.name);
        if (!isGeneratedControl)
            expect(file.name).toMatch(/\.(?:html|css|js|png|webp|woff2|txt)$/);
        if (/\.(?:html|js)$/u.test(file.name)) {
            const source = await readFile(
                join(file.parentPath, file.name),
                "utf8",
            );
            expect(source).not.toMatch(
                /phase-02-fixture|Synthetic material|Synthetic policy|owner-reconfirmation-required|proposedAmount|commercial-draft-only|12025550123/iu,
            );
        }
    }
});

for (const kind of detailKinds) {
    test(`isolated ${kind} listing and detail templates`, async ({ page }) => {
        const responses: number[] = [];
        page.on("response", (response) => {
            if (response.request().resourceType() === "image")
                responses.push(response.status());
        });
        for (const width of [375, 768, 1440]) {
            await page.setViewportSize({ width, height: 1000 });
            await page.goto(`${fixtureURL}/${kind}`);
            await page
                .getByRole("link", { name: /Phase 02 Fixture/ })
                .first()
                .click();
            await expect(page.getByRole("heading", { level: 1 })).toContainText(
                "Phase 02 Fixture",
            );
            expect(
                await page.evaluate(() => document.documentElement.scrollWidth),
            ).toBeLessThanOrEqual(width);
            await expect(page.locator(".collection-cover img")).toHaveAttribute(
                "alt",
                /monogram/,
            );
            await expect(
                page.getByRole("heading", {
                    name: "Synthetic editorial section",
                }),
            ).toBeVisible();
            if (kind === "journal")
                await expect(
                    page.getByText(
                        "This isolated sample exercises Markdown rendering",
                        { exact: false },
                    ),
                ).toBeVisible();
            if (kind === "packages") {
                await expect(
                    page.getByText("From MYR 1,200.00", { exact: true }),
                ).toBeVisible();
                await expect(
                    page.getByRole("heading", { name: "Optional additions." }),
                ).toBeVisible();
                await expect(
                    page.getByText("SGD 50.00", { exact: true }),
                ).toBeVisible();
            }
        }
        expect(responses.length).toBeGreaterThan(0);
        expect(
            responses.every((status) => status === 200 || status === 304),
        ).toBe(true);
    });
}

for (const policy of policies) {
    test(`isolated ${policy} template`, async ({ page }) => {
        const response = await page.goto(`${fixtureURL}/${policy}`);
        expect(response?.status()).toBe(200);
        await expect(
            page.getByRole("heading", { name: "Synthetic policy section" }),
        ).toBeVisible();
        await expect(page.getByText(/Effective.*Revision/)).toBeVisible();
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
            "content",
            "noindex, nofollow",
        );
    });
}

test("fixture category and search state, FAQ disclosure, and comparison", async ({
    page,
}) => {
    await page.goto(`${fixtureURL}/journal?category=fixture-category`);
    await expect(
        page.getByRole("link", { name: "Fixture category", exact: true }),
    ).toHaveAttribute("aria-current", "page");
    await expect(
        page.getByRole("heading", {
            name: "Phase 02 Fixture Adjacent Article",
        }),
    ).toBeHidden();
    await page.getByLabel("Search the Journal").fill("does not exist");
    await page.getByRole("button", { name: "Search", exact: true }).click();
    await expect(page).toHaveURL(/search=does\+not\+exist/);
    await expect(page.locator("[data-no-results]")).toHaveText(
        "No published entries match these selections.",
    );
    await page.goBack();
    await expect(
        page.getByRole("heading", { name: "Phase 02 Fixture Journal" }),
    ).toBeVisible();
    await page.goto(`${fixtureURL}/faq`);
    await page
        .getByText("How does the fixture accordion work?", { exact: true })
        .focus();
    await page.keyboard.press("Enter");
    await expect(
        page.getByText("This answer exists only in the isolated test build."),
    ).toBeVisible();
    await page.goto(`${fixtureURL}/journal/phase-02-fixture-adjacent-article`);
    await expect(page.locator("main ol")).toContainText("Test list item");
    await expect(
        page.getByRole("link", { name: "Return to the fixture story" }),
    ).toHaveAttribute("href", "/stories/phase-02-fixture-stories");
    await page.goto(`${fixtureURL}/packages`);
    await expect(
        page.getByRole("heading", { name: "Room for what matters." }),
    ).toBeVisible();
    await expect(page.getByText("By quotation").first()).toBeVisible();
});
