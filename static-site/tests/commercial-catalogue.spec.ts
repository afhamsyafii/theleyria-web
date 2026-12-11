import { expect, test } from "@playwright/test";
import { readFile } from "node:fs/promises";
import type { Catalogue, Entry } from "../src/content-model/schema";

const catalogue = JSON.parse(
    await readFile("src/data/public-content.json", "utf8"),
) as Catalogue;
const candidate = JSON.parse(
    await readFile(
        "../docs/content-templates/candidate-catalogue.json",
        "utf8",
    ),
) as {
    services: { id: string; slug: string; title: string; order: number }[];
    packages: {
        id: string;
        slug: string;
        title: string;
        service: string;
        tier: string | null;
        eventCoverage: string;
        proposedAmount: string;
        order: number;
    }[];
};
const services = catalogue.entries.filter(
    (entry) => entry.collection === "services",
);
const packages = catalogue.entries.filter(
    (entry) => entry.collection === "packages",
);
const details = [...services, ...packages];
const route = (item: Entry) => `/${item.collection}/${item.slug}`;
const quote = "Final quotations are subject to confirmed event requirements.";
const coverage = {
    "one-event": "Akad Nikah or Reception",
    "two-events": "Akad Nikah and Reception",
    engagement: "Engagement",
} as const;
const displayAmount = (amount: string) =>
    `From MYR ${amount.replace(/\B(?=(\d{3})+\.)/g, ",")}`;

test("ordinary records match the owner-confirmed catalogue amounts and order", () => {
    expect(
        services.map(({ id, slug, title, order }) => ({
            id,
            slug,
            title,
            order,
        })),
    ).toEqual(
        candidate.services.map(({ id, slug, title, order }) => ({
            id,
            slug,
            title,
            order,
        })),
    );
    expect(
        packages.map((item) => ({
            id: item.id,
            slug: item.slug,
            title: item.title,
            service: item.service,
            tier: item.tier ?? null,
            eventCoverage: item.eventCoverage,
            proposedAmount: item.price?.amount,
            order: item.order,
        })),
    ).toEqual(
        candidate.packages.map(
            ({
                id,
                slug,
                title,
                service,
                tier,
                eventCoverage,
                proposedAmount,
                order,
            }) => ({
                id,
                slug,
                title,
                service,
                tier,
                eventCoverage,
                proposedAmount,
                order,
            }),
        ),
    );
    for (const item of packages) {
        expect(item.price).toMatchObject({ currency: "MYR", mode: "starting" });
        expect(item.quotation ?? false).toBe(false);
    }
    for (const item of details) expect(item.approval).toBe("public");
});

test("all generated commercial pages show approved facts and preserve enquiry gates", async ({
    page,
}) => {
    await page.setViewportSize({ width: 375, height: 850 });
    for (const item of details) {
        expect((await page.goto(route(item)))?.status(), item.slug).toBe(200);
        await expect(page.getByRole("heading", { level: 1 })).toHaveText(
            item.title,
        );
        await expect(page.locator('meta[name="robots"]')).toHaveAttribute(
            "content",
            "noindex, nofollow",
        );
        expect(
            await page.evaluate(() => document.documentElement.scrollWidth),
            item.slug,
        ).toBeLessThanOrEqual(375);
        if (
            item.collection === "packages" &&
            item.price &&
            item.eventCoverage
        ) {
            const service = services.find(
                (record) => record.slug === item.service,
            );
            await expect(
                page
                    .locator("main")
                    .getByText(displayAmount(item.price.amount), {
                        exact: true,
                    }),
            ).toBeVisible();
            await expect(
                page
                    .locator("main dd")
                    .filter({ hasText: coverage[item.eventCoverage] }),
            ).toHaveCount(1);
            await expect(page.getByText(quote, { exact: true })).toBeVisible();
            await expect(
                page
                    .locator("main")
                    .getByRole("link", { name: service?.title, exact: true }),
            ).toHaveAttribute("href", service ? route(service) : "");
            await expect(
                page.getByRole("link", { name: "Enquire about this package" }),
            ).toHaveAttribute("href", `/contact?package=${item.slug}`);
        } else {
            const associated = packages.filter(
                (record) => record.service === item.slug,
            );
            const section = page
                .getByRole("heading", {
                    name: `Packages for ${item.title}`,
                    exact: true,
                })
                .locator("..");
            await expect(section.getByRole("article")).toHaveCount(
                associated.length,
            );
            for (const item of associated) {
                await expect(
                    section.locator(`a[href="${route(item)}"]`),
                ).toHaveCount(1);
            }
        }
        await expect(
            page.locator("main script[type='application/ld+json']"),
        ).toHaveCount(0);
    }
});

test("approved lists and comparisons are ordered and show starting prices", async ({
    page,
}) => {
    for (const [path, records] of [
        ["/services", services],
        ["/packages", packages],
    ] as const) {
        await page.goto(path);
        const cards = page.locator("[data-catalogue-item] article");
        await expect(cards).toHaveCount(records.length);
        expect(
            await cards.getByRole("heading", { level: 3 }).allTextContents(),
        ).toEqual(records.map((entry) => entry.title));
    }
    const comparison = page.getByRole("region", {
        name: "Room for what matters.",
    });
    await expect(comparison.getByRole("article")).toHaveCount(12);
    for (const item of packages.filter(
        (item) => item.eventCoverage !== "engagement",
    )) {
        const match = comparison.locator("article").filter({
            has: page.getByRole("heading", {
                name: item.title,
                exact: true,
            }),
        });
        await expect(
            match.getByText(displayAmount(item.price!.amount), { exact: true }),
        ).toBeVisible();
    }
    await page
        .getByRole("navigation", { name: "Filter by category" })
        .getByRole("link", { name: "Engagement Videography" })
        .click();
    await expect(page).toHaveURL(/category=engagement-videography$/);
    await expect(
        page.locator("[data-catalogue-item]:visible article"),
    ).toHaveCount(1);
    await expect(
        page.locator("[data-catalogue-item]:visible article"),
    ).toContainText("From MYR 1,200.00");
    await page.goto("/");
    await expect(page.getByText(quote, { exact: true })).toBeVisible();
    await expect(
        page.getByText("Every package includes", { exact: false }),
    ).toHaveCount(0);
});

test("representative new detail pages fit all nine widths", async ({
    page,
}) => {
    const paths = [
        "/services/wedding-photography",
        "/packages/wedding-photography-one-event-basic",
        "/packages/wedding-videography-two-events-exclusive",
        "/packages/engagement-videography",
    ];
    for (const width of [320, 375, 390, 430, 768, 1024, 1280, 1440, 1920]) {
        await page.setViewportSize({ width, height: 900 });
        for (const path of paths) {
            await page.goto(path);
            expect(
                await page.evaluate(() => document.documentElement.scrollWidth),
                `${width}: ${path}`,
            ).toBeLessThanOrEqual(width);
            await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
        }
    }
});
