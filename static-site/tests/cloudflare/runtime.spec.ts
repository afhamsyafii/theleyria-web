import { expect, test } from "@playwright/test";
import { readFile, readdir } from "node:fs/promises";

const fixture = "http://127.0.0.1:8788";
const packageSlug = "wedding-photography-two-events-premium";
const context = `package=${packageSlug}`;
const expectedSecurity = {
    "content-security-policy": "frame-ancestors 'none'",
    "x-content-type-options": "nosniff",
    "referrer-policy": "strict-origin-when-cross-origin",
    "permissions-policy":
        "camera=(), microphone=(), geolocation=(), payment=(), clipboard-write=(self)",
};

test("every ordinary page resolves with headers and preview indexing safeguards", async ({
    request,
}) => {
    const files = await readdir("dist", { recursive: true });
    const pages = files
        .filter((file) => file.endsWith("index.html"))
        .map((file) => file.replace(/(?:^|\/)index\.html$/, ""));
    const catalogue = JSON.parse(
        await readFile("src/data/public-content.json", "utf8"),
    );
    expect(
        catalogue.entries.filter(
            (entry: { collection: string }) => entry.collection === "services",
        ),
    ).toHaveLength(4);
    expect(pages).toHaveLength(28);
    for (const path of pages) {
        const response = await request.get(`/${path}`, { maxRedirects: 0 });
        expect(response.status(), path).toBe(200);
        expect(response.headers()).toMatchObject(expectedSecurity);
        expect(response.headers()["content-type"]).toMatch(/^text\/html/);
        expect(response.headers()["cache-control"]).toContain(
            "must-revalidate",
        );
        const body = await response.text();
        expect(body).toContain('name="robots" content="noindex, nofollow"');
        expect(body).not.toMatch(
            /phase-\d+-fixture|12025550123|rel="canonical"/i,
        );
    }
});

test("slashless routing preserves enquiries and missing paths return the branded 404", async ({
    request,
}) => {
    for (const [path, target] of [
        ["/about/", "/about"],
        ["/about.html", "/about"],
        ["/about/index.html", "/about"],
        ["/index.html", "/"],
        [`/contact/?${context}`, `/contact?${context}`],
    ]) {
        const redirect = await request.get(path, { maxRedirects: 0 });
        expect(redirect.status(), path).toBe(307);
        expect(redirect.headers().location).toBe(target);
        expect((await request.get(target, { maxRedirects: 0 })).status()).toBe(
            200,
        );
    }
    for (const path of [
        "/unlisted",
        "/admin",
        "/login",
        "/storage/private",
        "/sitemap.xml",
        "/_headers",
        "/_redirects",
        "/phase-06-fixture-former-package",
    ]) {
        const response = await request.get(path, { maxRedirects: 0 });
        expect(response.status(), path).toBe(404);
        expect(response.headers()).toMatchObject(expectedSecurity);
        expect(await response.text()).toContain("Page not found");
    }
    const robots = await request.get("/robots.txt");
    expect(robots.headers()["content-type"]).toMatch(/^text\/plain/);
    expect(await robots.text()).toBe("User-agent: *\nDisallow: /\n");
});

test("fingerprinted styles, scripts, fonts and pictures are immutable and honour ETags", async ({
    request,
}) => {
    const assets = await readdir("dist/_astro");
    for (const [extension, type] of [
        [".css", /text\/css/],
        [".js", /(?:text|application)\/javascript/],
        [".woff2", /font\/woff2|application\/font-woff/],
        [".webp", /image\/webp/],
    ] as const) {
        const asset = assets.find((file) => file.endsWith(extension));
        expect(asset).toBeTruthy();
        const url = `/_astro/${asset}`;
        const response = await request.get(url);
        expect(response.status()).toBe(200);
        expect(response.headers()["content-type"]).toMatch(type);
        expect(response.headers()["cache-control"]).toBe(
            "public, max-age=31536000, immutable",
        );
        expect(response.headers()).toMatchObject(expectedSecurity);
        const etag = response.headers().etag;
        expect(etag).toBeTruthy();
        expect(
            (
                await request.get(url, { headers: { "If-None-Match": etag } })
            ).status(),
        ).toBe(304);
    }
    const icon = await request.get("/favicon.png");
    expect(icon.headers()["cache-control"]).toContain("must-revalidate");
});

test("ordinary Chromium journey keeps CSP, package context, local copy and unavailable WhatsApp", async ({
    page,
    context: browserContext,
}) => {
    const external: string[] = [];
    page.on("request", (request) => {
        if (!request.url().startsWith("http://127.0.0.1:8787/"))
            external.push(request.url());
    });
    await browserContext.addInitScript(() => {
        const violations: string[] = [];
        Object.assign(window, { cspViolations: violations });
        document.addEventListener("securitypolicyviolation", (event) =>
            violations.push(event.violatedDirective),
        );
        Object.defineProperty(navigator, "clipboard", {
            value: {
                writeText: async (value: string) => {
                    Object.assign(window, { copiedMessage: value });
                },
            },
        });
    });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto("/");
    await page.getByRole("button", { name: "Open main menu" }).click();
    await page
        .getByRole("dialog", { name: "Main menu" })
        .getByRole("link", { name: "Services" })
        .click();
    await expect(page).toHaveURL(/\/services$/);
    await page.goto("/packages?category=wedding-photography");
    await expect(page.locator("[data-catalogue-item]:visible")).toHaveCount(6);
    await page.goto(`/packages/${packageSlug}`);
    await page
        .getByRole("link", { name: "Enquire about this package" })
        .click();
    await expect(page).toHaveURL(new RegExp(`/contact\\?${context}$`));
    await expect(page.locator("[data-selection-price]")).toHaveText(
        "From MYR 1,700.00",
    );
    await page.getByLabel("Your name").fill("Fixture customer");
    await page.getByLabel("Event location").fill("Kluang");
    await page.getByRole("button", { name: "Review enquiry message" }).click();
    await page.getByRole("button", { name: "Copy message" }).click();
    await expect(page.getByText("Message copied.")).toBeVisible();
    expect(
        await page.evaluate(() => Reflect.get(window, "copiedMessage")),
    ).toContain("Name: Fixture customer");
    expect(
        await page.evaluate(() => Reflect.get(window, "cspViolations")),
    ).toEqual([]);
    await expect(
        page.getByRole("button", { name: "Continue to WhatsApp" }),
    ).toHaveCount(0);
    expect(external).toEqual([]);
});

test("fixture aliases are local and serve a 301 with enquiry context", async ({
    request,
    page,
}) => {
    const old = `${fixture}/phase-06-fixture-former-package?ref=local`;
    const alias = await request.get(old, { maxRedirects: 0 });
    expect(alias.status()).toBe(301);
    const target = new URL(alias.headers().location, old);
    expect(target.origin).toBe(fixture);
    expect(target.pathname).toBe("/packages/phase-02-fixture-packages");
    expect(target.search).toBe("?ref=local");
    await page.goto(old);
    await expect(page.getByRole("heading", { level: 1 })).toHaveText(
        "Phase 02 Fixture Packages",
    );
    await page.goto(`${fixture}/portfolio/phase-02-fixture-portfolio`);
    await page
        .getByRole("button", { name: "Enlarge photo 1", exact: true })
        .first()
        .click();
    await expect(
        page.getByRole("dialog", { name: "Photo viewer" }),
    ).toBeVisible();
});

test("ordinary core content stays usable without JavaScript", async ({
    browser,
    baseURL,
}) => {
    const context = await browser.newContext({ javaScriptEnabled: false });
    try {
        const page = await context.newPage();
        await page.goto(`${baseURL}/packages/${packageSlug}`);
        await expect(
            page.getByText("From MYR 1,700.00", { exact: true }),
        ).toBeVisible();
        await page
            .getByRole("link", { name: "Enquire about this package" })
            .click();
        await expect(page.getByLabel("Your name")).toBeDisabled();
        await expect(page.getByText(/Turn on JavaScript/)).toBeVisible();
    } finally {
        await context.close();
    }
});
