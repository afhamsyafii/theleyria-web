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
                page.locator('main dt:text-is("Event") + dd'),
            ).toContainText(coverage[item.eventCoverage]);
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

const brochurePackages = [
    ["wedding-photography-one-event-basic", "1100.00", 4, 10],
    ["wedding-photography-one-event-premium", "1300.00", 6, 50],
    ["wedding-photography-one-event-exclusive", "2000.00", 7, 50],
    ["wedding-photography-two-events-basic", "1500.00", 8, 10],
    ["wedding-photography-two-events-premium", "1700.00", 9, 50],
    ["wedding-photography-two-events-exclusive", "2500.00", 10, 50, true],
    ["engagement-photography", "800.00", 4, null],
    ["wedding-videography-one-event-basic", "1400.00", 4, "2–3", false],
    ["wedding-videography-one-event-premium", "1600.00", 6, "3–5", true],
    ["wedding-videography-one-event-exclusive", "2300.00", 7, "5–7", true],
    ["wedding-videography-two-events-basic", "2000.00", 8, "3–5", false],
    ["wedding-videography-two-events-premium", "2200.00", 9, "4–6", true],
    ["wedding-videography-two-events-exclusive", "2700.00", 10, "5–7", true],
    ["engagement-videography", "1200.00", 4, "2–3", false],
] as const;

test("all fourteen packages match the brochure and owner-approved amendments", () => {
    expect(packages).toHaveLength(brochurePackages.length);
    for (const [
        slug,
        amount,
        hours,
        teaserOrDuration,
        extra,
    ] of brochurePackages) {
        const item = packages.find((entry) => entry.slug === slug);
        expect(item, slug).toBeDefined();
        const photo = typeof teaserOrDuration !== "string";
        const occasion = slug.startsWith("engagement")
            ? "engagement"
            : "wedding";
        const deliverables = photo
            ? [
                  "Edited photographs delivered through Google Photos",
                  ...(teaserOrDuration === null
                      ? []
                      : [
                            `${teaserOrDuration} teaser photographs within one week`,
                        ]),
                  ...(extra
                      ? [
                            "One 10 × 10-inch, 40-page photobook album",
                            "One 16 × 24-inch frame",
                            "Complimentary USB pendrive",
                        ]
                      : []),
              ]
            : [
                  `${teaserOrDuration}-minute highlight film`,
                  ...(extra ? ["Complimentary one-minute teaser video"] : []),
                  "Video delivered through Google Drive",
              ];
        expect(item?.price).toEqual({
            currency: "MYR",
            amount,
            mode: "starting",
        });
        expect(item?.coverage).toBe(`${hours} hours of ${occasion} coverage`);
        expect(item?.staffLevel).toBe("senior");
        expect(item?.photographers).toBe(photo ? 1 : undefined);
        expect(item?.cinematographers).toBe(photo ? undefined : 1);
        expect(item?.groups).toEqual([
            {
                label: "Inclusions",
                items: ["Complimentary outdoor or portrait session"],
            },
            { label: "Deliverables", items: deliverables },
        ]);
    }
    for (const service of services) {
        const minimum = Math.min(
            ...packages
                .filter(({ service: slug }) => slug === service.slug)
                .map(({ price }) => Number(price?.amount)),
        );
        expect(service.price).toEqual({
            currency: "MYR",
            amount: minimum.toFixed(2),
            mode: "starting",
        });
        expect(service.description).toBeTruthy();
        expect(service.seo?.description).toBeTruthy();
    }
});

test("comparison and detail pages agree on the approved Exclusive deliverables", async ({
    page,
}) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto("/packages");
    await page.getByRole("link", { name: "Compare wedding packages" }).click();
    await expect(page).toHaveURL(/#package-comparison$/);
    const comparison = page.getByRole("region", {
        name: "Room for what matters.",
    });
    const card = (slug: string) => {
        const item = packages.find((entry) => entry.slug === slug)!;
        return comparison.getByRole("article").filter({
            has: page.getByRole("heading", { name: item.title, exact: true }),
        });
    };
    const onePremium = card("wedding-photography-one-event-premium");
    await expect(onePremium).toContainText(
        "50 teaser photographs within one week",
    );
    const oneExclusive = card("wedding-photography-one-event-exclusive");
    await expect(oneExclusive).toContainText(
        "50 teaser photographs within one week",
    );
    await expect(oneExclusive).toContainText("7 hours of wedding coverage");
    await expect(oneExclusive).toContainText("1 senior photographer");
    const twoExclusive = card("wedding-photography-two-events-exclusive");
    await expect(twoExclusive).toContainText(
        "10 × 10-inch, 40-page photobook album",
    );
    await expect(twoExclusive).toContainText("16 × 24-inch frame");
    await expect(twoExclusive).toContainText("USB pendrive");
    await expect(twoExclusive).toContainText(
        "50 teaser photographs within one week",
    );
    const oneVideo = card("wedding-videography-one-event-exclusive");
    await expect(oneVideo).toContainText("7 hours of wedding coverage");
    await expect(oneVideo).toContainText("1 senior videographer");
    await expect(oneVideo).toContainText("5–7-minute highlight film");
    await expect(oneVideo).toContainText(
        "Complimentary one-minute teaser video",
    );
    await oneVideo.getByRole("link").first().click();
    await expect(
        page.getByText("7 hours of wedding coverage", { exact: true }),
    ).toHaveCount(1);
    await expect(
        page.getByText("1 senior videographer", { exact: true }),
    ).toHaveCount(1);
    await page
        .getByRole("link", { name: "Enquire about this package" })
        .click();
    await expect(page).toHaveURL(
        /\/contact\?package=wedding-videography-one-event-exclusive$/,
    );
    await expect(page.getByRole("link", { name: /WhatsApp/i })).toHaveCount(0);
    for (const [slug, extras] of [
        ["wedding-photography-one-event-exclusive", []],
        [
            "wedding-photography-two-events-exclusive",
            [
                "One 10 × 10-inch, 40-page photobook album",
                "One 16 × 24-inch frame",
                "Complimentary USB pendrive",
            ],
        ],
    ] as const) {
        const expected = [
            "Edited photographs delivered through Google Photos",
            "50 teaser photographs within one week",
            ...extras,
        ];
        await page.goto("/packages#package-comparison");
        const comparisonDeliverables = card(slug)
            .getByRole("heading", { name: "Deliverables", exact: true })
            .locator("..")
            .getByRole("listitem");
        await expect(comparisonDeliverables).toHaveText(expected);
        await card(slug).locator(`a[href="/packages/${slug}"]`).click();
        const detailDeliverables = page
            .getByRole("main")
            .getByRole("heading", { name: "Deliverables", exact: true })
            .locator("..")
            .getByRole("listitem");
        await expect(detailDeliverables).toHaveText(expected);
        await expect(
            page.getByRole("link", { name: "Enquire about this package" }),
        ).toHaveAttribute("href", `/contact?package=${slug}`);
    }
});
